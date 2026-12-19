<a href="{{ $entry->url }}" class="home-artist">
    @include('partials.browse-avatar', ['entry' => $entry])
    <span class="home-artist-text">
        <span class="home-artist-name">{{ $entry->name }}</span>
        <span class="home-artist-count">{{ number_format($entry->count) }} {{ \Illuminate\Support\Str::plural('post', $entry->count) }}</span>
    </span>
</a>
