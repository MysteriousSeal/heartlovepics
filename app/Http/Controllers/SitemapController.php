<?php

namespace App\Http\Controllers;

use App\Models\Image;
use App\Models\Journal;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $posts = fn () => Image::query()->publiclyVisible();

        // The newest lastmod inside each sitemap. Pages has none: its list is fixed.
        $lastModified = [
            'sitemap.pages' => null,
            'sitemap.tags' => $posts()->whereHas('tags')->max('updated_at'),
            'sitemap.posts' => $posts()->max('updated_at'),
            'sitemap.users' => $this->listedUsers()->map(fn (User $user) => $this->userLastModified($user))->max(),
            'sitemap.journals' => $this->listedJournals()->max('updated_at'),
            'sitemap.artists' => $posts()->whereNotNull('artist_name')->where('artist_name', '!=', '')->max('updated_at'),
            'sitemap.parodies' => $posts()->whereNotNull('parody')->where('parody', '!=', '')->max('updated_at'),
        ];

        $sitemaps = collect($lastModified)
            ->map(fn ($date, string $route) => [
                'loc' => url(route($route, absolute: false)),
                'lastmod' => $date ? Carbon::parse($date)->toAtomString() : null,
            ])
            ->values()
            ->all();

        return response()
            ->view('sitemap-index', compact('sitemaps'))
            ->header('Content-Type', 'application/xml');
    }

    public function pages(): Response
    {
        $urls = [
            [
                'loc' => url(route('home', absolute: false)),
                'lastmod' => null,
                'changefreq' => 'daily',
                'priority' => '1.0',
            ],
            [
                'loc' => url(route('gallery.latest', absolute: false)),
                'lastmod' => null,
                'changefreq' => 'daily',
                'priority' => '0.9',
            ],
            [
                'loc' => url(route('gallery.views', absolute: false)),
                'lastmod' => null,
                'changefreq' => 'daily',
                'priority' => '0.8',
            ],
            [
                'loc' => url(route('gallery.likes', absolute: false)),
                'lastmod' => null,
                'changefreq' => 'daily',
                'priority' => '0.8',
            ],
            [
                'loc' => url(route('gallery.tags', absolute: false)),
                'lastmod' => null,
                'changefreq' => 'weekly',
                'priority' => '0.6',
            ],
            [
                'loc' => url(route('gallery.artists', absolute: false)),
                'lastmod' => null,
                'changefreq' => 'weekly',
                'priority' => '0.6',
            ],
            [
                'loc' => url(route('gallery.parodies', absolute: false)),
                'lastmod' => null,
                'changefreq' => 'weekly',
                'priority' => '0.6',
            ],
            [
                'loc' => url(route('pages.privacy', absolute: false)),
                'lastmod' => null,
                'changefreq' => 'yearly',
                'priority' => '0.3',
            ],
            [
                'loc' => url(route('pages.terms', absolute: false)),
                'lastmod' => null,
                'changefreq' => 'yearly',
                'priority' => '0.3',
            ],
        ];

        return $this->urlsetResponse($urls);
    }

    public function tags(): Response
    {
        $urls = Tag::query()
            ->whereHas('images', fn ($query) => $query->where('is_published', true)->where('is_private', false))
            ->withMax(['images as last_image_updated_at' => fn ($query) => $query->where('is_published', true)->where('is_private', false)], 'updated_at')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'updated_at'])
            ->map(fn (Tag $tag) => [
                'loc' => url(route('gallery.tag', $tag, absolute: false)),
                'lastmod' => $tag->last_image_updated_at
                    ? Carbon::parse($tag->last_image_updated_at)->toAtomString()
                    : $tag->updated_at?->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.5',
            ])
            ->all();

        return $this->urlsetResponse($urls);
    }

    public function artists(): Response
    {
        $urls = Image::query()
            ->where('is_published', true)
            ->where('is_private', false)
            ->whereNotNull('artist_name')
            ->where('artist_name', '!=', '')
            ->selectRaw('artist_name, MAX(updated_at) as last_updated_at')
            ->groupBy('artist_name')
            ->orderBy('artist_name')
            ->get()
            ->map(fn ($row) => [
                'loc' => url(route('gallery.artist', $row->artist_name, absolute: false)),
                'lastmod' => $row->last_updated_at ? Carbon::parse($row->last_updated_at)->toAtomString() : null,
                'changefreq' => 'weekly',
                'priority' => '0.4',
            ])
            ->all();

        return $this->urlsetResponse($urls);
    }

    public function parodies(): Response
    {
        $urls = Image::query()
            ->where('is_published', true)
            ->where('is_private', false)
            ->whereNotNull('parody')
            ->where('parody', '!=', '')
            ->selectRaw('parody, MAX(updated_at) as last_updated_at')
            ->groupBy('parody')
            ->orderBy('parody')
            ->get()
            ->map(fn ($row) => [
                'loc' => url(route('gallery.parody', $row->parody, absolute: false)),
                'lastmod' => $row->last_updated_at ? Carbon::parse($row->last_updated_at)->toAtomString() : null,
                'changefreq' => 'weekly',
                'priority' => '0.4',
            ])
            ->all();

        return $this->urlsetResponse($urls);
    }

    public function posts(): Response
    {
        $urls = Image::query()
            ->where('is_published', true)
            ->where('is_private', false)
            ->with(['additionalImages', 'tags'])
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (Image $image) => [
                'loc' => url(route('images.show', $image->slug, absolute: false)),
                'lastmod' => $image->updated_at->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.6',
                // Image-sitemap entries so Google Images finds every file in a
                // post, NSFW included (the site is served with rating=adult).
                'images' => [
                    $image->direct_url,
                    ...$image->additionalImages->map(fn ($file) => $file->direct_url)->all(),
                ],
                'video' => $image->isPlayableVideo() ? $this->videoEntry($image) : null,
            ])
            ->all();

        return $this->urlsetResponse($urls);
    }

    public function users(): Response
    {
        $urls = $this->listedUsers()
            ->map(fn (User $user) => [
                'loc' => url(route('users.show', $user->username, absolute: false)),
                'lastmod' => $this->userLastModified($user)?->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.4',
            ])
            ->all();

        return $this->urlsetResponse($urls);
    }

    public function journals(): Response
    {
        $urls = $this->listedJournals()
            ->latest('updated_at')
            ->get(['id', 'updated_at'])
            ->map(fn (Journal $journal) => [
                'loc' => url(route('journals.show', $journal, absolute: false)),
                'lastmod' => $journal->updated_at?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.5',
            ])
            ->all();

        return $this->urlsetResponse($urls);
    }

    /** Journal entries are always public; banned authors are left out, as in the users sitemap. */
    private function listedJournals(): Builder
    {
        return Journal::query()->whereHas('user', fn (Builder $user) => $user->where('is_banned', false));
    }

    /**
     * Profiles worth crawling: at least one public post or journal entry.
     *
     * @return Collection<int, User>
     */
    private function listedUsers(): Collection
    {
        return User::query()
            ->where('is_banned', false)
            ->where(fn (Builder $query) => $query
                ->whereHas('images', fn (Builder $images) => $images->publiclyVisible())
                ->orWhereHas('journals'))
            ->withMax(['images as last_post_at' => fn (Builder $images) => $images->publiclyVisible()], 'updated_at')
            ->withMax('journals as last_journal_at', 'updated_at')
            ->orderBy('username')
            ->get();
    }

    /** A profile changes with its posts and journal, not just the account itself. */
    private function userLastModified(User $user): ?Carbon
    {
        return collect([$user->updated_at, $user->last_post_at, $user->last_journal_at])
            ->filter()
            ->map(fn ($date) => Carbon::parse($date))
            ->max();
    }

    /** @return array<string, string|int|null> Google video sitemap fields */
    private function videoEntry(Image $image): array
    {
        return [
            'thumbnail_loc' => $image->thumbnail_direct_url,
            'title' => $image->title,
            'description' => $image->seoDescription(2048),
            'content_loc' => url($image->video_url),
            'duration' => $image->video_duration,
            'publication_date' => $image->created_at?->toAtomString(),
            'family_friendly' => $image->is_nsfw ? 'no' : 'yes',
        ];
    }

    /** @param  array<int, array{loc: string, lastmod: ?string, changefreq: string, priority: string}>  $urls */
    private function urlsetResponse(array $urls): Response
    {
        return response()
            ->view('sitemap', compact('urls'))
            ->header('Content-Type', 'application/xml');
    }
}
