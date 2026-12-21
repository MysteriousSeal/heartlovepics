@extends('layouts.app')

@section('title', $user->username . ' — HeartLovePics')
@section('meta_description', 'View images shared by ' . $user->username . ' on HeartLovePics.')
@section('canonical', route('users.show', $user))

@push('meta')
    @include('partials.og-meta', [
        'title' => '@' . $user->username . ' — HeartLovePics',
        'description' => 'View images shared by ' . $user->username . ' on HeartLovePics.',
        'url' => route('users.show', $user),
        'image' => $ogImage ?? null,
    ])
@endpush

@section('content')
    <section class="user-profile">
        @include('partials.flash')

        @include('partials.user-profile-header', compact('user', 'isOwner', 'uploadCount', 'isFollowing', 'followersCount', 'followingCount'))

        @include('partials.user-profile-tabs', compact('user', 'activeTab', 'uploadCount', 'likedCount', 'bookmarkCount', 'draftCount', 'journalCount', 'isOwner'))

        @include('partials.nsfw-age-modal')
        @if ($images->total() > 0 && ! $isOwner)
            @include('partials.nsfw-gate', ['gateTitle' => 'Some of these posts are for adults.'])
        @endif

        @php
            $sortTabs = ['latest' => 'Latest', 'views' => 'Most viewed', 'likes' => 'Most liked'];
            $sortNotes = ['latest' => 'Newest first', 'views' => 'Most viewed first', 'likes' => 'Most liked first'];
        @endphp
        <div class="gallery-toolbar profile-gallery-toolbar">
            <div class="gallery-toolbar-heading">
                <h2 class="gallery-toolbar-title">{{ $isOwner ? 'Your posts' : 'Posts' }}</h2>
                @if ($images->total() > 0)
                    <p class="gallery-toolbar-meta">{{ number_format($images->total()) }} {{ \Illuminate\Support\Str::plural('post', $images->total()) }}<span aria-hidden="true"> · </span>{{ $sortNotes[$sort] }}</p>
                @endif
            </div>
            @if ($images->total() > 0)
                <div class="gallery-toolbar-controls">
                    @if ($images->total() > 1)
                        <nav class="gallery-sort-tabs" aria-label="Sort posts">
                            @foreach ($sortTabs as $key => $label)
                                <a href="{{ $key === 'latest' ? route('users.show', $user) : route('users.show', [$user, 'sort' => $key]) }}" class="gallery-sort-tab {{ $sort === $key ? 'is-active' : '' }}" @if ($sort === $key) aria-current="page" @endif>{{ $label }}</a>
                            @endforeach
                        </nav>
                    @endif
                    <label class="nsfw-visibility-toggle gallery-nsfw-switch" for="show-nsfw-toggle">
                        <input type="checkbox" id="show-nsfw-toggle" data-age-confirmed="{{ $ageConfirmed ? '1' : '0' }}" @checked($showNsfw)>
                        <span class="nsfw-visibility-switch" aria-hidden="true"></span>
                        <span class="nsfw-visibility-label">Show 18+</span>
                    </label>
                </div>
            @endif
        </div>

        <section class="user-profile-gallery" aria-label="Posts">
            @if ($images->isEmpty())
                @include('partials.empty-state-suggestions', [
                    'message' => $isOwner
                        ? 'You have not shared any images yet.'
                        : $user->username . ' has not shared any images yet.',
                    'suggestions' => $isOwner
                        ? array_values(array_filter([
                            $user->canUploadImages()
                                ? ['label' => 'Upload your first image', 'url' => route('profile.images.create')]
                                : null,
                            ['label' => 'Browse the gallery for inspiration', 'url' => route('home')],
                            ['label' => 'Explore tags', 'url' => route('gallery.tags')],
                        ]))
                        : [
                            ['label' => 'Browse the latest gallery', 'url' => route('gallery.latest')],
                            ['label' => 'See random picks', 'url' => route('gallery.random')],
                            ['label' => 'Explore tags', 'url' => route('gallery.tags')],
                        ],
                ])
            @else
                <div
                    class="masonry"
                    id="gallery"
                    data-next-page="{{ $images->nextPageUrl() }}"
                    data-has-more="{{ $images->hasMorePages() ? 'true' : 'false' }}"
                    data-loaded-count="{{ $images->count() }}"
                >
                    @include('partials.gallery-columns', [
                        'columns' => $columns,
                        'likedMap' => $likedMap,
                        'bookmarkMap' => $bookmarkMap,
                        'lcpImage' => null,
                        'isFirstPage' => $images->onFirstPage(),
                        'showNsfw' => $showNsfw,
                        'showGalleryAuthors' => $showGalleryAuthors,
                        'showGalleryArtists' => $showGalleryArtists,
                        'cardHeading' => 'h3',
                    ])
                </div>

                <div id="gallery-loader" class="gallery-loader {{ $images->hasMorePages() ? '' : 'hidden' }}">
                    <span class="gallery-loader-spinner"></span>
                    <span>Loading more images…</span>
                </div>

                <div id="gallery-sentinel" class="gallery-sentinel" aria-hidden="true"></div>

                @include('partials.gallery-pagination', ['images' => $images])
            @endif
        </section>

        @include('partials.shoutbox', compact('user', 'shouts', 'canShout'))
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/nsfw-toggle.js') }}?v={{ filemtime(public_path('js/nsfw-toggle.js')) }}" defer></script>
    <script src="{{ asset('js/gallery.js') }}?v={{ filemtime(public_path('js/gallery.js')) }}" defer></script>
@endpush