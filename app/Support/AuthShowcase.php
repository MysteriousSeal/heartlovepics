<?php

namespace App\Support;

use App\Models\Image;
use Illuminate\Support\Facades\Cache;

/**
 * The artwork collage and headline numbers beside the sign-in and
 * create-account forms. Safe-for-work posts only (visitors here haven't
 * opted in to adult content). Cached as plain values: the cache can't
 * hold Eloquent models.
 */
class AuthShowcase
{
    /** @return array{thumbnails: list<string>, posts: int, artists: int} */
    public static function data(): array
    {
        return Cache::remember('auth.showcase', 600, function () {
            $public = Image::query()->publiclyVisible();

            return [
                'thumbnails' => (clone $public)
                    ->where('is_nsfw', false)
                    ->orderByDesc('views')
                    ->limit(6)
                    ->get(['id', 'thumbnail_path', 'file_path'])
                    ->map(fn (Image $image) => $image->thumbnail_url)
                    ->values()
                    ->all(),
                'posts' => (clone $public)->count(),
                'artists' => (clone $public)
                    ->whereNotNull('artist_name')
                    ->where('artist_name', '!=', '')
                    ->distinct()
                    ->count('artist_name'),
            ];
        });
    }
}
