@php
    $extraImages = $image->additionalImages ?? collect();
    $altText = $image->seo_alt;
    $allImages = collect([$image])->concat($extraImages);
    // Long comic strips scroll at full width in side-by-side mode instead of
    // shrinking to fit the viewport (see image-detail-gallery.js).
    $isTall = $image->width && $image->height && $image->height / $image->width > 1.6;
@endphp

<div
    class="image-detail-media image-detail-media-primary {{ $blurNsfw ? 'is-nsfw' : '' }} {{ $isTall ? 'is-tall' : '' }}"
    @if ($image->is_nsfw) data-is-nsfw="1" @endif
    role="button"
    tabindex="0"
    {{-- A button's content is presentational, so the alt text must be in its name. --}}
    aria-label="View full size: {{ $altText }}"
    id="image-detail-primary"
    data-lightbox-src="{{ $image->url }}"
    data-lightbox-alt="{{ $altText }}"
>
    <img
        id="image-detail-primary-img"
        src="{{ $image->url }}"
        alt="{{ $altText }}"
        fetchpriority="high"
        loading="eager"
        decoding="sync"
        @if ($image->width && $image->height)
            width="{{ $image->width }}"
            height="{{ $image->height }}"
        @endif
    >
    @if ($blurNsfw)
        <span class="nsfw-age-label" aria-label="Adults only">-18</span>
    @endif
</div>

@if ($extraImages->isNotEmpty())
    <div class="image-detail-gallery-more" id="image-detail-gallery-more">
        @foreach ($allImages as $item)
            <div
                class="image-detail-media image-detail-gallery-thumb {{ $loop->first ? 'is-active' : '' }} {{ $blurNsfw ? 'is-nsfw' : '' }}"
                @if ($image->is_nsfw) data-is-nsfw="1" @endif
                role="button"
                tabindex="0"
                aria-label="Show image {{ $loop->iteration }} of {{ $allImages->count() }}"
                aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                data-full-src="{{ $item->url }}"
                data-full-alt="{{ $loop->first ? $altText : $altText.' (image '.$loop->iteration.' of '.$allImages->count().')' }}"
                data-full-width="{{ $item->width }}"
                data-full-height="{{ $item->height }}"
            >
                <img
                    src="{{ $item->thumbnail_url }}"
                    alt="{{ $loop->first ? $altText : $altText.' (image '.$loop->iteration.' of '.$allImages->count().')' }}"
                    loading="lazy"
                    @if ($item->width && $item->height)
                        width="{{ $item->width }}"
                        height="{{ $item->height }}"
                    @endif
                >
                @if ($blurNsfw)
                    <span class="nsfw-age-label" aria-label="Adults only">-18</span>
                @endif
            </div>
        @endforeach
    </div>
@endif
