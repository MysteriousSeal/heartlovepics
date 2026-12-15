@if ($image->tags->isNotEmpty())
    <section class="image-detail-section image-detail-tags" aria-labelledby="tags-title">
        <h2 class="image-detail-section-title image-detail-tags-title" id="tags-title">Tags</h2>
        <ul class="image-detail-tags-list">
            @foreach ($image->tags as $tag)
                <li>
                    <a href="{{ route('gallery.tag', $tag) }}" class="image-tag-badge"><span class="image-tag-hash" aria-hidden="true">#</span>{{ $tag->name }}</a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
