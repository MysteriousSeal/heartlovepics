@php
    $blurNsfw = $image->is_nsfw && !($showNsfw ?? false);
    $imageId = (int) $image->id;
    $isLcp = isset($lcpImageId) && (int) $lcpImageId === $imageId;
    $isFirstPage = $isFirstPage ?? false;
    $heading = in_array($cardHeading ?? 'h2', ['h2', 'h3'], true) ? $cardHeading : 'h2';
    // Long comic strips are cropped to 2:3 so one post can't fill the screen.
    $ratio = $image->width && $image->height ? $image->height / $image->width : 1;
    $isCapped = $ratio > 1.5;
    // Wide strips are cropped at the sides to a card between 4:3 and 4:5, so
    // the caption fits. The height comes from the post's id: the same on
    // every load, but not every wide post the same shape.
    $isWide = $ratio < 0.75;
    // At least 3:2: gallery.js may stretch it over two columns.
    $canSpan = $ratio <= 2 / 3 + 0.001;
    // Wide cards show the image larger than its 600px thumbnail (spanned, or
    // cropped and zoomed), so sharp screens may load the full image instead.
    $fullSrc = $isWide && ! $image->isVideo() && $image->width > 600
        && $image->thumbnail_path && $image->thumbnail_path !== $image->file_path
        && $image->fileExtension() !== 'GIF'
        ? $image->url : null;
    $cardRatio = $isWide ? 0.75 + (crc32('wide-card-'.$imageId) % 51) / 100 : min($ratio, 1.5);
    $pageCount = 1 + (int) ($image->additional_images_count ?? 0);
    $isNew = $image->created_at && $image->created_at->gt(now()->subDays(7));
    $showArtist = ($showGalleryArtists ?? false) && $image->hasArtistCredit();
    $showAuthor = ! $showArtist && ($showGalleryAuthors ?? true) && $image->user;
@endphp
<div class="masonry-item" data-ratio="{{ round($cardRatio, 4) }}" @if ($canSpan) data-wide-ratio="{{ round($ratio, 4) }}" @endif>
    <article class="masonry-card">
        <a
            href="{{ route('images.show', $image->slug) }}"
            class="masonry-card-link {{ $image->is_nsfw ? 'nsfw-gallery-link' : '' }}"
        >
            <div
                class="masonry-card-media {{ $blurNsfw ? 'is-nsfw' : '' }} {{ $isCapped ? 'is-capped' : '' }} {{ $isWide ? 'is-wide' : '' }}"
                @if ($isWide) style="--card-ratio: {{ $cardRatio }}" @endif
                @if ($image->is_nsfw) data-is-nsfw="1" @endif
            >
                <img
                    src="{{ $image->thumbnail_url }}"
                    @if ($fullSrc)
                        @php $zoom = round(max(1, $cardRatio / $ratio), 2); @endphp
                        srcset="{{ $image->thumbnail_url }} 600w, {{ $fullSrc }} {{ $image->width }}w"
                        sizes="(min-width: 1025px) calc(25vw * {{ $zoom }}), (min-width: 641px) calc(33vw * {{ $zoom }}), calc(50vw * {{ $zoom }})"
                        data-natural-ratio="{{ round($ratio, 4) }}"
                    @endif
                    alt="{{ $image->seo_alt }}"
                    @if ($isLcp)
                        fetchpriority="high"
                        loading="eager"
                    @elseif ($isFirstPage)
                        loading="eager"
                    @else
                        loading="lazy"
                    @endif
                    @if ($image->width && $image->height)
                        width="{{ $image->width }}"
                        height="{{ $image->height }}"
                    @endif
                >
                @if ($image->video_preview_url)
                    {{-- Silent loop of the video's start. No src until video-previews.js
                         picks this card to play (a few at a time, never while blurred). --}}
                    <video
                        class="masonry-card-preview"
                        data-preview-src="{{ $image->video_preview_url }}"
                        muted
                        loop
                        playsinline
                        disablepictureinpicture
                        disableremoteplayback
                        preload="none"
                        aria-hidden="true"
                        tabindex="-1"
                    ></video>
                @endif
                @if ($image->isVideo())
                    <span class="masonry-card-play" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M7 5.5v13l11-6.5z"/></svg>
                    </span>
                @endif
                @if ($image->is_nsfw)
                    <span class="stat-btn nsfw-stat-badge" aria-label="NSFW content">NSFW</span>
                @endif
                @if ($image->is_private)
                    <span class="stat-btn private-stat-badge" aria-label="Private — only visible to you">Private</span>
                @endif
                @if ($blurNsfw)
                    <span class="nsfw-age-label" aria-label="Adults only">-18</span>
                @endif

                <div class="masonry-card-caption">
                    @if ($image->title)
                        <{{ $heading }} class="masonry-card-title line-clamp-2">{{ $image->title }}</{{ $heading }}>
                    @endif
                    <p class="masonry-card-meta">
                        @if ($showArtist)
                            <span class="masonry-card-person">
                                @if ($image->artist?->hasAvatar())
                                    <img src="{{ $image->artist->avatar_url }}" alt="" width="20" height="20" class="masonry-card-avatar" loading="lazy">
                                @endif
                                <span class="masonry-card-person-name">{{ $image->artist_name }}</span>
                            </span>
                        @elseif ($showAuthor)
                            <span class="masonry-card-person">
                                <span aria-hidden="true">
                                    @include('partials.user-avatar', [
                                        'user' => $image->user,
                                        'alt' => '',
                                        'class' => 'masonry-card-avatar',
                                        'width' => 20,
                                        'height' => 20,
                                        'loading' => 'lazy',
                                    ])
                                </span>
                                <span class="masonry-card-person-name">{{ '@'.$image->user->username }}</span>
                            </span>
                        @endif
                        @if ($image->isVideo())
                            <span class="masonry-card-pages masonry-card-video">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15l13-7.5z"/></svg>
                                Video{{ $image->video_duration_label ? ' · '.$image->video_duration_label : '' }}
                            </span>
                        @elseif ($pageCount > 1)
                            <span class="masonry-card-pages">{{ $pageCount }} pages</span>
                        @endif
                        @if ($isNew)
                            <span class="masonry-card-new">New</span>
                        @endif
                    </p>
                    @php
                        $views = (int) ($image->views ?? 0);
                        $likes = (int) ($image->likes_count ?? 0);
                        $comments = (int) ($image->comments_count ?? 0);
                    @endphp
                    <p class="masonry-card-stats">
                        <span>
                            <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 5C7 5 2.73 8.11 1 12.5 2.73 16.89 7 20 12 20s9.27-3.11 11-7.5C21.27 8.11 17 5 12 5zm0 12.5c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                            {{ number_format($views) }}<span class="sr-only"> {{ \Illuminate\Support\Str::plural('view', $views) }}</span>
                        </span>
                        <span>
                            <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="none" stroke="currentColor" stroke-width="2"/></svg>
                            {{ number_format($likes) }}<span class="sr-only"> {{ \Illuminate\Support\Str::plural('like', $likes) }}</span>
                        </span>
                        <span>
                            <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path d="M4 5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 4V5Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                            {{ number_format($comments) }}<span class="sr-only"> {{ \Illuminate\Support\Str::plural('comment', $comments) }}</span>
                        </span>
                    </p>
                </div>
            </div>
        </a>

        {{-- Outside the link: buttons can't live inside an <a>. Shown on hover/focus. --}}
        <div class="masonry-card-actions">
            @include('partials.like-button', ['image' => $image, 'liked' => $likedMap[$image->id] ?? false])
            @auth
                @include('partials.bookmark-button', ['image' => $image, 'bookmarked' => $bookmarkMap[$image->id] ?? false])
            @endauth
        </div>
    </article>
</div>
