{{--
    Plain crawlable page links for a gallery. Infinite scroll (gallery.js)
    hides this for visitors with JS; crawlers and no-JS visitors use it to
    reach every page, so older posts get internal links beyond page 1.
--}}
@if ($images->hasPages())
    @php
        $current = $images->currentPage();
        $last = $images->lastPage();
        $window = collect(range(max(1, $current - 2), min($last, $current + 2)))
            ->merge([1, $last])
            ->unique()
            ->sort()
            ->values();
        // Page 1 links point at the bare URL (the canonical), never ?page=1.
        $pageUrl = fn (int $page) => $page === 1
            ? rtrim(preg_replace('/([?&])page=1(&|$)/', '$1', $images->url(1)), '?&')
            : $images->url($page);
    @endphp
    <nav class="gallery-pagination" id="gallery-pagination" aria-label="Gallery pages">
        @if ($images->onFirstPage())
            <span class="gallery-pagination-link is-disabled" aria-disabled="true">Previous</span>
        @else
            <a class="gallery-pagination-link" href="{{ $pageUrl($current - 1) }}" rel="prev">Previous</a>
        @endif

        @foreach ($window as $i => $page)
            @if ($i > 0 && $page - $window[$i - 1] > 1)
                <span class="gallery-pagination-gap" aria-hidden="true">…</span>
            @endif
            @if ($page === $current)
                <span class="gallery-pagination-link is-current" aria-current="page">{{ $page }}</span>
            @else
                <a class="gallery-pagination-link" href="{{ $pageUrl($page) }}">{{ $page }}</a>
            @endif
        @endforeach

        @if ($images->hasMorePages())
            <a class="gallery-pagination-link" href="{{ $pageUrl($current + 1) }}" rel="next">Next</a>
        @else
            <span class="gallery-pagination-link is-disabled" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
