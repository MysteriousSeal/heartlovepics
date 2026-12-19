{{-- Search page masthead. $searchMatches: label => entries (name, url, count) whose name contains the query. --}}
@php
    $total = $images->total();
    $hasQuery = filled($searchQuery);
@endphp
<section class="home-masthead search-masthead" aria-labelledby="search-title">
    <div class="home-masthead-top">
        <div class="home-masthead-text">
            @if ($hasQuery)
                <p class="home-masthead-eyebrow">Search results</p>
                <h1 class="home-masthead-title" id="search-title">“{{ $searchQuery }}”</h1>
                <p class="home-masthead-lead">
                    {{ $total > 0 ? 'Found in post titles and descriptions.' : 'Nothing found in post titles or descriptions.' }}
                    @if ($total === 0 && $searchMatches->isNotEmpty())
                        The matches below might be what you’re after.
                    @endif
                </p>
            @else
                <h1 class="home-masthead-title" id="search-title">Search the gallery</h1>
                <p class="home-masthead-lead">Find posts by title or description, plus matching tags, artists and parodies.</p>
            @endif
        </div>

        @if ($hasQuery && $total > 0)
            <ul class="home-masthead-figures" aria-label="Search results in numbers">
                <li>
                    <span class="home-masthead-figure">
                        <span class="home-masthead-figure-value">{{ number_format($total) }}</span>
                        <span class="home-masthead-figure-label">{{ \Illuminate\Support\Str::plural('post', $total) }}</span>
                    </span>
                </li>
            </ul>
        @else
            {{-- On phones the site search is tucked in the menu. --}}
            @include('partials.gallery-search', ['searchId' => 'search-page-input', 'searchClass' => 'gallery-search search-masthead-form'])
        @endif
    </div>

    @foreach ($searchMatches as $label => $entries)
        <div class="home-masthead-artists">
            <h2 class="home-masthead-label">{{ $label }}</h2>
            <ul class="browse-top">
                @foreach ($entries as $entry)
                    <li>@include('partials.browse-chip', ['entry' => $entry])</li>
                @endforeach
            </ul>
        </div>
    @endforeach

    @if ($hasQuery && $total === 0)
        <div class="home-masthead-artists">
            <h2 class="home-masthead-label">Or browse</h2>
            <ul class="browse-top">
                <li><a href="{{ route('gallery.latest') }}" class="related-tag">Latest posts</a></li>
                <li><a href="{{ route('gallery.tags') }}" class="related-tag">All tags</a></li>
                <li><a href="{{ route('gallery.random') }}" class="related-tag">Random picks</a></li>
            </ul>
        </div>
    @endif
</section>
