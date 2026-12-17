@php
    $figures = \App\Support\ArtistFigures::for($artistName);
    $bannerThumbnails = \App\Support\ArtistFigures::bannerThumbnails($artistName, \App\Support\NsfwPreference::isEnabled(request()));
    $firstPostAt = $figures['first_post_at'] ? \Illuminate\Support\Carbon::parse($figures['first_post_at']) : null;
    $isAdmin = (bool) auth()->user()?->is_admin;
    $links = array_filter([
        'DeviantArt' => $artist?->deviantart_url,
        'FurAffinity' => $artist?->furaffinity_url,
        'Pixiv' => $artist?->pixiv_url,
        'X' => $artist?->x_url,
        'Patreon' => $artist?->patreon_url,
    ]);
@endphp

<header
    class="profile-masthead artist-masthead {{ empty($bannerThumbnails) ? 'profile-masthead--no-banner' : '' }}"
    style="--profile-hue: {{ crc32($artistName) % 360 }}"
>
    <div class="profile-masthead-banner">
        @if (! empty($bannerThumbnails))
            {{-- Their most-viewed work, as a contact strip. Decorative: the gallery below has the links. --}}
            <div class="artist-masthead-strip" style="--strip-count: {{ count($bannerThumbnails) }}" aria-hidden="true">
                @foreach ($bannerThumbnails as $thumbnail)
                    <img src="{{ $thumbnail }}" alt="" loading="eager" decoding="async">
                @endforeach
            </div>
        @endif
    </div>

    <div class="profile-masthead-body">
        <div class="profile-masthead-identity">
            <div class="profile-masthead-avatar-wrap">
                @if ($artist?->hasAvatar())
                    <img src="{{ $artist->avatar_url }}" alt="{{ $artistName }}" width="112" height="112" class="profile-masthead-avatar">
                @else
                    <span
                        class="profile-masthead-avatar user-avatar-initials"
                        style="--avatar-color: {{ $artist?->avatar_color ?? 'hsl('.(abs(crc32($artistName)) % 360).', 35%, 55%)' }}"
                        role="img"
                        aria-label="{{ $artistName }}"
                    >{{ $artist?->avatar_initials ?? mb_strtoupper(mb_substr($artistName, 0, 2)) }}</span>
                @endif
            </div>

            <div class="profile-masthead-text">
                <p class="profile-masthead-eyebrow">
                    <span>Artist</span>
                    @if ($firstPostAt)
                        <span aria-hidden="true">·</span>
                        <span>First post <time datetime="{{ $firstPostAt->toDateString() }}">{{ $firstPostAt->format('F Y') }}</time></span>
                    @endif
                </p>
                <h1 class="profile-masthead-name">{{ $artistName }}</h1>
            </div>

            @if ($links || $isAdmin)
                <div class="profile-masthead-actions artist-masthead-actions">
                    @foreach ($links as $label => $url)
                        <a href="{{ $url }}" class="btn btn-secondary artist-masthead-link" target="_blank" rel="noopener noreferrer nofollow">
                            {{ $label }}
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
                            <span class="sr-only">(opens in a new tab)</span>
                        </a>
                    @endforeach
                    @if ($isAdmin)
                        <a href="{{ $artist ? route('admin.artists.edit', $artist) : route('admin.artists.index') }}" class="btn btn-secondary">Edit artist</a>
                    @endif
                </div>
            @endif
        </div>

        <div class="profile-masthead-details">
            @if ($artist?->hasDescription())
                <div class="profile-masthead-bio" data-profile-bio>
                    <div class="profile-masthead-bio-text" id="artist-bio">{!! $artist->description_html !!}</div>
                    <button type="button" class="profile-masthead-bio-toggle" aria-expanded="false" aria-controls="artist-bio" hidden>Read more</button>
                </div>
            @elseif ($isAdmin)
                <p class="profile-masthead-bio artist-masthead-empty">No description yet.</p>
            @else
                <div></div>
            @endif

            <ul class="profile-masthead-figures" aria-label="{{ $artistName }} in numbers">
                @foreach (['posts' => 'Post', 'views' => 'View', 'likes' => 'Like'] as $key => $label)
                    <li class="profile-masthead-figure">
                        <span class="profile-masthead-figure-value" title="{{ number_format($figures[$key]) }}">{{ \App\Support\ProfileFigures::compact($figures[$key]) }}</span>
                        <span class="profile-masthead-figure-label">{{ \Illuminate\Support\Str::plural($label, $figures[$key]) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</header>

@once
    @push('scripts')
        <script src="{{ asset('js/profile-bio.js') }}?v={{ filemtime(public_path('js/profile-bio.js')) }}" defer></script>
    @endpush
@endonce
