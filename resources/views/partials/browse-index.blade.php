{{--
    Shared body of the Tags, Artists and Parodies pages.

    $key        'tags' | 'artists' | 'parodies' (route suffix and id prefix)
    $singular   'tag', 'artist', 'parody'
    $lead       intro sentence
    $postLabel  'tagged' | 'credited'
    $postTotal  number of distinct posts
    $sort       'name' | 'count'
    $entries    collection of objects: name, url, count and, when the page
                shows pictures, initials and image (null = show initials)
--}}
@php
    $title = \Illuminate\Support\Str::ucfirst($key);
    $total = $entries->count();
    $hasPictures = $entries->isNotEmpty() && property_exists($entries->first(), 'initials');
    $entryView = $hasPictures ? 'partials.browse-person' : 'partials.browse-chip';
    $sortTabs = [
        'name' => ['A–Z', route("gallery.{$key}")],
        'count' => [$hasPictures ? 'Most posts' : 'Most used', route("gallery.{$key}", ['sort' => 'count'])],
    ];
    // A "top" strip only helps when the full list is long, and repeats the ranking view.
    $top = $sort === 'name' && $total > 16
        ? $entries->sortByDesc('count')->take($hasPictures ? 6 : 8)
        : collect();
@endphp

<div class="browse-page">
    <section class="home-masthead" aria-labelledby="browse-title">
        <div class="home-masthead-top">
            <div class="home-masthead-text">
                <h1 class="home-masthead-title" id="browse-title">{{ $title }}</h1>
                <p class="home-masthead-lead">{{ $lead }}</p>
            </div>

            @if ($total > 0)
                <ul class="home-masthead-figures" aria-label="{{ $title }} in numbers">
                    <li>
                        <span class="home-masthead-figure">
                            <span class="home-masthead-figure-value">{{ number_format($total) }}</span>
                            <span class="home-masthead-figure-label">{{ \Illuminate\Support\Str::plural($singular, $total) }}</span>
                        </span>
                    </li>
                    <li>
                        <span class="home-masthead-figure">
                            <span class="home-masthead-figure-value">{{ number_format($postTotal) }}</span>
                            <span class="home-masthead-figure-label">{{ $postLabel }} {{ \Illuminate\Support\Str::plural('post', $postTotal) }}</span>
                        </span>
                    </li>
                </ul>
            @endif
        </div>

        @if ($top->isNotEmpty())
            <div class="home-masthead-artists">
                <h2 class="home-masthead-label">{{ $sortTabs['count'][0] }}</h2>
                <ul class="{{ $hasPictures ? 'home-artists-list' : 'browse-top' }}">
                    @foreach ($top as $entry)
                        <li>@include($entryView, ['entry' => $entry])</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>

    @if ($total === 0)
        @include('partials.empty-state-suggestions', [
            'message' => "No {$key} yet.",
            'suggestions' => [
                ['label' => 'Browse the gallery', 'url' => route('home')],
                ['label' => 'See random picks', 'url' => route('gallery.random')],
            ],
        ])
    @else
        @php
            $groups = $sort === 'name'
                ? $entries->groupBy(function ($entry) {
                    $first = mb_strtoupper(mb_substr($entry->name, 0, 1));

                    return preg_match('/^[A-Z]$/u', $first) ? $first : '#';
                })
                : collect();
            $letterId = fn (string $letter) => "{$key}-letter-".($letter === '#' ? 'other' : $letter);
        @endphp

        <div class="gallery-toolbar">
            <div class="gallery-toolbar-heading">
                <h2 class="gallery-toolbar-title">All {{ $key }}</h2>
                <p class="gallery-toolbar-meta">{{ $sort === 'count' ? $sortTabs['count'][0].' first' : 'In alphabetical order' }}</p>
            </div>
            <div class="gallery-toolbar-controls">
                <nav class="gallery-sort-tabs" aria-label="Sort {{ $key }}">
                    @foreach ($sortTabs as $sortKey => [$label, $url])
                        <a
                            href="{{ $url }}"
                            class="gallery-sort-tab {{ $sort === $sortKey ? 'is-active' : '' }}"
                            @if ($sort === $sortKey) aria-current="page" @endif
                        >{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
        </div>

        {{-- Pointless on a list short enough to take in at a glance. --}}
        @if ($total > 8)
            <div class="browse-tools">
                {{-- Filters in the browser, so browse-filter.js reveals it. --}}
                <input type="search" class="browse-filter" id="browse-filter" placeholder="Filter {{ $key }}…" aria-label="Filter {{ $key }}" autocomplete="off" hidden>

                @if ($groups->isNotEmpty())
                    <nav class="browse-letters" id="browse-letters" aria-label="Jump to letter">
                        @foreach ($groups->keys() as $letter)
                            <a href="#{{ $letterId($letter) }}">{{ $letter }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>
        @endif

        <div class="browse-panel" id="browse-panel">
            @if ($sort === 'name')
                @foreach ($groups as $letter => $groupEntries)
                    <section class="browse-group" id="{{ $letterId($letter) }}" aria-labelledby="{{ $letterId($letter) }}-title" data-browse-group>
                        <h3 class="browse-letter" id="{{ $letterId($letter) }}-title">{{ $letter }}</h3>
                        <ul class="{{ $hasPictures ? 'browse-people' : 'related-tags-list' }}">
                            @foreach ($groupEntries as $entry)
                                <li data-browse-name="{{ $entry->name }}">@include($entryView, ['entry' => $entry])</li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            @else
                @php $maxCount = max(1, $entries->max('count')); @endphp
                <ol class="browse-ranking" data-browse-group>
                    @foreach ($entries as $entry)
                        <li data-browse-name="{{ $entry->name }}">
                            <a href="{{ $entry->url }}" class="browse-rank {{ $hasPictures ? 'browse-rank--picture home-artist' : '' }}" style="--share: {{ round($entry->count / $maxCount * 100, 1) }}%">
                                <span class="browse-rank-position" aria-hidden="true">{{ $loop->iteration }}</span>
                                @if ($hasPictures)
                                    @include('partials.browse-avatar', ['entry' => $entry])
                                @endif
                                <span class="browse-rank-name">{{ $entry->name }}</span>
                                <span class="browse-rank-count">{{ number_format($entry->count) }} {{ \Illuminate\Support\Str::plural('post', $entry->count) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endif
            <p class="browse-empty" id="browse-filter-empty" role="status" hidden>No {{ $key }} match your filter.</p>
        </div>
    @endif
</div>

@push('scripts')
    <script src="{{ asset('js/browse-filter.js') }}?v={{ filemtime(public_path('js/browse-filter.js')) }}" defer></script>
@endpush
