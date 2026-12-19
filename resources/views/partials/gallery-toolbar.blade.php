{{-- Above every gallery grid: heading + sort tabs (for the sortable feeds)
     and the 18+ switch. Tag/artist/parody/search pages have their own header. --}}
@php
    $sortable = in_array($sort ?? '', ['featured', 'latest', 'views', 'likes'], true);
    $hasOwnHeader = in_array($sort ?? '', ['search', 'tag', 'artist', 'parody'], true);
    $sortNotes = ['featured' => 'A new mix every day', 'latest' => 'Newest first', 'views' => 'Most viewed first', 'likes' => 'Most liked first'];
    $total = method_exists($images, 'total') ? $images->total() : $images->count();
    $sortTabs = [
        'featured' => ['Featured', route('home')],
        'latest' => ['Latest', route('gallery.latest')],
        'views' => ['Most viewed', route('gallery.views')],
        'likes' => ['Most liked', route('gallery.likes')],
    ];
@endphp
<div class="gallery-toolbar {{ $hasOwnHeader ? ($sort === 'search' ? 'gallery-toolbar--search' : 'gallery-toolbar--compact') : '' }} {{ $sortable ? 'gallery-toolbar--sortable' : '' }}">
    @unless ($hasOwnHeader)
        <div class="gallery-toolbar-heading">
            @if ($isHome ?? false)
                <h2 class="gallery-toolbar-title">{{ $pageMeta['heading'] }}</h2>
            @else
                <h1 class="gallery-toolbar-title">{{ $pageMeta['heading'] }}</h1>
            @endif
            @if ($total > 0)
                <p class="gallery-toolbar-meta">
                    {{ number_format($total) }} {{ \Illuminate\Support\Str::plural('post', $total) }}@isset($sortNotes[$sort ?? ''])<span aria-hidden="true"> · </span>{{ $sortNotes[$sort] }}@endisset
                </p>
            @endif
        </div>
    @endunless
    @if (($sort ?? '') === 'search')
        <div class="gallery-toolbar-heading">
            <h2 class="gallery-toolbar-title">{{ filled($searchQuery) ? 'Matching posts' : 'Latest posts' }}</h2>
            <p class="gallery-toolbar-meta">Newest first</p>
        </div>
    @endif

    <div class="gallery-toolbar-controls">
        @if ($sortable)
            <nav class="gallery-sort-tabs" aria-label="Sort posts">
                @foreach ($sortTabs as $key => [$label, $url])
                    <a
                        href="{{ $url }}"
                        class="gallery-sort-tab {{ $sort === $key ? 'is-active' : '' }}"
                        @if ($sort === $key) aria-current="page" @endif
                    >{{ $label }}</a>
                @endforeach
            </nav>
        @endif

        <label class="nsfw-visibility-toggle gallery-nsfw-switch" for="show-nsfw-toggle">
            <input
                type="checkbox"
                id="show-nsfw-toggle"
                data-age-confirmed="{{ ($ageConfirmed ?? false) ? '1' : '0' }}"
                @checked($showNsfw ?? false)
            >
            <span class="nsfw-visibility-switch" aria-hidden="true"></span>
            <span class="nsfw-visibility-label">Show 18+</span>
        </label>
    </div>
</div>
