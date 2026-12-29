<?php

namespace App\Services;

use App\Models\Image;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PostMedia
{
    public const PRIVATE_DISK = 'private-posts';

    public static function disk(bool $private): string
    {
        return $private ? self::PRIVATE_DISK : 'public';
    }

    /** Keep relative filenames stable so publishing restores the original URLs. */
    public static function changeVisibility(Image $image, ?callable $save = null): bool
    {
        $moved = [];
        $private = (bool) $image->is_private;

        try {
            return DB::transaction(function () use ($image, $private, $save, &$moved) {
                $current = Image::withTrashed()->lockForUpdate()->findOrFail($image->id);
                // A backfill must never undo a concurrent decision to publish.
                if (! $save && ! $current->is_private) {
                    return true;
                }

                $paths = [$current->file_path, $current->thumbnail_path, $current->video_path, $current->video_preview_path];
                foreach ($current->additionalImages()->get() as $page) {
                    $paths[] = $page->file_path;
                    $paths[] = $page->thumbnail_path;
                }

                foreach (array_unique(array_filter($paths)) as $path) {
                    if (self::move($path, $private)) {
                        $moved[] = $path;
                    }
                }

                if ($save && ! $save()) {
                    throw new RuntimeException('Could not save post visibility.');
                }

                return true;
            });
        } catch (Throwable $error) {
            foreach (array_reverse($moved) as $path) {
                self::move($path, ! $private);
            }
            throw $error;
        }
    }

    public static function move(string $path, bool $private): bool
    {
        $from = Storage::disk(self::disk(! $private));
        $to = Storage::disk(self::disk($private));
        if (! $from->exists($path)) {
            return false;
        }

        if ($to->exists($path)) {
            throw new RuntimeException("Cannot relocate post file {$path}: destination already exists.");
        }

        // Flysystem chmods existing directories on makeDirectory(). PHP-FPM can
        // write to shared, group-writable directories without owning them.
        $directory = dirname($path);
        if (! $to->directoryExists($directory) && ! $to->makeDirectory($directory)
            && ! $to->directoryExists($directory)) {
            throw new RuntimeException("Cannot create post media directory {$directory}.");
        }

        if (! $private && $from->getVisibility($path) !== 'public' && ! $from->setVisibility($path, 'public')) {
            throw new RuntimeException("Cannot publish post file {$path}.");
        }

        if (! rename($from->path($path), $to->path($path))) {
            throw new RuntimeException("Cannot rename post file {$path} during relocation.");
        }

        return true;
    }
}
