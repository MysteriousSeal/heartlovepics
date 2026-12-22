@php
    $currentSort = match (true) {
        request()->routeIs('gallery.following') => 'following',
        request()->routeIs('gallery.tags', 'gallery.tag') => 'tags',
        request()->routeIs('gallery.artists', 'gallery.artist') => 'artists',
        request()->routeIs('gallery.parodies', 'gallery.parody') => 'parodies',
        request()->routeIs('gallery.latest') => 'latest',
        default => null,
    };
@endphp

<nav class="sort-tabs" aria-label="Sort gallery">
    <a
        href="{{ route('gallery.latest') }}"
        class="sort-tab {{ ($currentSort ?? '') === 'latest' ? 'active' : '' }}"
        @if (($currentSort ?? '') === 'latest') aria-current="page" @endif
    >
        Latest
    </a>
    @auth
        <a
            href="{{ route('gallery.following') }}"
            class="sort-tab {{ ($currentSort ?? '') === 'following' ? 'active' : '' }}"
        @if (($currentSort ?? '') === 'following') aria-current="page" @endif
        >
            Following
        </a>
    @endauth
    <a
        href="{{ route('gallery.artists') }}"
        class="sort-tab {{ ($currentSort ?? '') === 'artists' ? 'active' : '' }}"
        @if (($currentSort ?? '') === 'artists') aria-current="page" @endif
    >
        Artists
    </a>
    <a
        href="{{ route('gallery.parodies') }}"
        class="sort-tab {{ ($currentSort ?? '') === 'parodies' ? 'active' : '' }}"
        @if (($currentSort ?? '') === 'parodies') aria-current="page" @endif
    >
        Parodies
    </a>
    <a
        href="{{ route('gallery.tags') }}"
        class="sort-tab {{ ($currentSort ?? '') === 'tags' ? 'active' : '' }}"
        @if (($currentSort ?? '') === 'tags') aria-current="page" @endif
    >
        Tags
    </a>
</nav>