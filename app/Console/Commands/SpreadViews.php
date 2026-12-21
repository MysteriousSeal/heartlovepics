<?php

namespace App\Console\Commands;

use App\Models\Image;
use App\Models\ImageViewEvent;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Follow-up to engagement:reset, which left many posts tied at the top. Takes
 * the real counts from the backup made before it and spreads posts out in that
 * order, at most 4 per number. No post gets more views than it really had, so
 * where too many posts have few views the limit rises, as little as possible.
 */
class SpreadViews extends Command
{
    protected $signature = 'engagement:spread-views
                            {backup=storage/app/private/before-reset.sqlite : Database backup made before engagement:reset}
                            {--force : Make the changes (without it, only shows them)}';

    protected $description = 'Spread post views out from about 250 down, in their order before engagement:reset (preview unless --force)';

    private const MIN_VIEWS = 10;

    private const MAX_VIEWS = 250;

    private const PER_NUMBER = 4;

    public function handle(): int
    {
        $path = $this->argument('backup');
        $path = str_starts_with($path, '/') ? $path : base_path($path);

        if (! is_file($path)) {
            $this->error("There is no backup at {$path}. Nothing was changed.");

            return self::FAILURE;
        }

        config(['database.connections.engagement_backup' => [
            'driver' => 'sqlite', 'database' => $path, 'prefix' => '', 'foreign_key_constraints' => false,
        ]]);
        $backup = DB::connection('engagement_backup');
        $force = (bool) $this->option('force');

        DB::transaction(function () use ($backup, $force) {
            $current = Image::withTrashed()->orderBy('id')->pluck('views', 'id')->map(fn ($views) => (int) $views)->all();
            $real = $this->realViews($backup, $current);
            $spread = self::spread($real);

            $changed = array_filter($spread, fn (int $views, int $id) => $views !== $current[$id], ARRAY_FILTER_USE_BOTH);
            $this->table(['', 'Before the reset', 'Now', 'After'], [
                ['Most viewed post', ...array_map(fn (array $views) => number_format($views === [] ? 0 : max($views)), [$real, $current, $spread])],
                ['Total views', ...array_map(fn (array $views) => number_format(array_sum($views)), [$real, $current, $spread])],
                ['Most posts sharing a number (10 views and up)', ...array_map(fn (array $views) => self::mostShared($views), [$real, $current, $spread])],
                ['Posts under '.self::MIN_VIEWS.' views', ...array_map(fn (array $views) => count(array_filter($views, fn (int $count) => $count < self::MIN_VIEWS)), [$real, $current, $spread])],
            ]);
            $shared = array_filter(self::tally($spread), fn (int $posts) => $posts > self::PER_NUMBER);
            $this->line($shared === []
                ? 'No number of views is shared by more than '.self::PER_NUMBER.' posts.'
                : count($shared).' numbers are shared by more than '.self::PER_NUMBER.' posts, all at '.max(array_keys($shared)).' views or fewer.');
            $this->line(count($changed).' of '.count($current).' posts change.');

            if ($force) {
                foreach ($changed as $id => $views) {
                    // Base query: updated_at feeds the sitemap and must not move.
                    Image::withTrashed()->whereKey($id)->toBase()->update(['views' => $views]);
                }
            }
        });

        $force
            ? $this->info('Done.')
            : $this->warn('Preview only, nothing was changed. Run again with --force to apply it.');

        return self::SUCCESS;
    }

    /**
     * Views each post really has: the backup's count plus those recorded since.
     * Posts newer than the backup keep their current count.
     *
     * @param  array<int, int>  $current
     * @return array<int, int>
     */
    private function realViews(Connection $backup, array $current): array
    {
        $before = $backup->table('images')->pluck('views', 'id');
        $since = ImageViewEvent::query()
            ->where('id', '>', (int) $backup->table('image_view_events')->max('id'))
            ->selectRaw('image_id, count(*) as total')->groupBy('image_id')->pluck('total', 'image_id');

        foreach ($current as $id => $views) {
            $current[$id] = isset($before[$id]) ? (int) $before[$id] + (int) ($since[$id] ?? 0) : $views;
        }

        return $current;
    }

    /**
     * @param  array<int, int>  $real  image id => real views
     * @return array<int, int> image id => new views, never more than the real ones
     */
    public static function spread(array $real): array
    {
        $ranked = array_filter($real, fn (int $views) => $views >= self::MIN_VIEWS);
        arsort($ranked);

        // The top rises just enough for every post to fit at the normal limit.
        $top = max(self::MAX_VIEWS, self::MIN_VIEWS - 1 + (int) ceil(count($ranked) / self::PER_NUMBER));

        // Smallest limit that fits everyone, then used for as few of the lowest numbers as possible.
        for ($limit = self::PER_NUMBER; ($fitted = self::fit($ranked, $top, $limit, $top)) === null; $limit++);
        for ($raisedUpTo = self::MIN_VIEWS - 1; $raisedUpTo < $top; $raisedUpTo++) {
            if (($better = self::fit($ranked, $top, $limit, $raisedUpTo)) !== null) {
                $fitted = $better;
                break;
            }
        }

        return $fitted + $real;
    }

    /**
     * Places posts from the top down. Numbers up to $raisedUpTo take $limit
     * posts, the others PER_NUMBER. Null when posts would drop below MIN_VIEWS.
     *
     * @param  array<int, int>  $ranked  most viewed first
     * @return array<int, int>|null
     */
    private static function fit(array $ranked, int $top, int $limit, int $raisedUpTo): ?array
    {
        $number = $top;
        $used = 0;

        foreach ($ranked as $id => $views) {
            if ($used >= ($number <= $raisedUpTo ? $limit : self::PER_NUMBER)) {
                $number--;
                $used = 0;
            }
            if ($views < $number) {
                $number = $views;
                $used = 0;
            }
            if ($number < self::MIN_VIEWS) {
                return null;
            }
            $ranked[$id] = $number;
            $used++;
        }

        return $ranked;
    }

    /**
     * @param  array<int, int>  $views
     * @return array<int, int> number of views => posts with it, from MIN_VIEWS up
     */
    private static function tally(array $views): array
    {
        return array_count_values(array_filter($views, fn (int $count) => $count >= self::MIN_VIEWS));
    }

    /** @param  array<int, int>  $views */
    private static function mostShared(array $views): int
    {
        $tally = self::tally($views);

        return $tally === [] ? 0 : max($tally);
    }
}
