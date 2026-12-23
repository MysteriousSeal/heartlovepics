<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Image;
use App\Models\ImageLike;
use App\Models\ImageViewEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class GalleryActivityService
{
    private const CACHE_TTL_SECONDS = 300;

    /**
     * Short-lived on purpose: this widget is shown on every gallery page load and
     * is meant to feel live. A few seconds of caching just absorbs concurrent
     * requests without making the counters look frozen.
     */
    private const ACTIVITY_24H_CACHE_TTL_SECONDS = 30;

    /** @return array{posts: int, likes: int, comments: int, views: int} */
    public function statsForLast24Hours(): array
    {
        return Cache::remember('gallery.activity_24h', self::ACTIVITY_24H_CACHE_TTL_SECONDS, function () {
            $since = now()->subDay();

            return [
                'posts' => Image::query()
                    ->where('is_published', true)
                    ->where('created_at', '>=', $since)
                    ->count(),
                'likes' => ImageLike::query()
                    ->where('created_at', '>=', $since)
                    ->count(),
                'comments' => Comment::query()
                    ->where('created_at', '>=', $since)
                    ->count(),
                'views' => ImageViewEvent::query()
                    ->where('created_at', '>=', $since)
                    ->count(),
            ];
        });
    }

    /**
     * Daily counts for the last N days (oldest first, today included), zero
     * filled so every day has an entry even with no activity.
     *
     * @return array{posts: list<int>, likes: list<int>, comments: list<int>, views: list<int>, labels: list<string>}
     */
    public function dailyTrend(int $days = 30): array
    {
        return Cache::remember("gallery.trend_{$days}", self::CACHE_TTL_SECONDS, function () use ($days) {
            $since = now()->subDays($days - 1)->startOfDay();

            return [
                'posts' => $this->fillDailyCounts(
                    Image::query()->where('is_published', true),
                    $since,
                    $days,
                ),
                'likes' => $this->fillDailyCounts(ImageLike::query(), $since, $days),
                'comments' => $this->fillDailyCounts(Comment::query(), $since, $days),
                'views' => $this->fillDailyCounts(ImageViewEvent::query(), $since, $days),
                'labels' => $this->dayLabels($since, $days),
            ];
        });
    }

    /** @return list<int> */
    private function fillDailyCounts(Builder $query, Carbon $since, int $days): array
    {
        return $this->fillCounts($query, $since, $days, 'Y-m-d', '%Y-%m-%d', 'addDays');
    }

    /** @return list<int> one count per step from $since; $format and $sqlFormat must name steps alike */
    private function fillCounts(Builder $query, Carbon $since, int $steps, string $format, string $sqlFormat, string $add): array
    {
        $counts = $query
            ->where('created_at', '>=', $since)
            ->selectRaw("strftime('{$sqlFormat}', created_at) as step, count(*) as total")
            ->groupBy('step')
            ->pluck('total', 'step');

        return array_map(
            fn (int $i) => (int) ($counts[$since->copy()->{$add}($i)->format($format)] ?? 0),
            range(0, $steps - 1),
        );
    }

    /** @return list<string> */
    private function dayLabels(Carbon $since, int $days): array
    {
        $labels = [];

        for ($i = 0; $i < $days; $i++) {
            $labels[] = $since->copy()->addDays($i)->format('M j');
        }

        return $labels;
    }

    /**
     * A creator's own images over one of the stats page's ranges, oldest first
     * and zero filled: one entry per day, per month for the year, or per hour for
     * today (all 24, so the hours still to come are zero).
     *
     * @return array{posts: list<int>, likes: list<int>, comments: list<int>, views: list<int>, bot_views: list<int>, unknown_views: int, labels: list<string>, since: Carbon}
     */
    public function trendForUser(User $user, string $range): array
    {
        [$since, $steps] = match ($range) {
            'today' => [now()->startOfDay(), 24],
            'year' => [now()->startOfMonth()->subMonths(11), 12],
            default => [now()->subDays((int) $range - 1)->startOfDay(), (int) $range],
        };

        $ownImage = fn (Builder $query) => $query->where('user_id', $user->id);
        $count = fn (Builder $query) => match ($range) {
            'today' => $this->fillCounts($query, $since, $steps, 'Y-m-d H', '%Y-%m-%d %H', 'addHours'),
            'year' => $this->fillCounts($query, $since, $steps, 'Y-m', '%Y-%m', 'addMonths'),
            default => $this->fillDailyCounts($query, $since, $steps),
        };

        return [
            'posts' => $count(Image::query()->where('user_id', $user->id)->where('is_published', true)),
            'likes' => $count(ImageLike::query()->whereHas('image', $ownImage)),
            'comments' => $count(Comment::query()->whereHas('image', $ownImage)),
            // Views from people's browsers and from bots; views recorded without
            // browser details (is_bot null) are only counted in unknown_views.
            'views' => $count(ImageViewEvent::query()->where('is_bot', false)->whereHas('image', $ownImage)),
            'bot_views' => $count(ImageViewEvent::query()->where('is_bot', true)->whereHas('image', $ownImage)),
            'unknown_views' => ImageViewEvent::query()->whereNull('is_bot')->where('created_at', '>=', $since)->whereHas('image', $ownImage)->count(),
            'labels' => match ($range) {
                'today' => array_map(fn (int $i) => sprintf('%02d:00', $i), range(0, 23)),
                'year' => array_map(fn (int $i) => $since->copy()->addMonths($i)->format('M Y'), range(0, 11)),
                default => $this->dayLabels($since, $steps),
            },
            'since' => $since,
        ];
    }

    /**
     * The user's published posts viewed most since $since, with the views,
     * likes and comments they got in that period.
     */
    public function topPostsSince(User $user, Carbon $since, int $limit = 10): Collection
    {
        $inPeriod = fn (Builder $query) => $query->where('created_at', '>=', $since);

        return Image::query()
            ->where('user_id', $user->id)
            ->where('is_published', true)
            ->whereHas('viewEvents', $inPeriod)
            ->withCount([
                'viewEvents as period_views_count' => $inPeriod,
                'viewEvents as period_people_views_count' => fn (Builder $query) => $inPeriod($query)->where('is_bot', false),
                'viewEvents as period_bot_views_count' => fn (Builder $query) => $inPeriod($query)->where('is_bot', true),
                'likes as period_likes_count' => $inPeriod,
                'comments as period_comments_count' => $inPeriod,
            ])
            ->orderByDesc('period_views_count')
            ->orderByDesc('views')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /** When the site's view history starts, if that is after $since (older records are deleted). */
    public function viewHistoryStartAfter(Carbon $since): ?Carbon
    {
        $first = ImageViewEvent::query()->min('created_at');

        return $first && Carbon::parse($first)->startOfDay()->gt($since) ? Carbon::parse($first) : null;
    }

    /** @return array{uploads: int, views: int, people_views: int, bot_views: int, likes: int, comments: int} */
    public function allTimeStatsForUser(User $user): array
    {
        $viewsBySource = ImageViewEvent::query()
            ->whereHas('image', fn (Builder $query) => $query->where('user_id', $user->id))
            ->whereNotNull('is_bot')
            ->selectRaw('is_bot, count(*) as total')
            ->groupBy('is_bot')
            ->pluck('total', 'is_bot');

        return [
            'uploads' => Image::where('user_id', $user->id)->where('is_published', true)->count(),
            'views' => (int) Image::where('user_id', $user->id)->sum('views'),
            'people_views' => (int) ($viewsBySource[0] ?? 0),
            'bot_views' => (int) ($viewsBySource[1] ?? 0),
            'likes' => ImageLike::whereHas('image', fn (Builder $query) => $query->where('user_id', $user->id))->count(),
            'comments' => Comment::whereHas('image', fn (Builder $query) => $query->where('user_id', $user->id))->count(),
        ];
    }

    public function defaultOgImageUrl(): ?string
    {
        // Link previews sit outside the age gate: never an NSFW image.
        return Cache::remember('gallery.default_og_image.sfw', self::CACHE_TTL_SECONDS, function () {
            $image = Image::query()
                ->where('is_published', true)
                ->where('is_private', false)
                ->where('is_nsfw', false)
                ->latest()
                ->first();

            return $image?->direct_url;
        });
    }
}
