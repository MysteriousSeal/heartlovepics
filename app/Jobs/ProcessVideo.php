<?php

namespace App\Jobs;

use App\Models\Image;
use App\Services\VideoService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Convert an uploaded video to the web MP4, then mark the post ready. */
class ProcessVideo implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public int $imageId) {}

    public function handle(VideoService $videos): void
    {
        $image = Image::withTrashed()->find($this->imageId);

        if (! $image || ! $image->isVideo() || ! $image->video_source_path) {
            return;
        }

        $converted = $videos->transcode($videos->sourceAbsolutePath($image->video_source_path));

        $videos->deleteSource($image->video_source_path);

        $image->forceFill([
            'video_path' => $converted['path'],
            'video_source_path' => null,
            'video_status' => Image::VIDEO_READY,
            'video_preview_path' => self::makePreview($videos, $converted['path']),
        ])->save();
    }

    /**
     * The gallery loop is a nice-to-have: if it can't be made, the post still
     * goes live and the gallery shows the still poster.
     */
    public static function makePreview(VideoService $videos, string $videoPath): ?string
    {
        try {
            return $videos->makePreview(Storage::disk('public')->path($videoPath))['path'];
        } catch (Throwable $exception) {
            Log::warning('Video preview failed for '.$videoPath.': '.$exception->getMessage());

            return null;
        }
    }

    public function failed(?Throwable $exception): void
    {
        Log::warning('Video conversion failed for image '.$this->imageId.': '.$exception?->getMessage());

        Image::withTrashed()->whereKey($this->imageId)->update(['video_status' => Image::VIDEO_FAILED]);
    }
}
