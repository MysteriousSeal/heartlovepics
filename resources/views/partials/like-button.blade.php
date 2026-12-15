<button
    type="button"
    class="like-btn stat-btn {{ ($liked ?? false) ? 'liked' : '' }}"
    data-slug="{{ $image->slug }}"
    data-url="{{ route('images.like', $image->slug) }}"
    data-label-liked="Unlike this image"
    data-label-unliked="Like this image"
    aria-label="{{ ($liked ?? false) ? 'Unlike this image' : 'Like this image' }}"
>
    <svg class="like-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
    </svg>
    @if (! empty($label))
        <span class="stat-btn-label" aria-hidden="true">{{ $label }}</span>
    @endif
    <span class="like-count">{{ $image->likes_count ?? 0 }}</span>
</button>