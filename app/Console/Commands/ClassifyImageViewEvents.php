<?php

namespace App\Console\Commands;

use App\Models\Image;
use App\Models\ImageViewEvent;
use App\Models\SiteVisit;
use App\Services\ImageViewService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Fills in is_bot on views recorded before it existed. Every post page request
 * also leaves a site visit (path, user agent, time) a moment before the view, so
 * each unknown view is paired with a visit to the same post within a few seconds
 * and takes that visit's bot flag. Views with no such visit (the engagement
 * commands add some) stay unknown. Safe to run again: only unknown views change.
 */
class ClassifyImageViewEvents extends Command
{
    protected $signature = 'view-events:classify';

    protected $description = 'Mark older image views as bot or person from the matching site visits';

    /** A view is recorded right after its visit; allow for a slow request and clock rounding. */
    private const BEFORE_SECONDS = 1;

    private const AFTER_SECONDS = 10;

    public function handle(): int
    {
        $imageIds = Image::query()->pluck('id', 'slug');
        $first = ImageViewEvent::query()->whereNull('is_bot')->min('created_at');
        $last = ImageViewEvent::query()->whereNull('is_bot')->max('created_at');
        $totals = ['checked' => 0, 'people' => 0, 'bots' => 0];
        $usedVisits = [];

        // One day at a time keeps memory small however many views there are.
        for ($day = $first ? Carbon::parse($first)->startOfDay() : null; $day && $day->lte(Carbon::parse($last)); $day = $day->copy()->addDay()) {
            $usedVisits = $this->classifyDay($day, $imageIds, $usedVisits, $totals);
        }

        $unknown = $totals['checked'] - $totals['people'] - $totals['bots'];

        $this->info("Checked {$totals['checked']} unknown view(s): {$totals['people']} from people, {$totals['bots']} from bots, {$unknown} left unknown.");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<string, int>  $imageIds
     * @param  array<int, true>  $usedVisits  visits matched the day before, near midnight
     * @param  array{checked: int, people: int, bots: int}  $totals
     * @return array<int, true> visits matched this day
     */
    private function classifyDay(Carbon $day, Collection $imageIds, array $usedVisits, array &$totals): array
    {
        $end = $day->copy()->addDay();

        // Unknown views per post, oldest first: [timestamp, id] pairs.
        $pending = [];
        ImageViewEvent::query()->whereNull('is_bot')
            ->where('created_at', '>=', $day)->where('created_at', '<', $end)
            ->orderBy('created_at')->orderBy('id')
            ->toBase()->select(['id', 'image_id', 'created_at'])
            ->each(function ($event) use (&$pending) {
                $pending[$event->image_id][] = [strtotime($event->created_at.' UTC'), $event->id];
            }, 5000);

        if ($pending === []) {
            return [];
        }

        $totals['checked'] += array_sum(array_map('count', $pending));
        $next = array_fill_keys(array_keys($pending), 0);
        $matched = ['bots' => [], 'people' => []];
        $used = [];

        SiteVisit::query()->where('path', 'like', '/images/%')
            ->where('created_at', '>=', $day->copy()->subSeconds(self::AFTER_SECONDS))
            ->where('created_at', '<', $end->copy()->addSeconds(self::BEFORE_SECONDS))
            ->orderBy('created_at')->orderBy('id')
            ->toBase()->select(['id', 'path', 'user_agent', 'created_at'])
            ->each(function ($visit) use ($imageIds, $usedVisits, &$pending, &$next, &$matched, &$used) {
                $imageId = $imageIds[substr($visit->path, strlen('/images/'))] ?? null;

                if ($imageId === null || ! isset($pending[$imageId]) || isset($usedVisits[$visit->id])) {
                    return;
                }

                $at = strtotime($visit->created_at.' UTC');
                $events = $pending[$imageId];
                $i = $next[$imageId];

                // Views too old for this visit can't match any later visit either.
                while ($i < count($events) && $events[$i][0] < $at - self::BEFORE_SECONDS) {
                    $i++;
                }

                if ($i < count($events) && $events[$i][0] <= $at + self::AFTER_SECONDS) {
                    $matched[ImageViewService::isBot($visit->user_agent) ? 'bots' : 'people'][] = $events[$i][1];
                    $used[$visit->id] = true;
                    $i++;
                }

                $next[$imageId] = $i;
            }, 5000);

        foreach ($matched as $group => $ids) {
            foreach (array_chunk($ids, 500) as $chunk) {
                ImageViewEvent::query()->whereIn('id', $chunk)->toBase()->update(['is_bot' => $group === 'bots']);
            }

            $totals[$group] += count($ids);
        }

        return $used;
    }
}
