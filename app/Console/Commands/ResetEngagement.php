<?php

namespace App\Console\Commands;

use App\Models\Image;
use App\Models\ImageLike;
use App\Models\ImageViewEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Removes synthetic engagement: scales view totals down to at most 100 (most
 * viewed order kept), deletes the likes engagement:seed-random added, and
 * clears the dated view history. Never adds a view; member and guest likes stay.
 */
class ResetEngagement extends Command
{
    protected $signature = 'engagement:reset {--force : Make the changes (without it, only shows them)}';

    protected $description = 'Scale post views down to 10–100, delete cron likes and clear the view history (preview unless --force)';

    private const MIN_VIEWS = 10;

    private const MAX_VIEWS = 100;

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        DB::transaction(function () use ($force) {
            $views = Image::withTrashed()->orderByDesc('views')->orderBy('id')->pluck('views', 'id')->map(fn ($count) => (int) $count);
            $most = (int) $views->max();
            $scaled = $views->map(fn (int $count) => self::scale($count, $most));
            $changed = $scaled->filter(fn (int $count, int $id) => $count !== $views[$id]);

            $cronLikes = ImageLike::query()->whereNull('user_id')->where('fingerprint', 'like', 'cron-%');
            $history = ImageViewEvent::query();

            $this->table(['', 'Before', 'After'], [
                ['Total views', number_format($views->sum()), number_format($scaled->sum())],
                ['Most viewed post', number_format($most), number_format((int) $scaled->max())],
                ['Posts under '.self::MIN_VIEWS.' views (untouched)', $under = $views->filter(fn (int $count) => $count < self::MIN_VIEWS)->count(), $under],
                ['Likes from the cron', $cron = (clone $cronLikes)->count(), 0],
                ['Likes from members and guests', $real = ImageLike::query()->count() - $cron, $real],
                ['View history records', number_format($history->count()), 0],
            ]);
            $this->line($changed->count().' of '.$views->count().' posts get a lower view count.');

            if (! $force) {
                return;
            }

            foreach ($changed as $id => $count) {
                // Base query: updated_at feeds the sitemap and must not move.
                Image::withTrashed()->whereKey($id)->toBase()->update(['views' => $count]);
            }
            $cronLikes->delete();
            $history->delete();
        });

        $force
            ? $this->info('Done.')
            : $this->warn('Preview only, nothing was changed. Back up the database, then run again with --force.');

        return self::SUCCESS;
    }

    /**
     * Logarithmic, so one very popular post doesn't squash the others down to
     * the minimum. Order is kept and no post ever gains views.
     */
    public static function scale(int $views, int $most): int
    {
        if ($views < self::MIN_VIEWS || $most <= self::MAX_VIEWS) {
            return $views;
        }

        $position = log($views / self::MIN_VIEWS) / log($most / self::MIN_VIEWS);

        return min($views, (int) round(self::MIN_VIEWS + (self::MAX_VIEWS - self::MIN_VIEWS) * $position));
    }
}
