<?php

namespace App\Support;

use App\Models\Image;
use App\Models\ImageLike;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Headline numbers for a member's profile masthead: public posts, the views
 * and likes those posts have received. Cached briefly: the profile header is
 * on every profile tab.
 */
class ProfileFigures
{
    /** @return array{posts: int, views: int, likes: int} */
    public static function for(User $user): array
    {
        return Cache::remember("profile.figures.{$user->id}", 300, function () use ($user) {
            $public = Image::query()
                ->where('user_id', $user->id)
                ->where('is_published', true)
                ->where('is_private', false);

            return [
                'posts' => (clone $public)->count(),
                'views' => (int) (clone $public)->sum('views'),
                'likes' => ImageLike::query()
                    ->whereIn('image_id', (clone $public)->select('id'))
                    ->count(),
            ];
        });
    }

    /** 1,234 → "1.2K"; small numbers stay exact. */
    public static function compact(int $value): string
    {
        return match (true) {
            $value >= 1_000_000 => rtrim(rtrim(number_format($value / 1_000_000, 1), '0'), '.').'M',
            $value >= 10_000 => number_format($value / 1_000).'K',
            $value >= 1_000 => rtrim(rtrim(number_format($value / 1_000, 1), '0'), '.').'K',
            default => number_format($value),
        };
    }
}
