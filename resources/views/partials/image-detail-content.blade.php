@php
    $likers = $recentLikers ?? ['users' => collect(), 'others_count' => 0, 'total' => 0];
    $firstLiker = $likers['users']->first();
    $artistProfiles = array_filter([
        'deviantart' => ['DeviantArt', $image->artist?->deviantart_url],
        'furaffinity' => ['FurAffinity', $image->artist?->furaffinity_url],
        'pixiv' => ['Pixiv', $image->artist?->pixiv_url],
        'x' => ['X', $image->artist?->x_url],
        'patreon' => ['Patreon', $image->artist?->patreon_url],
    ], fn (array $profile) => filled($profile[1]));
    $viewCount = (int) $image->views;
    $commentCount = (int) ($image->comments_count ?? 0);
@endphp

<div class="image-detail-actions">
    <div class="image-detail-header-actions">
        @include('partials.like-button', ['image' => $image, 'liked' => $isLiked, 'label' => 'Like'])
        @include('partials.bookmark-button', ['image' => $image, 'bookmarked' => $isBookmarked, 'label' => 'Save'])
        @auth
            @include('partials.collection-picker', [
                'image' => $image,
                'bookmarked' => $isBookmarked,
                'userCollections' => $userCollections,
                'collectionMap' => $collectionMap,
            ])
        @endauth
    </div>
    <div class="image-detail-stats">
        <span class="image-detail-stat">
            <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">
                <path fill="currentColor" d="M12 5C7 5 2.73 8.11 1 12.5 2.73 16.89 7 20 12 20s9.27-3.11 11-7.5C21.27 8.11 17 5 12 5zm0 12.5c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
            </svg>
            {{ number_format($viewCount) }}<span class="sr-only"> {{ \Illuminate\Support\Str::plural('view', $viewCount) }}</span>
        </span>
        <a href="#comments" class="image-detail-stat">
            <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false">
                <path d="M4 5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 4V5Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
            </svg>
            {{ number_format($commentCount) }}<span class="sr-only"> {{ \Illuminate\Support\Str::plural('comment', $commentCount) }}</span>
        </a>
    </div>
</div>

@if ($image->hasDescription())
    <div class="image-detail-description">
        {!! $image->description_html !!}
    </div>
@endif

@if ($image->hasArtistCredit() && $artistProfiles !== [])
    <section class="image-detail-section" aria-labelledby="support-artist-title">
        <div class="image-artist-card">
            <div class="image-artist-card-head">
                @if ($image->artist?->hasAvatar())
                    <img src="{{ $image->artist->avatar_url }}" alt="" width="44" height="44" class="image-artist-card-avatar" loading="lazy">
                @else
                    <span class="image-artist-card-avatar image-detail-creator-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($image->artist_name, 0, 1)) }}</span>
                @endif
                <div>
                    <h2 class="image-artist-card-title" id="support-artist-title">Support {{ $image->artist_name }}</h2>
                    <p class="image-artist-card-text">Follow the artist and find more of their work.</p>
                </div>
            </div>
            <div class="image-artist-card-links">
                @foreach ($artistProfiles as $platform => [$site, $url])
                    <a href="{{ $url }}" class="image-artist-platform image-artist-platform--{{ $platform }}" target="_blank" rel="noopener noreferrer nofollow">
                        <span class="image-artist-platform-dot" aria-hidden="true"></span>
                        {{ $site }}<span class="sr-only"> (opens in a new tab)</span>
                        <svg viewBox="0 0 12 12" width="10" height="10" aria-hidden="true" focusable="false">
                            <path d="M4.5 2.5h5v5M9.5 2.5 3 9" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="square"/>
                        </svg>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif

@if (filled($image->parody))
    <section class="image-detail-section" aria-labelledby="parody-title">
        <h2 class="image-detail-section-title" id="parody-title">Parody</h2>
        <a href="{{ route('gallery.parody', $image->parody) }}" class="image-parody-chip">
            <svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false">
                <path d="M2.5 3.5h11v6.5a5.5 4.5 0 0 1-11 0z" fill="none" stroke="currentColor" stroke-width="1.3"/>
                <path d="M5.5 7h1M9.5 7h1M6 10.5c1.2.9 2.8.9 4 0" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="square"/>
            </svg>
            {{ $image->parody }}
        </a>
    </section>
@endif

@include('partials.image-tags', ['image' => $image])

@if ($likers['total'] > 0)
    <section class="image-detail-section" aria-labelledby="liked-by-title">
        <h2 class="image-detail-section-title" id="liked-by-title">Liked by</h2>
        <div class="image-detail-likers">
            <div class="liked-by-avatars">
                @foreach ($likers['users'] as $user)
                    <a href="{{ route('users.show', $user) }}" class="liked-by-avatar-link" title="{{ '@'.$user->username }}">
                        @include('partials.user-avatar', [
                            'user' => $user,
                            'alt' => '@'.$user->username,
                            'class' => 'liked-by-avatar',
                            'width' => 32,
                            'height' => 32,
                            'loading' => 'lazy',
                        ])
                    </a>
                @endforeach
                @if ($firstLiker === null)
                    <span class="liked-by-heart" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" focusable="false">
                            <path fill="currentColor" d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                    </span>
                @endif
            </div>
            <p class="image-detail-likers-text">
                @if ($firstLiker)
                    <a href="{{ route('users.show', $firstLiker) }}">{{ '@'.$firstLiker->username }}</a>
                    @if ($likers['total'] > 1)
                        and {{ number_format($likers['total'] - 1) }} {{ \Illuminate\Support\Str::plural('other', $likers['total'] - 1) }}
                    @endif
                @else
                    {{ number_format($likers['total']) }} {{ \Illuminate\Support\Str::plural('visitor', $likers['total']) }} liked this
                @endif
            </p>
        </div>
    </section>
@endif

@if ($canManageImage ?? false)
    <div class="image-owner-actions">
        @if ($isDraft ?? false)
            <form method="POST" action="{{ route('profile.images.publish', $image) }}" class="image-publish-form">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-primary btn-sm">Publish</button>
            </form>
        @endif
        <a href="{{ route('profile.images.edit', $image) }}" class="btn btn-secondary btn-sm">Edit image</a>
        <form
            method="POST"
            action="{{ route('profile.images.destroy', $image) }}"
            class="image-delete-form"
            data-confirm="Delete this image? You can undo this for a short time after."
        >
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
        </form>
    </div>
@endif
