<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Models\Comment;
use App\Models\Follow;
use App\Models\Image;
use App\Models\Parody;
use App\Models\Tag;
use App\Services\FeaturedFeedService;
use App\Services\GalleryActivityService;
use App\Services\VisitCounterService;
use App\Services\ImageViewService;
use App\Services\BookmarkService;
use App\Services\CollectionService;
use App\Services\CommentLikeService;
use App\Services\LikeService;
use App\Services\SiteSettingsService;
use App\Support\GalleryColumns;
use App\Support\HtmlSanitizer;
use App\Support\NsfwPreference;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const SORT_OPTIONS = ['featured', 'latest', 'views', 'likes', 'random', 'following'];

    private const RANDOM_IDS_SESSION_KEY = 'gallery.random_ids';

    /** Third image in the feed (0-based index 2) — LCP candidate in the 4-column layout. */
    private const LCP_IMAGE_INDEX = 2;

    private const RELATED_IMAGE_LIMIT = 4;

    private const SAME_AUTHOR_IMAGE_LIMIT = 4;

    private const SAME_ARTIST_IMAGE_LIMIT = 4;

    private const MASTHEAD_CACHE_TTL_SECONDS = 300;

    public function __construct(private SiteSettingsService $settings) {}

    public function index(Request $request, LikeService $likes, BookmarkService $bookmarks, GalleryActivityService $activity, VisitCounterService $visitCounter, FeaturedFeedService $featured): View|JsonResponse
    {
        $sort = $this->resolveSort($request);

        if ($sort === 'following') {
            abort_unless($request->user(), 401);
        }

        $query = $this->publishedImagesQuery();

        if ($sort === 'following') {
            $this->applyFollowingFilter($query, $request);
        }

        if ($sort === 'featured') {
            $query = $this->paginateInOrder($query, $featured->orderedIds(), FeaturedFeedService::PAGE_SIZE);
        } else {
            $this->applySort($query, $sort, $request);
        }

        return $this->renderGallery($request, $query, $likes, $bookmarks, $activity, $visitCounter, $sort);
    }

    public function search(Request $request, LikeService $likes, BookmarkService $bookmarks, GalleryActivityService $activity, VisitCounterService $visitCounter): View|JsonResponse
    {
        $searchQuery = $request->string('q')->trim()->toString();

        $query = $this->publishedImagesQuery();
        $this->applySearch($query, $searchQuery);
        $query->latest();

        return $this->renderGallery(
            $request,
            $query,
            $likes,
            $bookmarks,
            $activity,
            $visitCounter,
            'search',
            $searchQuery,
        );
    }

    public function tags(Request $request): View
    {
        $sort = $request->query('sort') === 'count' ? 'count' : 'name';

        $tags = Tag::query()
            ->withCount(['images' => fn (Builder $query) => $query->publiclyVisible()])
            ->whereHas('images', fn (Builder $query) => $query->publiclyVisible())
            ->when(
                $sort === 'count',
                fn (Builder $query) => $query->orderByDesc('images_count')->orderBy('name'),
                fn (Builder $query) => $query->orderBy('name'),
            )
            ->get();

        // Distinct posts: summing images_count would count a post once per tag.
        $taggedPostTotal = Image::query()->publiclyVisible()->whereHas('tags')->count();

        return view('home.tags', compact('tags', 'sort', 'taggedPostTotal'));
    }

    public function artists(Request $request): View
    {
        $sort = $request->query('sort') === 'count' ? 'count' : 'name';

        $counts = Image::query()
            ->publiclyVisible()
            ->whereNotNull('artist_name')
            ->where('artist_name', '!=', '')
            ->selectRaw('artist_name, count(*) as images_count')
            ->groupBy('artist_name')
            ->get();

        $profiles = Artist::query()
            ->whereIn('name', $counts->pluck('artist_name'))
            ->get()
            ->keyBy('name');

        $artists = $counts
            ->map(fn ($row) => (object) [
                'name' => $row->artist_name,
                'images_count' => $row->images_count,
                'profile' => $profiles->get($row->artist_name),
            ])
            ->when(
                $sort === 'count',
                fn (Collection $collection) => $collection->sortByDesc('images_count')->values(),
                fn (Collection $collection) => $collection->sortBy('name', SORT_FLAG_CASE | SORT_STRING)->values(),
            );

        return view('home.artists', compact('artists', 'sort'));
    }

    public function parodies(Request $request): View
    {
        $sort = $request->query('sort') === 'count' ? 'count' : 'name';

        $counts = Image::query()
            ->publiclyVisible()
            ->whereNotNull('parody')
            ->where('parody', '!=', '')
            ->selectRaw('parody, count(*) as images_count')
            ->groupBy('parody')
            ->get();

        $profiles = Parody::query()
            ->whereIn('name', $counts->pluck('parody'))
            ->get()
            ->keyBy('name');

        $parodies = $counts
            ->map(fn ($row) => (object) [
                'name' => $row->parody,
                'images_count' => $row->images_count,
                'profile' => $profiles->get($row->parody),
            ])
            ->when(
                $sort === 'count',
                fn (Collection $collection) => $collection->sortByDesc('images_count')->values(),
                fn (Collection $collection) => $collection->sortBy('name', SORT_FLAG_CASE | SORT_STRING)->values(),
            );

        return view('home.parodies', compact('parodies', 'sort'));
    }

    public function tag(string $tag, Request $request, LikeService $likes, BookmarkService $bookmarks, GalleryActivityService $activity, VisitCounterService $visitCounter): View|JsonResponse|RedirectResponse
    {
        $tagModel = Tag::query()->where('slug', $tag)->first();

        // Old name-based URLs (/tags/big%20tits, /tags/Big-Tits) permanently
        // redirect to the slug URL so existing links and rankings carry over.
        if (! $tagModel) {
            $tagModel = Tag::query()->where('slug', mb_strtolower($tag))->first()
                ?? Tag::query()->where('name', Tag::normalizeName(urldecode($tag)))->firstOrFail();

            $query = $request->getQueryString();

            return redirect()->to(route('gallery.tag', $tagModel).($query ? '?'.$query : ''), 301);
        }

        $query = $this->publishedImagesQuery($request->user())
            ->whereHas('tags', fn (Builder $builder) => $builder->where('tags.id', $tagModel->id))
            ->latest();

        return $this->renderGallery(
            $request,
            $query,
            $likes,
            $bookmarks,
            $activity,
            $visitCounter,
            'tag',
            tag: $tagModel,
        );
    }

    public function artist(string $artist, Request $request, LikeService $likes, BookmarkService $bookmarks, GalleryActivityService $activity, VisitCounterService $visitCounter): View|JsonResponse
    {
        $artistName = trim(urldecode($artist));

        $query = $this->publishedImagesQuery()
            ->where('artist_name', $artistName)
            ->latest();

        // There's no separate "artist" entity to look up (artist_name is a free-text
        // field on the image itself) — an artist page only makes sense if at least
        // one visible post currently credits them.
        abort_if($artistName === '' || $query->clone()->doesntExist(), 404);

        $artistModel = Artist::query()->where('name', $artistName)->first();

        return $this->renderGallery(
            $request,
            $query,
            $likes,
            $bookmarks,
            $activity,
            $visitCounter,
            'artist',
            artistName: $artistName,
            artistModel: $artistModel,
        );
    }

    public function parody(string $parody, Request $request, LikeService $likes, BookmarkService $bookmarks, GalleryActivityService $activity, VisitCounterService $visitCounter): View|JsonResponse
    {
        $parodyName = trim(urldecode($parody));

        $query = $this->publishedImagesQuery()
            ->where('parody', $parodyName)
            ->latest();

        abort_if($parodyName === '' || $query->clone()->doesntExist(), 404);

        $parodyModel = Parody::query()->where('name', $parodyName)->first();

        return $this->renderGallery(
            $request,
            $query,
            $likes,
            $bookmarks,
            $activity,
            $visitCounter,
            'parody',
            parodyName: $parodyName,
            parodyModel: $parodyModel,
        );
    }

    public function show(string $slug, Request $request, LikeService $likes, BookmarkService $bookmarks, CommentLikeService $commentLikes, ImageViewService $views, CollectionService $collectionService): View
    {
        $image = Image::query()
            ->where('slug', $slug)
            ->withCount(['likes', 'comments', 'bookmarks'])
            ->with([
                'user',
                'artist',
                'additionalImages',
                'comments' => fn ($query) => $query
                    ->whereNull('parent_id')
                    ->latest()
                    ->withCount('likes')
                    ->with(['user', 'replies' => $this->nestedRepliesQuery()]),
                'tags' => fn ($query) => $query->orderBy('name'),
            ])
            ->firstOrFail();

        if (! $image->isVisibleTo($request->user())) {
            abort(404);
        }

        $isDraft = ! $image->is_published;

        $views->recordDetailView($image, $request->userAgent());

        $isLiked = $likes->isLiked($image, $request);
        $isBookmarked = $bookmarks->isBookmarked($image, $request);
        $allComments = $this->flattenComments($image->comments);
        $commentLikedMap = $commentLikes->likedMapForComments($allComments, $request);
        $commentLikersMap = $commentLikes->recentLikersMapForComments($allComments);

        // Most specific section first; each later section skips posts an
        // earlier one already shows, so no thumbnail appears twice.
        $shownIds = collect([$image->id]);
        $sameArtistImages = $this->sameArtistImagesFor($image, $shownIds);
        $shownIds = $shownIds->merge($sameArtistImages->pluck('id'));
        $relatedImages = $this->relatedImagesFor($image, $shownIds);
        $shownIds = $shownIds->merge($relatedImages->pluck('id'));
        $sameAuthorImages = $this->sameAuthorImagesFor($image, $shownIds);
        $relatedTitle = $image->tags->isNotEmpty() ? 'Related images' : 'More images';

        $showNsfw = NsfwPreference::isEnabled($request);
        $ageConfirmed = NsfwPreference::hasAgeConfirmed($request);

        $canManageImage = $image->user_id !== null
            && $request->user()?->id === $image->user_id;

        $canComment = ! $request->user() || $request->user()->canPost();
        $recentLikers = $likes->recentLikersForImage($image);

        $userCollections = $request->user() ? $collectionService->forUser($request->user()) : collect();
        $collectionMap = $request->user() ? $collectionService->membershipMap($request->user(), $image) : [];

        $imageSchema = $this->imageObjectSchema($image);

        return view('home.show', compact(
            'image',
            'isLiked',
            'isBookmarked',
            'commentLikedMap',
            'commentLikersMap',
            'relatedImages',
            'relatedTitle',
            'sameAuthorImages',
            'sameArtistImages',
            'canManageImage',
            'canComment',
            'isDraft',
            'showNsfw',
            'ageConfirmed',
            'recentLikers',
            'userCollections',
            'collectionMap',
            'imageSchema',
        ));
    }

    /** @param  \Illuminate\Support\Collection<int, int>  $excludeIds */
    private function relatedImagesFor(Image $image, $excludeIds)
    {
        $tagIds = $image->tags->pluck('id');

        $query = Image::query()
            ->publiclyVisible()
            ->whereNotIn('id', $excludeIds)
            ->with('artist')
            ->withCount(['likes', 'comments', 'bookmarks']);

        if ($tagIds->isNotEmpty()) {
            return $query
                ->whereHas('tags', fn (Builder $builder) => $builder->whereIn('tags.id', $tagIds))
                ->withCount([
                    'tags as shared_tags_count' => fn (Builder $builder) => $builder->whereIn('tags.id', $tagIds),
                ])
                ->orderByDesc('shared_tags_count')
                ->orderByDesc('likes_count')
                ->orderByDesc('created_at')
                ->limit(self::RELATED_IMAGE_LIMIT)
                ->get();
        }

        return $query
            ->orderByDesc('likes_count')
            ->orderByDesc('created_at')
            ->limit(self::RELATED_IMAGE_LIMIT)
            ->get();
    }

    /** @param  \Illuminate\Support\Collection<int, int>  $excludeIds */
    private function sameAuthorImagesFor(Image $image, $excludeIds)
    {
        if (! $image->user_id) {
            return collect();
        }

        return Image::query()
            ->publiclyVisible()
            ->where('user_id', $image->user_id)
            ->whereNotIn('id', $excludeIds)
            ->with('artist')
            ->withCount(['likes', 'comments', 'bookmarks'])
            ->inRandomOrder()
            ->limit(self::SAME_AUTHOR_IMAGE_LIMIT)
            ->get();
    }

    /** @param  \Illuminate\Support\Collection<int, int>  $excludeIds */
    private function sameArtistImagesFor(Image $image, $excludeIds)
    {
        if (! filled($image->artist_name)) {
            return collect();
        }

        return Image::query()
            ->publiclyVisible()
            ->where('artist_name', $image->artist_name)
            ->whereNotIn('id', $excludeIds)
            ->with('artist')
            ->withCount(['likes', 'comments', 'bookmarks'])
            ->inRandomOrder()
            ->limit(self::SAME_ARTIST_IMAGE_LIMIT)
            ->get();
    }

    /**
     * One page of posts in a ready-made id order, loading only that page.
     *
     * @param  list<int>  $ids
     */
    private function paginateInOrder(Builder $query, array $ids, int $perPage): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $pageIds = array_slice($ids, ($page - 1) * $perPage, $perPage);
        $position = array_flip($pageIds);

        $images = $query->whereIn('images.id', $pageIds)->get()
            ->sortBy(fn (Image $image) => $position[$image->id])
            ->values();

        return new LengthAwarePaginator($images, count($ids), $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]);
    }

    private function renderGallery(
        Request $request,
        Builder|LengthAwarePaginator $query,
        LikeService $likes,
        BookmarkService $bookmarks,
        GalleryActivityService $activity,
        VisitCounterService $visitCounter,
        string $sort,
        ?string $searchQuery = null,
        ?Tag $tag = null,
        ?string $artistName = null,
        ?Artist $artistModel = null,
        ?string $parodyName = null,
        ?Parody $parodyModel = null,
    ): View|JsonResponse {
        $images = ($query instanceof LengthAwarePaginator ? $query : $query->paginate(20))->withQueryString();

        // Past-the-end pages (?page=999) would otherwise be empty, indexable
        // soft-404s that crawlers keep requesting.
        if ($images->currentPage() > 1 && $images->currentPage() > $images->lastPage()) {
            abort(404);
        }

        $likedMap = $likes->likedMapForImages($images, $request);
        $bookmarkMap = $bookmarks->bookmarkedMapForImages($images, $request);
        $offset = ($images->currentPage() - 1) * $images->perPage();
        $columns = GalleryColumns::distribute($images, $offset);

        $showNsfw = NsfwPreference::isEnabled($request);
        $ageConfirmed = NsfwPreference::hasAgeConfirmed($request);
        $showGalleryAuthors = $this->settings->showGalleryAuthors();
        $showGalleryArtists = $this->settings->showGalleryArtists();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('partials.gallery-items', compact('images', 'likedMap', 'bookmarkMap', 'showNsfw', 'showGalleryAuthors', 'showGalleryArtists') + [
                    // Same heading level as the first page (see home/index.blade.php).
                    'cardHeading' => $sort === 'featured' ? 'h3' : 'h2',
                ])->render(),
                'offset' => $offset,
                'next_page_url' => $images->nextPageUrl(),
                'has_more' => $images->hasMorePages(),
            ]);
        }

        $totalImages = $images->total();
        $lcpImage = $images->getCollection()->get(self::LCP_IMAGE_INDEX) ?? $images->first();
        $isFirstPage = $images->currentPage() === 1;
        $isHome = $sort === 'featured' && $isFirstPage;
        // The masthead (what the site is, its figures, top artists) heads the
        // main feeds: Featured, Latest, Most viewed, Most liked.
        $showMasthead = in_array($sort, ['featured', 'latest', 'views', 'likes'], true) && $isFirstPage;
        $masthead = $showMasthead ? $this->mastheadData() : null;
        $featuredArtists = Artist::hydrate($masthead['featured_artists'] ?? []);
        $homeStats = $masthead['stats'] ?? null;
        // Tag/artist/parody pages are landing pages: show the tags that most
        // often appear alongside, and use them in the meta description.
        $relatedTags = in_array($sort, ['tag', 'artist', 'parody'], true) && $images->total() > 0
            ? $this->relatedTags($query, $tag)
            : collect();

        $searchMatches = $sort === 'search' ? $this->searchMatches((string) $searchQuery) : collect();

        $pageMeta = $this->pageMeta($sort, $searchQuery, $images, $tag, $artistName, $parodyName);
        $pageMeta = $this->enrichLandingMeta($pageMeta, $sort, $images, $relatedTags, $tag, $artistName, $artistModel, $parodyName, $parodyModel);

        $collectionSchema = $isFirstPage && $images->total() > 0
            ? $this->collectionSchema($sort, $pageMeta, $tag, $artistName, $parodyName)
            : null;

        // Paginated pages need their own title/description, or every ?page=N
        // shows up in search as a duplicate of page 1.
        if (! $isFirstPage) {
            $page = $images->currentPage();
            $pageMeta['title'] = Str::replaceLast(' — HeartLovePics', " — Page {$page} — HeartLovePics", $pageMeta['title']);
            $pageMeta['description'] = "Page {$page} of {$images->lastPage()}. {$pageMeta['description']}";
        }
        if ($isHome && $featuredArtists->isNotEmpty()) {
            $pageMeta['description'] = 'Adult comics, transformation stories and parodies from '
                .$featuredArtists->take(3)->pluck('name')->join(', ', ' and ')
                .' and more. Every post credits its artist. Free to browse, 18+.';
        }
        // Link previews (Discord, X, iMessage…) sit outside the age gate, so
        // they never use an NSFW image.
        $sfwPreview = $images->getCollection()->first(fn (Image $image) => ! $image->is_nsfw);
        $pageMeta['og_image'] = $sfwPreview?->direct_url ?? $activity->defaultOgImageUrl();

        $imageListSchema = $isHome
            ? $this->imageListSchema($images)
            : null;

        return view('home.index', compact(
            'images',
            'likedMap',
            'bookmarkMap',
            'columns',
            'sort',
            'searchQuery',
            'searchMatches',
            'tag',
            'artistName',
            'artistModel',
            'parodyName',
            'parodyModel',
            'totalImages',
            'featuredArtists',
            'homeStats',
            'isHome',
            'showMasthead',
            'lcpImage',
            'isFirstPage',
            'pageMeta',
            'showNsfw',
            'showGalleryAuthors',
            'showGalleryArtists',
            'ageConfirmed',
            'imageListSchema',
            'relatedTags',
            'collectionSchema',
        ));
    }

    /**
     * ItemList/ImageObject structured data for Google Images on the homepage.
     * NSFW posts are included (the whole site is served with
     * rating=adult and each item carries isFamilyFriendly) so they can be
     * surfaced to SafeSearch-off users; link-preview images (OG/Twitter)
     * still exclude NSFW files — see home/show.blade.php.
     */
    private function imageListSchema(LengthAwarePaginator $images): ?array
    {
        $items = $images->getCollection()->values();

        if ($items->isEmpty()) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'itemListElement' => $items->map(fn (Image $image, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'url' => route('images.show', $image->slug),
                'item' => $this->imageObjectData($image, withKeywords: false),
            ])->values()->all(),
        ];
    }

    /**
     * ImageObject + BreadcrumbList structured data for a post's detail page.
     * Only for genuinely public posts (published, non-private) — a draft or
     * private image isn't reachable by a crawler anyway (isVisibleTo() 404s
     * it), but there's no reason to emit "please index this" data for it
     * even when the owner is the one viewing the page.
     *
     * @return list<array<string, mixed>>|null
     */
    private function imageObjectSchema(Image $image): ?array
    {
        if (! $image->is_published || $image->is_private) {
            return null;
        }

        $crumbs = [['HeartLovePics', route('home')]];
        if ($image->hasArtistCredit()) {
            $crumbs[] = ['Artists', route('gallery.artists')];
            $crumbs[] = [$image->artist_name, route('gallery.artist', $image->artist_name)];
        } elseif ($image->user) {
            $crumbs[] = ['@'.$image->user->username, route('users.show', $image->user->username)];
        }
        $crumbs[] = [$image->title, route('images.show', $image->slug)];

        return [
            [
                '@context' => 'https://schema.org',
                ...$this->imageObjectData($image),
                'url' => route('images.show', $image->slug),
                'dateModified' => $image->updated_at->toIso8601String(),
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect($crumbs)->map(fn (array $crumb, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $crumb[0],
                    'item' => $crumb[1],
                ])->all(),
            ],
        ];
    }

    /**
     * Shared ImageObject fields. The creator is the credited artist (with a
     * link to their artist page) when there is one — the uploader is often
     * just reposting — falling back to the uploader's profile.
     *
     * @return array<string, mixed>
     */
    private function imageObjectData(Image $image, bool $withKeywords = true): array
    {
        $creator = match (true) {
            $image->hasArtistCredit() => [
                '@type' => 'Person',
                'name' => $image->artist_name,
                'url' => route('gallery.artist', $image->artist_name),
            ],
            $image->user !== null => [
                '@type' => 'Person',
                'name' => $image->user->username,
                'url' => route('users.show', $image->user->username),
            ],
            default => null,
        };

        $keywords = $withKeywords && $image->relationLoaded('tags')
            ? $image->tags->pluck('name')->implode(', ')
            : '';

        return [
            '@type' => 'ImageObject',
            'contentUrl' => $image->direct_url,
            'thumbnailUrl' => $image->thumbnail_direct_url,
            'name' => $image->title,
            'description' => $image->seoDescription(200),
            'datePublished' => $image->created_at->toIso8601String(),
            'isFamilyFriendly' => ! $image->is_nsfw,
            ...($image->width && $image->height ? [
                'width' => $image->width,
                'height' => $image->height,
            ] : []),
            ...($creator ? ['creator' => $creator, 'creditText' => $creator['name']] : []),
            ...($keywords !== '' ? ['keywords' => $keywords] : []),
        ];
    }

    /**
     * Figures and top artists for the homepage masthead. Cached as plain
     * values: the cache can't hold Eloquent models.
     *
     * @return array{featured_artists: list<array<string, mixed>>, stats: array{artists: int, tags: int, updated: ?string}}
     */
    private function mastheadData(): array
    {
        return Cache::remember('home.masthead', self::MASTHEAD_CACHE_TTL_SECONDS, function () {
            $credited = Artist::query()
                ->where('name', '!=', 'Anonymous')
                ->whereHas('images', fn (Builder $query) => $query->publiclyVisible());

            return [
                'featured_artists' => (clone $credited)
                    ->withCount(['images' => fn (Builder $query) => $query->publiclyVisible()])
                    ->orderByDesc('images_count')
                    ->orderBy('name')
                    ->limit(6)
                    ->get()
                    ->map(fn (Artist $artist) => $artist->getAttributes())
                    ->all(),
                'stats' => [
                    'artists' => $credited->count(),
                    'tags' => Tag::query()->whereHas('images', fn (Builder $query) => $query->publiclyVisible())->count(),
                    'updated' => Image::query()->publiclyVisible()->max('created_at'),
                ],
            ];
        });
    }

    private function publishedImagesQuery(): Builder
    {
        return Image::query()
            ->publiclyVisible()
            ->select('images.*')
            ->with(['user', 'artist'])
            ->selectSub(
                DB::table('images as artist_images')
                    ->selectRaw('count(*)')
                    ->where('artist_images.is_published', true)
                    ->where('artist_images.is_private', false)
                    ->whereNull('artist_images.deleted_at')
                    ->whereColumn('artist_images.artist_name', 'images.artist_name'),
                'artist_posts_count',
            )
            ->withCount(['likes', 'comments', 'bookmarks', 'additionalImages']);
    }

    private function applySort(Builder $query, string $sort, Request $request): void
    {
        match ($sort) {
            'views' => $query->orderByDesc('views')->orderByDesc('created_at'),
            'likes' => $query->orderByDesc('likes_count')->orderByDesc('created_at'),
            'random' => $this->applyRandomOrder($query, $request),
            default => $query->latest(),
        };
    }

    private function applyFollowingFilter(Builder $query, Request $request): void
    {
        $followingIds = Follow::query()
            ->where('follower_id', $request->user()->id)
            ->pluck('following_id');

        if ($followingIds->isEmpty()) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->whereIn('user_id', $followingIds);
    }

    private function applySearch(Builder $query, string $searchQuery): void
    {
        if ($searchQuery === '') {
            return;
        }

        $query->where(function (Builder $builder) use ($searchQuery) {
            $builder->where('title', 'like', "%{$searchQuery}%")
                ->orWhere('description', 'like', "%{$searchQuery}%")
                ->orWhere('alt_text', 'like', "%{$searchQuery}%");
        });
    }

    /**
     * Tags, artists and parodies whose name contains the search, most posts
     * first. Post search doesn't look at these, so the page links to them.
     *
     * @return Collection<string, Collection<int, object{name: string, url: string, count: int, image?: ?string, initials?: string}>>
     */
    private function searchMatches(string $searchQuery): Collection
    {
        if ($searchQuery === '') {
            return collect();
        }

        $tags = Tag::query()
            ->where('name', 'like', "%{$searchQuery}%")
            ->whereHas('images', fn (Builder $query) => $query->publiclyVisible())
            ->withCount(['images' => fn (Builder $query) => $query->publiclyVisible()])
            ->orderByDesc('images_count')
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->toBase()
            ->map(fn (Tag $tag) => (object) [
                'name' => $tag->name,
                'url' => route('gallery.tag', $tag),
                'count' => $tag->images_count,
            ]);

        $credits = fn (string $column, string $route, callable $pictures) => Image::query()
            ->publiclyVisible()
            ->where($column, 'like', "%{$searchQuery}%")
            ->selectRaw("{$column} as name, count(*) as images_count")
            ->groupBy($column)
            ->orderByDesc('images_count')
            ->orderBy($column)
            ->limit(8)
            ->toBase()
            ->get()
            ->pipe(function (Collection $rows) use ($route, $pictures) {
                $images = $pictures($rows->pluck('name'));

                return $rows->map(fn (object $row) => (object) [
                    'name' => $row->name,
                    'url' => route($route, $row->name),
                    'count' => (int) $row->images_count,
                    'image' => $images->get($row->name),
                    'initials' => mb_strtoupper(mb_substr($row->name, 0, 1)),
                ]);
            });

        $avatars = fn (Collection $names) => Artist::query()->whereIn('name', $names)->get()
            ->mapWithKeys(fn (Artist $artist) => [$artist->name => $artist->hasAvatar() ? $artist->avatar_url : null]);
        $covers = fn (Collection $names) => Parody::query()->whereIn('name', $names)->get()
            ->mapWithKeys(fn (Parody $parody) => [$parody->name => $parody->hasCover() ? $parody->cover_url : null]);

        return collect([
            'Tags' => $tags,
            'Artists' => $credits('artist_name', 'gallery.artist', $avatars),
            'Parodies' => $credits('parody', 'gallery.parody', $covers),
        ])->filter(fn (Collection $entries) => $entries->isNotEmpty());
    }

    private function resolveSort(Request $request): string
    {
        $sort = $request->route('sort', 'latest');

        return in_array($sort, self::SORT_OPTIONS, true) ? $sort : 'latest';
    }

    private function applyRandomOrder(Builder $query, Request $request): void
    {
        if ((int) $request->query('page', 1) === 1 || ! $request->session()->has(self::RANDOM_IDS_SESSION_KEY)) {
            $ids = Image::query()
                ->where('is_published', true)
                ->pluck('id')
                ->shuffle()
                ->values()
                ->all();

            $request->session()->put(self::RANDOM_IDS_SESSION_KEY, $ids);
        }

        $ids = $request->session()->get(self::RANDOM_IDS_SESSION_KEY, []);

        if ($ids === []) {
            $query->inRandomOrder();

            return;
        }

        $cases = collect($ids)
            ->map(fn (int $id, int $index) => "WHEN {$id} THEN {$index}")
            ->implode(' ');

        $query
            ->whereIn('id', $ids)
            ->orderByRaw("CASE id {$cases} END");
    }

    /** @return array{title: string, heading: string, description: string, canonical: string, noindex: bool} */
    private function pageMeta(string $sort, ?string $searchQuery, LengthAwarePaginator $images, ?Tag $tag = null, ?string $artistName = null, ?string $parodyName = null): array
    {
        if ($sort === 'tag' && $tag) {
            $title = "Tag: {$tag->name} — HeartLovePics";
            $description = "Browse images tagged with \"{$tag->name}\" in the HeartLovePics gallery.";

            return [
                'title' => $title,
                'heading' => "Tag: {$tag->name}",
                'description' => $description,
                'canonical' => $this->canonicalUrl($images, route('gallery.tag', $tag)),
                // Thin/empty tag pages have nothing for a crawler to index.
                'noindex' => $images->total() === 0,
            ];
        }

        if ($sort === 'artist' && $artistName) {
            $title = "Art by {$artistName} — HeartLovePics";
            $description = "Browse images credited to {$artistName} on HeartLovePics.";

            return [
                'title' => $title,
                'heading' => "Art by {$artistName}",
                'description' => $description,
                'canonical' => $this->canonicalUrl($images, route('gallery.artist', $artistName)),
                // Thin/empty artist pages have nothing for a crawler to index.
                'noindex' => $images->total() === 0,
            ];
        }

        if ($sort === 'parody' && $parodyName) {
            $title = "Parody: {$parodyName} — HeartLovePics";
            $description = "Browse images parodying {$parodyName} on HeartLovePics.";

            return [
                'title' => $title,
                'heading' => "Parody: {$parodyName}",
                'description' => $description,
                'canonical' => $this->canonicalUrl($images, route('gallery.parody', $parodyName)),
                'noindex' => $images->total() === 0,
            ];
        }

        if ($sort === 'search') {
            $title = $searchQuery
                ? "Search: {$searchQuery} — HeartLovePics"
                : 'Search — HeartLovePics';

            $description = $searchQuery
                ? "Search results for \"{$searchQuery}\" in the HeartLovePics gallery."
                : 'Search the HeartLovePics gallery by title or description.';

            return [
                'title' => $title,
                'heading' => $searchQuery ? "Results for \"{$searchQuery}\"" : 'Search the gallery',
                'description' => $description,
                'canonical' => $this->canonicalUrl($images, route('gallery.search', $searchQuery ? ['q' => $searchQuery] : [])),
                // Search result pages are unbounded (any query string) and mostly
                // thin/duplicate content — keep them out of the index entirely.
                'noindex' => true,
            ];
        }

        $sortMeta = [
            'latest' => [
                'title' => 'Latest Adult Comics & Art — HeartLovePics',
                'heading' => 'Latest posts',
                'description' => 'The newest adult comics, transformation stories and parodies on HeartLovePics, each credited to the artist who drew it.',
                'route' => 'gallery.latest',
            ],
            'featured' => [
                'title' => 'Adult Comics & Transformation Art — HeartLovePics',
                'heading' => 'Featured posts',
                'description' => 'Adult comics, transformation stories and parodies, each credited to the artist who drew it. Free to browse, 18+.',
                'route' => 'home',
            ],
            'views' => [
                'title' => 'Most Viewed — HeartLovePics',
                'heading' => 'Most viewed images',
                'description' => 'Discover the most viewed images on HeartLovePics. See what the community has been exploring lately.',
                'route' => 'gallery.views',
            ],
            'likes' => [
                'title' => 'Most Liked — HeartLovePics',
                'heading' => 'Most liked images',
                'description' => 'See the community\'s favorite images on HeartLovePics, sorted by the most likes.',
                'route' => 'gallery.likes',
            ],
            'random' => [
                'title' => 'Random — HeartLovePics',
                'heading' => 'Random images',
                'description' => 'Explore a fresh random shuffle of images from the HeartLovePics gallery.',
                'route' => 'gallery.random',
            ],
            'following' => [
                'title' => 'Following — HeartLovePics',
                'heading' => 'Images from people you follow',
                'description' => 'See the latest images from creators you follow on HeartLovePics.',
                'route' => 'gallery.following',
            ],
        ];

        $meta = $sortMeta[$sort] ?? $sortMeta['latest'];

        return [
            'title' => $meta['title'],
            'heading' => $meta['heading'],
            'description' => $meta['description'],
            'canonical' => $this->canonicalUrl($images, route($meta['route'])),
            // "Random" reshuffles on every request (duplicate/inconsistent content
            // for a crawler) and "following" is a personalized, auth-gated view —
            // neither is meaningful to index. Featured is reordered daily, so only
            // its first page (the homepage) is; /latest is the stable way in to
            // older posts. Every other sort is real, stable,
            // crawlable content and stays indexable.
            'noindex' => in_array($sort, ['random', 'following'], true)
                || ($sort === 'featured' && $images->currentPage() > 1),
        ];
    }

    /**
     * Tags most often found on the images in this gallery (excluding the tag
     * being browsed), for the "related tags" links and meta description.
     *
     * @return \Illuminate\Support\Collection<int, Tag>
     */
    private function relatedTags(Builder $galleryQuery, ?Tag $exclude = null, int $limit = 12)
    {
        $imageIds = (clone $galleryQuery)->reorder()->select('images.id')->toBase();

        return Tag::query()
            ->select('tags.id', 'tags.name', 'tags.slug')
            ->selectRaw('count(*) as related_count')
            ->join('image_tag', 'image_tag.tag_id', '=', 'tags.id')
            ->whereIn('image_tag.image_id', $imageIds)
            ->when($exclude, fn (Builder $query) => $query->where('tags.id', '!=', $exclude->id))
            ->groupBy('tags.id', 'tags.name', 'tags.slug')
            ->orderByDesc('related_count')
            ->orderBy('tags.name')
            ->limit($limit)
            ->get();
    }

    /**
     * Titles/descriptions for tag, artist and parody pages: image count in the
     * title, and a description built from the artist/parody bio when there is
     * one, otherwise from the related tags.
     */
    private function enrichLandingMeta(array $meta, string $sort, LengthAwarePaginator $images, $relatedTags, ?Tag $tag, ?string $artistName, ?Artist $artistModel, ?string $parodyName, ?Parody $parodyModel): array
    {
        $total = $images->total();
        if ($total === 0 || ! in_array($sort, ['tag', 'artist', 'parody'], true)) {
            return $meta;
        }

        $count = number_format($total).' '.Str::plural('image', $total);
        $tagNames = $relatedTags->pluck('name')->all();

        [$title, $intro, $listLabel, $bio] = match ($sort) {
            'tag' => [
                Str::ucfirst($tag->name)." — {$count}",
                "Browse {$count} tagged \"{$tag->name}\" on HeartLovePics.",
                'Related',
                null,
            ],
            'artist' => [
                "Art by {$artistName} — {$count}",
                "Browse {$count} by {$artistName} on HeartLovePics.",
                'Popular tags',
                $artistModel?->hasDescription() ? HtmlSanitizer::toPlainText($artistModel->description) : null,
            ],
            'parody' => [
                "{$parodyName} parody — {$count}",
                "Browse {$count} parodying {$parodyName} on HeartLovePics.",
                'Popular tags',
                $parodyModel?->hasDescription() ? HtmlSanitizer::toPlainText($parodyModel->description) : null,
            ],
        };

        $meta['title'] = "{$title} — HeartLovePics";
        $meta['description'] = filled($bio)
            ? Str::limit(trim($bio), 160)
            : $this->appendNameList($intro, $listLabel, $tagNames, 160);

        return $meta;
    }

    /** Appends "Label: a, b, c." adding whole names while under $limit chars. */
    private function appendNameList(string $text, string $label, array $names, int $limit): string
    {
        $included = [];
        foreach ($names as $name) {
            if (mb_strlen($text.' '.$label.': '.implode(', ', [...$included, $name]).'.') > $limit) {
                break;
            }
            $included[] = $name;
        }

        return $included === [] ? $text : $text.' '.$label.': '.implode(', ', $included).'.';
    }

    /**
     * CollectionPage + BreadcrumbList for tag/artist/parody landing pages.
     *
     * @return list<array<string, mixed>>|null
     */
    private function collectionSchema(string $sort, array $meta, ?Tag $tag, ?string $artistName, ?string $parodyName): ?array
    {
        $crumbs = match ($sort) {
            'tag' => [['Tags', route('gallery.tags')], [$tag->name, route('gallery.tag', $tag)]],
            'artist' => [['Artists', route('gallery.artists')], [$artistName, route('gallery.artist', $artistName)]],
            'parody' => [['Parodies', route('gallery.parodies')], [$parodyName, route('gallery.parody', $parodyName)]],
            default => null,
        };

        if ($crumbs === null) {
            return null;
        }

        $crumbs = [['HeartLovePics', route('home')], ...$crumbs];

        return [
            [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => Str::beforeLast($meta['title'], ' — HeartLovePics'),
                'description' => $meta['description'],
                'url' => $meta['canonical'],
                'isPartOf' => ['@type' => 'WebSite', 'name' => 'HeartLovePics', 'url' => route('home')],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect($crumbs)->map(fn (array $crumb, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $crumb[0],
                    'item' => $crumb[1],
                ])->all(),
            ],
        ];
    }

    private function canonicalUrl(LengthAwarePaginator $images, string $baseUrl): string
    {
        if ($images->currentPage() <= 1) {
            return $baseUrl;
        }

        return $images->url($images->currentPage());
    }

    private function nestedRepliesQuery(int $remainingDepth = Comment::MAX_REPLY_DEPTH): Closure
    {
        return function ($query) use ($remainingDepth) {
            $query->withCount('likes')->with('user')->latest();

            if ($remainingDepth > 1) {
                $query->with(['replies' => $this->nestedRepliesQuery($remainingDepth - 1)]);
            }
        };
    }

    /** @param  Collection<int, Comment>  $comments */
    private function flattenComments(Collection $comments): Collection
    {
        return $comments->flatMap(function (Comment $comment) {
            return collect([$comment])->concat(
                $this->flattenComments($comment->replies)
            );
        });
    }
}
