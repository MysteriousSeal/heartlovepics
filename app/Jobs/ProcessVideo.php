<?php

namespace App\Jobs;

use App\Models\Image;
use App\Services\VideoService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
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
        ])->save();
    }

    public function failed(?Throwable $exception): void
    {
        Log::warning('Video conversion failed for image '.$this->imageId.': '.$exception?->getMessage());

        Image::withTrashed()->whereKey($this->imageId)->update(['video_status' => Image::VIDEO_FAILED]);
    }
}
