<a href="{{ $entry->url }}" class="related-tag">
    <span class="related-tag-name">{{ $entry->name }}</span>
    <span class="related-tag-count" aria-label="{{ $entry->count }} {{ \Illuminate\Support\Str::plural('post', $entry->count) }}">{{ number_format($entry->count) }}</span>
</a>
