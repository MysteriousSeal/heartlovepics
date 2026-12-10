{{-- Internal links from tag/artist/parody landing pages to the tags that most often appear alongside. --}}
@if (($relatedTags ?? collect())->isNotEmpty())
    <nav class="related-tags" aria-label="{{ $title }}">
        <h2 class="related-tags-title">{{ $title }}</h2>
        <ul class="image-detail-tags-list">
            @foreach ($relatedTags as $relatedTag)
                <li>
                    <a href="{{ route('gallery.tag', $relatedTag) }}" class="image-tag-badge">{{ $relatedTag->name }}</a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
