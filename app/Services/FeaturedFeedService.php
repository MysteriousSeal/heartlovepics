<?php

namespace App\Services;

use App\Models\Image;
use App\Models\ImageLike;
use App\Models\ImageViewEvent;
use Illuminate\Support\Facades\Cache;

/**
 * The homepage's "Featured" order: recent views and likes, a boost for newer
 * posts and a daily shuffle, with a cap on posts per artist on each page.
 * Fixed for the day (UTC), so infinite scroll never repeats or skips a post.
 */
class FeaturedFeedService
{
    public const PAGE_SIZE = 20;

    private const MAX_PER_ARTIST = 2;

    private const ACTIVITY_DAYS = 7;

    /** A like says more than a view. */
    private const LIKE_WEIGHT = 5;

    /** Days for the newness boost to fall to about a third. */
    private const FRESHNESS_DAYS = 30;

    private const FRESHNESS_WEIGHT = 0.8;

    /** @return list<int> every public post's id, in today's order */
    public function orderedIds(): array
    {
        $day = now()->toDateString();
        $featured = Cache::remember("gallery.featured.{$day}", now()->endOfDay(), fn () => $this->build($day));
        $visible = Image::query()->publiclyVisible()->latest()->pluck('id')->all();

        // Posts hidden since the order was set drop out; new ones join at the end until tomorrow.
        return [
            ...array_values(array_intersect($featured, $visible)),
            ...array_values(array_diff($visible, $featured)),
        ];
    }

    /** @return list<int> */
    private function build(string $day): array
    {
        $since = now()->subDays(self::ACTIVITY_DAYS);
        $views = ImageViewEvent::query()->where('created_at', '>=', $since)
            ->selectRaw('image_id, count(*) as total')->groupBy('image_id')->pluck('total', 'image_id');
        $likes = ImageLike::query()->where('created_at', '>=', $since)
            ->selectRaw('image_id, count(*) as total')->groupBy('image_id')->pluck('total', 'image_id');

        $posts = Image::query()->publiclyVisible()
            ->toBase()
            ->get(['id', 'artist_name', 'user_id', 'created_at']);

        // Log scale, so one runaway post doesn't flatten everything else.
        $activity = $posts->mapWithKeys(fn ($post) => [
            $post->id => log(1 + ($views[$post->id] ?? 0) + self::LIKE_WEIGHT * ($likes[$post->id] ?? 0)),
        ]);
        $mostActive = max(1, $activity->max() ?? 0);

        $ranked = $posts
            ->map(function ($post) use ($day, $activity, $mostActive) {
                $age = $post->created_at ? max(0, now()->diffInDays($post->created_at, true)) : INF;
                $shuffle = crc32("{$day}:{$post->id}") / 0xFFFFFFFF;

                return [
                    'id' => (int) $post->id,
                    'artist' => filled($post->artist_name)
                        ? 'artist:'.mb_strtolower(trim($post->artist_name))
                        : 'user:'.($post->user_id ?? "none-{$post->id}"),
                    'score' => $activity[$post->id] / $mostActive
                        + self::FRESHNESS_WEIGHT * exp(-$age / self::FRESHNESS_DAYS)
                        + $shuffle,
                ];
            })
            ->sortByDesc('score')
            ->values()
            ->all();

        return $this->spreadArtists($ranked);
    }

    /**
     * Fills page after page in score order, at most MAX_PER_ARTIST each. Once
     * too few artists are left to fill a page, the cap is lifted a step at a time.
     *
     * @param  list<array{id: int, artist: string, score: float}>  $ranked
     * @return list<int>
     */
    private function spreadArtists(array $ranked): array
    {
        $ids = [];

        while ($ranked !== []) {
            $perArtist = [];
            $rounds = [];
            $picked = 0;

            for ($cap = self::MAX_PER_ARTIST; $picked < self::PAGE_SIZE && $ranked !== []; $cap++) {
                foreach ($ranked as $key => $post) {
                    if ($picked === self::PAGE_SIZE) {
                        break;
                    }
                    $count = $perArtist[$post['artist']] ?? 0;
                    if ($count >= $cap) {
                        continue;
                    }
                    // An artist's second post goes after everyone's first, so the two aren't side by side.
                    $rounds[$count][] = $post['id'];
                    $perArtist[$post['artist']] = $count + 1;
                    $picked++;
                    unset($ranked[$key]);
                }
            }

            ksort($rounds);
            $ids = [...$ids, ...array_merge(...$rounds)];
        }

        return $ids;
    }
}
