<?php

namespace App\Console\Commands;

use App\Jobs\ProcessVideo;
use App\Models\Image;
use App\Services\VideoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Make the gallery loop for converted videos that don't have one yet. */
class GenerateVideoPreviews extends Command
{
    protected $signature = 'videos:previews {--force : Remake previews that already exist}';

    protected $description = 'Generate the short silent gallery loop for converted video posts';

    public function handle(VideoService $videos): int
    {
        $query = Image::withTrashed()
            ->where('media_type', 'video')
            ->where('video_status', Image::VIDEO_READY)
            ->whereNotNull('video_path');

        if (! $this->option('force')) {
            $query->whereNull('video_preview_path');
        }

        $made = 0;
        $failed = 0;

        $query->orderBy('id')->each(function (Image $image) use ($videos, &$made, &$failed) {
            $path = ProcessVideo::makePreview($videos, $image->video_path, $image->mediaDisk());

            if (! $path) {
                $failed++;
                $this->warn("Post {$image->id}: preview failed (see the log).");

                return;
            }

            if ($image->video_preview_path) {
                Storage::disk($image->mediaDisk())->delete($image->video_preview_path);
            }

            $image->forceFill(['video_preview_path' => $path])->save();
            $made++;
            $this->line("Post {$image->id}: preview made.");
        });

        $this->info("{$made} preview(s) made, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
