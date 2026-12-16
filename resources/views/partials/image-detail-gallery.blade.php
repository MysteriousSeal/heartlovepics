@php
    $extraImages = $image->additionalImages ?? collect();
    $altText = $image->seo_alt;
    $allImages = collect([$image])->concat($extraImages);
    // Long comic strips scroll at full width in side-by-side mode instead of
    // shrinking to fit the viewport (see image-detail-gallery.js).
    $isTall = $image->width && $image->height && $image->height / $image->width > 1.6;
@endphp

@if ($image->isVideo())
    {{-- Video post: autoplays muted (browsers only allow that), with controls.
         Adult videos stay blurred and paused until the visitor confirms 18+. --}}
    <div
        class="image-detail-media image-detail-media-primary image-detail-video {{ $blurNsfw ? 'is-nsfw' : '' }}"
        @if ($image->is_nsfw) data-is-nsfw="1" @endif
        id="image-detail-primary"
    >
        @if ($image->isPlayableVideo())
            <video
                id="image-detail-video"
                src="{{ $image->video_url }}"
                poster="{{ $image->url }}"
                controls
                muted
                playsinline
                loop
                preload="metadata"
                @unless ($blurNsfw) autoplay @endunless
                @if ($image->width && $image->height)
                    width="{{ $image->width }}"
                    height="{{ $image->height }}"
                @endif
                aria-label="{{ $altText }}"
            ></video>
        @else
            <img
                id="image-detail-primary-img"
                src="{{ $image->url }}"
                alt="{{ $altText }}"
                fetchpriority="high"
                @if ($image->width && $image->height)
                    width="{{ $image->width }}"
                    height="{{ $image->height }}"
                @endif
            >
            <p class="image-detail-video-status" role="status">
                @if ($image->video_status === \App\Models\Image::VIDEO_FAILED)
                    This video couldn't be processed.
                @else
                    <span class="gallery-loader-spinner" aria-hidden="true"></span>
                    Preparing the video — it will play here in a minute or two.
                @endif
            </p>
        @endif
        @if ($blurNsfw)
            <span class="nsfw-age-label" aria-label="Adults only">-18</span>
        @endif
    </div>
@else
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
@endif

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
