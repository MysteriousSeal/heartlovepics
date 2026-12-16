<?php

namespace App\Support;

use App\Models\Image;
use App\Models\ImageLike;
use Illuminate\Support\Facades\Cache;

/**
 * Headline numbers and banner artwork for an artist page masthead, over the
 * public posts that credit the artist. Cached briefly like ProfileFigures.
 */
class ArtistFigures
{
    /** @return array{posts: int, views: int, likes: int, first_post_at: ?string} */
    public static function for(string $artistName): array
    {
        return Cache::remember('artist.figures.'.md5($artistName), 300, function () use ($artistName) {
            $public = self::publicPosts($artistName);

            return [
                'posts' => (clone $public)->count(),
                'views' => (int) (clone $public)->sum('views'),
                'likes' => ImageLike::query()->whereIn('image_id', (clone $public)->select('id'))->count(),
                'first_post_at' => (clone $public)->min('created_at'),
            ];
        });
    }

    /**
     * The artist's most-viewed posts for the banner strip. Adult posts only
     * for visitors who turned adult content on, so the strip never needs a blur.
     *
     * @return list<string> Thumbnail URLs (plain strings: the cache won't hold models).
     */
    public static function bannerThumbnails(string $artistName, bool $includeNsfw, int $limit = 5): array
    {
        $key = 'artist.banner.'.md5($artistName).($includeNsfw ? '.all' : '.sfw');

        return Cache::remember($key, 300, fn () => self::publicPosts($artistName)
            ->when(! $includeNsfw, fn ($query) => $query->where('is_nsfw', false))
            ->orderByDesc('views')
            ->limit($limit)
            ->get(['id', 'thumbnail_path', 'file_path'])
            ->map(fn (Image $post) => $post->thumbnail_url)
            ->values()
            ->all());
    }

    private static function publicPosts(string $artistName)
    {
        return Image::query()->publiclyVisible()->where('artist_name', $artistName);
    }
}
