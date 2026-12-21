@extends('layouts.app')

@section('title', $image->seoTitle())

@php
    $ogDescription = $image->seoDescription();
@endphp

@section('meta_description', $ogDescription)
@section('canonical', route('images.show', $image->slug))

@php
    $blurNsfw = $image->is_nsfw && !($ageConfirmed ?? false);
@endphp

@if (! $blurNsfw)
    @push('preload')
        <link rel="preload" as="image" href="{{ $image->direct_url }}" fetchpriority="high">
    @endpush
@endif

@push('meta')
    @include('partials.og-meta', [
        'title' => $image->seoTitle(),
        'description' => $ogDescription,
        'url' => url(route('images.show', $image->slug)),
        // NSFW posts never get their raw image in the OG/Twitter preview — link
        // unfurls on Discord/Slack/iMessage/X would otherwise expose the
        // unblurred image outside the site's own age-gate.
        'image' => $image->is_nsfw ? null : $image->direct_url,
        'imageWidth' => $image->width,
        'imageHeight' => $image->height,
        'imageAlt' => $image->seo_alt,
        'type' => 'article',
    ])
    @if ($image->isPlayableVideo() && ! $image->is_nsfw)
        <meta property="og:video" content="{{ url($image->video_url) }}">
        <meta property="og:video:type" content="video/mp4">
        @if ($image->width && $image->height)
            <meta property="og:video:width" content="{{ $image->width }}">
            <meta property="og:video:height" content="{{ $image->height }}">
        @endif
    @endif

    @if ($imageSchema ?? null)
        <script type="application/ld+json">
            {!! json_encode($imageSchema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
        </script>
    @endif
@endpush

@section('content')
    <article
        class="image-detail"
        @if ($image->is_nsfw)
            data-nsfw-detail="1"
            data-age-confirmed="{{ ($ageConfirmed ?? false) ? '1' : '0' }}"
            data-home-url="{{ route('home') }}"
        @endif
    >
        <div class="image-detail-toolbar">
            <a href="{{ route('home') }}" class="back-link">&larr; Back to gallery</a>

            {{-- Layout switch disabled: post pages are side by side only.
            <div class="layout-toggle" role="group" aria-label="Post layout">
                <button type="button" class="layout-toggle-btn" data-layout-option="stacked" aria-pressed="true" title="Stacked layout">
                    <svg viewBox="0 0 20 16" width="18" height="15" aria-hidden="true">
                        <rect x="1" y="1" width="18" height="8" rx="1"/>
                        <rect x="1" y="11" width="18" height="1.6" rx="0.8"/>
                        <rect x="1" y="14" width="11" height="1.6" rx="0.8"/>
                    </svg>
                    <span>Stacked</span>
                </button>
                <button type="button" class="layout-toggle-btn" data-layout-option="side_by_side" aria-pressed="false" title="Side by side layout">
                    <svg viewBox="0 0 20 16" width="18" height="15" aria-hidden="true">
                        <rect x="1" y="1" width="8.2" height="1.6" rx="0.8"/>
                        <rect x="1" y="4.7" width="8.2" height="1.6" rx="0.8"/>
                        <rect x="1" y="8.4" width="5.5" height="1.6" rx="0.8"/>
                        <rect x="10.8" y="1" width="8.2" height="14" rx="1"/>
                    </svg>
                    <span>Side by side</span>
                </button>
            </div>
            --}}
        </div>

        @include('partials.flash')

        @if ($isDraft ?? false)
            <p class="draft-banner">This image is a draft and only visible to you.</p>
        @elseif ($image->is_private)
            <p class="draft-banner">This image is private — only visible to you on your profile.</p>
        @endif

        <div class="image-detail-columns">
            <header class="image-detail-heading">
                @php
                    $comicTag = $image->tags->first(fn ($tag) => $tag->name === 'comic');
                @endphp
                @if ($comicTag || filled($image->parody))
                    <p class="image-detail-eyebrow">
                        @if ($comicTag)
                            <a href="{{ route('gallery.tag', $comicTag) }}">Comic</a>
                        @endif
                        @if ($comicTag && filled($image->parody))
                            <span aria-hidden="true">·</span>
                        @endif
                        @if (filled($image->parody))
                            <a href="{{ route('gallery.parody', $image->parody) }}">{{ $image->parody }} parody</a>
                        @endif
                    </p>
                @endif
                <h1>{{ $image->title }}</h1>
                @include('partials.image-detail-byline', ['image' => $image])

                @if ($image->is_nsfw)
                    <p class="content-warning-banner">
                        <strong>Content warning:</strong>
                        {{ $image->content_warning ?: 'Adults only (NSFW)' }}
                    </p>
                @endif
            </header>

            <div class="image-detail-columns-media">
                @include('partials.image-detail-gallery', ['image' => $image, 'blurNsfw' => $blurNsfw])
            </div>

            <div class="image-detail-columns-content">
                <div class="image-detail-info">
                    @include('partials.image-detail-content', compact('image', 'recentLikers', 'canManageImage', 'isDraft', 'isLiked', 'isBookmarked', 'userCollections', 'collectionMap'))
                </div>

                @include('partials.image-comments')
            </div>
        </div>

        @include('partials.related-images', [
            'id' => 'more-by-artist',
            'relatedImages' => $sameArtistImages,
            'title' => 'More by ' . $image->artist_name,
            'moreUrl' => $image->hasArtistCredit() ? route('gallery.artist', $image->artist_name) : null,
            'eyebrow' => 'From the artist',
            'avatarUrl' => $image->artist?->hasAvatar() ? $image->artist->avatar_url : null,
            'showNsfw' => $showNsfw,
        ])

        @include('partials.related-images', [
            'id' => 'related',
            'relatedImages' => $relatedImages,
            'title' => $relatedTitle ?? 'More images',
            'moreUrl' => $image->tags->isNotEmpty() ? route('gallery.tag', $image->tags->first()) : route('home'),
            'eyebrow' => $image->tags->isNotEmpty() ? 'Similar tags' : 'Popular right now',
            'showNsfw' => $showNsfw,
        ])

        @include('partials.related-images', [
            'id' => 'more-by-author',
            'relatedImages' => $sameAuthorImages,
            'title' => 'More from @' . $image->user?->username,
            'moreUrl' => $image->user ? route('users.show', $image->user) : null,
            'eyebrow' => 'From the uploader',
            'avatarUser' => $image->user,
            'showNsfw' => $showNsfw,
        ])
    </article>

    @if ($image->is_nsfw)
        @include('partials.nsfw-age-modal')
    @endif

    @include('partials.image-lightbox')
@endsection

@push('scripts')
    <script src="{{ asset('js/comments.js') }}?v={{ filemtime(public_path('js/comments.js')) }}" defer></script>
    <script src="{{ asset('js/image-detail-gallery.js') }}?v={{ filemtime(public_path('js/image-detail-gallery.js')) }}" defer></script>
    <script src="{{ asset('js/lightbox.js') }}?v={{ filemtime(public_path('js/lightbox.js')) }}" defer></script>
    {{-- Layout switch disabled (see the toolbar above). --}}
    {{-- <script src="{{ asset('js/image-detail-layout.js') }}?v={{ filemtime(public_path('js/image-detail-layout.js')) }}" defer></script> --}}
    @if ($image->is_nsfw)
        <script src="{{ asset('js/nsfw-toggle.js') }}?v={{ filemtime(public_path('js/nsfw-toggle.js')) }}" defer></script>
    @endif
@endpush
