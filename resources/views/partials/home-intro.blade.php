{{-- Homepage masthead: what the site is, how big it is, who draws for it.
     The 18+ bar below it is only shown until the visitor opts in. --}}
@php
    $updatedAt = $homeStats['updated'] ? \Illuminate\Support\Carbon::parse($homeStats['updated']) : null;
    // "Updated 4 months ago" would read as abandoned: only shown when recent.
    if ($updatedAt && $updatedAt->lt(now()->subDays(30))) {
        $updatedAt = null;
    }
    $figures = [
        ['value' => $totalImages, 'label' => \Illuminate\Support\Str::plural('post', $totalImages), 'url' => null],
        ['value' => $homeStats['artists'], 'label' => \Illuminate\Support\Str::plural('artist', $homeStats['artists']), 'url' => route('gallery.artists')],
        ['value' => $homeStats['tags'], 'label' => \Illuminate\Support\Str::plural('tag', $homeStats['tags']), 'url' => route('gallery.tags')],
    ];
@endphp
<section class="home-masthead" aria-labelledby="home-intro-title">
    <div class="home-masthead-top">
        <div class="home-masthead-text">
            @if ($updatedAt)
                <p class="home-masthead-eyebrow">
                    <span class="home-masthead-dot" aria-hidden="true"></span>
                    Updated <time datetime="{{ $updatedAt->toIso8601String() }}">{{ $updatedAt->diffForHumans() }}</time>
                </p>
            @endif
            {{-- The page's H1 on the homepage; on Most viewed/liked the feed title is the H1. --}}
            @if ($isHome ?? false)
                <h1 class="home-masthead-title" id="home-intro-title">Adult comics &amp; illustrated stories</h1>
            @else
                <p class="home-masthead-title" id="home-intro-title">Adult comics &amp; illustrated stories</p>
            @endif
            <p class="home-masthead-lead">Transformation comics, parodies and one-off pieces, each credited to the artist who drew it.</p>
        </div>

        <ul class="home-masthead-figures" aria-label="Gallery in numbers">
            @foreach ($figures as $figure)
                <li>
                    @if ($figure['url'])
                        <a href="{{ $figure['url'] }}" class="home-masthead-figure">
                            <span class="home-masthead-figure-value">{{ number_format($figure['value']) }}</span>
                            <span class="home-masthead-figure-label">{{ $figure['label'] }}</span>
                        </a>
                    @else
                        <span class="home-masthead-figure">
                            <span class="home-masthead-figure-value">{{ number_format($figure['value']) }}</span>
                            <span class="home-masthead-figure-label">{{ $figure['label'] }}</span>
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>

    @if ($featuredArtists->isNotEmpty())
        <div class="home-masthead-artists">
            <h2 class="home-masthead-label">Top artists</h2>
            <ul class="home-artists-list">
                @foreach ($featuredArtists as $featuredArtist)
                    @php($hue = crc32($featuredArtist->name) % 360)
                    <li>
                        <a href="{{ route('gallery.artist', $featuredArtist->name) }}" class="home-artist">
                            <span class="home-artist-avatar" aria-hidden="true">
                                @if ($featuredArtist->hasAvatar())
                                    <img src="{{ $featuredArtist->avatar_url }}" alt="" width="36" height="36" loading="lazy">
                                @else
                                    <span class="home-artist-initial" style="--hue: {{ $hue }}">{{ mb_strtoupper(mb_substr($featuredArtist->name, 0, 1)) }}</span>
                                @endif
                            </span>
                            <span class="home-artist-text">
                                <span class="home-artist-name">{{ $featuredArtist->name }}</span>
                                <span class="home-artist-count">{{ $featuredArtist->images_count }} {{ \Illuminate\Support\Str::plural('post', $featuredArtist->images_count) }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('gallery.artists') }}" class="home-artists-more">
                All artists
                <svg viewBox="0 0 16 16" width="12" height="12" aria-hidden="true" focusable="false">
                    <path d="M3 8h9.5M8.5 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"/>
                </svg>
            </a>
        </div>
    @endif
</section>

<aside class="home-intro-gate" data-nsfw-cta @if ($showNsfw) hidden @endif aria-labelledby="home-intro-gate-title">
    <span class="home-intro-gate-badge" aria-hidden="true">18+</span>
    <p class="home-intro-gate-text">
        <strong id="home-intro-gate-title">Most posts here are for adults.</strong>
        They stay blurred until you confirm you're 18 or older.
    </p>
    <button type="button" class="btn home-intro-gate-button" data-nsfw-enable>Show adult content</button>
</aside>
