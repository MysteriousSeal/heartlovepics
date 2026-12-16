{{-- Under the title: when/who posted it, then a card for the creator. --}}
<p class="image-detail-meta-line">
    @if ($image->hasArtistCredit())
        Posted by
        @if ($image->user)
            <a href="{{ route('users.show', $image->user) }}" class="image-detail-meta-user">
                <span aria-hidden="true">
                    @include('partials.user-avatar', [
                        'user' => $image->user,
                        'alt' => '',
                        'class' => 'image-detail-meta-avatar',
                        'width' => 22,
                        'height' => 22,
                    ])
                </span>
                {{ '@'.$image->user->username }}
            </a>
        @else
            Anonymous
        @endif
        <span aria-hidden="true">·</span>
    @else
        Posted
    @endif
    <time datetime="{{ $image->created_at->toIso8601String() }}">{{ $image->created_at->format('F j, Y') }}</time>
</p>

@php
    $creatorUrl = $image->hasArtistCredit()
        ? route('gallery.artist', $image->artist_name)
        : ($image->user ? route('users.show', $image->user) : null);
    $creatorName = $image->hasArtistCredit()
        ? $image->artist_name
        : ($image->user ? '@'.$image->user->username : 'Anonymous');
    $creatorRole = $image->hasArtistCredit() ? 'Original artist' : 'Uploader';
    $creatorPosts = $image->hasArtistCredit()
        ? \App\Support\ArtistFigures::for($image->artist_name)['posts']
        : ($image->user ? \App\Support\ProfileFigures::for($image->user)['posts'] : null);
@endphp

@if ($creatorUrl)
    <a href="{{ $creatorUrl }}" class="image-detail-creator">
@else
    <div class="image-detail-creator">
@endif
    <span class="image-detail-creator-avatar" aria-hidden="true">
        @if ($image->hasArtistCredit())
            @if ($image->artist?->hasAvatar())
                <img src="{{ $image->artist->avatar_url }}" alt="" width="44" height="44">
            @else
                <span class="image-detail-creator-initial">{{ mb_strtoupper(mb_substr($image->artist_name, 0, 1)) }}</span>
            @endif
        @elseif ($image->user)
            @include('partials.user-avatar', [
                'user' => $image->user,
                'alt' => '',
                'class' => 'image-detail-creator-user',
                'width' => 44,
                'height' => 44,
            ])
        @else
            <span class="image-detail-creator-initial">?</span>
        @endif
    </span>
    <span class="image-detail-creator-text">
        <span class="image-detail-creator-name">{{ $creatorName }}</span>
        <span class="image-detail-creator-role">
            {{ $creatorRole }}@if ($creatorPosts)<span class="image-detail-creator-count"><span class="image-detail-creator-sep" aria-hidden="true"> · </span><span class="sr-only">, </span>{{ number_format($creatorPosts) }} {{ \Illuminate\Support\Str::plural('post', $creatorPosts) }}</span>@endif
        </span>
    </span>
    @if ($creatorUrl)
        <span class="image-detail-creator-cta" aria-hidden="true">
            View profile
            <svg viewBox="0 0 16 16" width="14" height="14" focusable="false">
                <path d="M3 8h9.5M8.5 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"/>
            </svg>
        </span>
    @endif
@if ($creatorUrl)
    </a>
@else
    </div>
@endif
