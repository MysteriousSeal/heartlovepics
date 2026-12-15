@if ($relatedImages->isNotEmpty())
    <section class="related-images" aria-labelledby="{{ $id }}-title">
        <div class="related-images-header">
            <div class="related-images-heading">
                @if (! empty($avatarUser))
                    <span class="related-images-avatar" aria-hidden="true">
                        @include('partials.user-avatar', [
                            'user' => $avatarUser,
                            'alt' => '',
                            'class' => 'related-images-avatar-img',
                            'width' => 40,
                            'height' => 40,
                            'loading' => 'lazy',
                        ])
                    </span>
                @elseif (! empty($avatarUrl))
                    <span class="related-images-avatar" aria-hidden="true">
                        <img src="{{ $avatarUrl }}" alt="" width="40" height="40" class="related-images-avatar-img" loading="lazy">
                    </span>
                @endif
                <div>
                    @if (! empty($eyebrow))
                        <p class="related-images-eyebrow">{{ $eyebrow }}</p>
                    @endif
                    <h2 class="related-images-title" id="{{ $id }}-title">{{ $title ?? 'More images' }}</h2>
                </div>
            </div>
            @if (! empty($moreUrl))
                <a href="{{ $moreUrl }}" class="related-images-more">
                    View all<span class="sr-only"> — {{ $title }}</span>
                    <svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false">
                        <path d="M3 8h9.5M8.5 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"/>
                    </svg>
                </a>
            @endif
        </div>

        <div class="related-images-grid">
            @foreach ($relatedImages as $relatedImage)
                @php
                    // Same rule as the gallery: NSFW thumbnails stay blurred
                    // until the visitor has confirmed their age and opted in.
                    $blurRelated = $relatedImage->is_nsfw && ! ($showNsfw ?? false);
                @endphp
                <a href="{{ route('images.show', $relatedImage->slug) }}" class="related-image-card">
                    <div
                        class="related-image-media {{ $blurRelated ? 'is-nsfw' : '' }}"
                        @if ($relatedImage->is_nsfw) data-is-nsfw="1" @endif
                    >
                        <img
                            src="{{ $relatedImage->thumbnail_url }}"
                            alt="{{ $relatedImage->seo_alt }}"
                            loading="lazy"
                            @if ($relatedImage->width && $relatedImage->height)
                                width="{{ $relatedImage->width }}"
                                height="{{ $relatedImage->height }}"
                            @endif
                        >
                        @if ($relatedImage->is_nsfw)
                            <span class="stat-btn nsfw-stat-badge">NSFW</span>
                        @endif
                        @if ($blurRelated)
                            <span class="nsfw-age-label" aria-hidden="true">-18</span>
                        @endif
                        <div class="related-image-body">
                            <h3 class="related-image-title line-clamp-2">{{ $relatedImage->title }}</h3>
                            @if ($relatedImage->hasArtistCredit())
                                <p class="related-image-artist">
                                    @if ($relatedImage->artist?->hasAvatar())
                                        <img src="{{ $relatedImage->artist->avatar_url }}" alt="" width="22" height="22" class="related-image-artist-avatar" loading="lazy">
                                    @endif
                                    <span>{{ $relatedImage->artist_name }}</span>
                                </p>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif
