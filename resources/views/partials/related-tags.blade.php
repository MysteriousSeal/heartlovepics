{{-- Internal links from tag/artist/parody landing pages to the tags that most often appear alongside. --}}
@if (($relatedTags ?? collect())->isNotEmpty())
    <nav class="related-tags" aria-labelledby="related-tags-heading">
        <div class="related-tags-header">
            <h2 class="related-tags-title" id="related-tags-heading">{{ $title }}</h2>
            <a href="{{ route('gallery.tags') }}" class="related-tags-all">
                All tags
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </div>
        <ul class="related-tags-list">
            @foreach ($relatedTags as $relatedTag)
                @php $count = (int) ($relatedTag->related_count ?? 0); @endphp
                <li>
                    <a href="{{ route('gallery.tag', $relatedTag) }}" class="related-tag">
                        <span class="related-tag-name">{{ $relatedTag->name }}</span>
                        @if ($count > 0)
                            <span class="related-tag-count" aria-label="{{ $count }} {{ \Illuminate\Support\Str::plural('post', $count) }}">{{ number_format($count) }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
