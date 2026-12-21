@extends('layouts.app')

@section('title', 'Post published — HeartLovePics')
@section('robots', 'noindex, nofollow')

@php
    $postUrl = route('images.show', $image->slug);
    $pageCount = 1 + $image->additionalImages->count();
    $isProcessing = $image->isVideo() && $image->video_status === \App\Models\Image::VIDEO_PROCESSING;
    $videoFailed = $image->isVideo() && $image->video_status === \App\Models\Image::VIDEO_FAILED;
    $editUrl = route('profile.images.edit', $image);
    $checklist = [
        'description' => ['Description', 'Tell people what the post is about.', '#description-editor'],
        'meta' => ['Meta description', 'The short text shown under the title in search results.', '#meta_description'],
        'alt' => ['Alt text', 'Describes the image for screen readers and search engines.', '#alt_text'],
        'tags' => ['Tags', 'How people find it when they browse or search.', '#tag-input'],
    ];
    $done = count($checklist) - count($missing);

    if ($isProcessing) {
        $status = ['Published · video converting', 'Your video is being prepared. It will start playing on the post in a minute or two; you can leave this page.'];
    } elseif ($videoFailed) {
        $status = ['Published · video failed', 'The video couldn\'t be converted. Try uploading it again in another format, such as MP4.'];
    } elseif ($image->is_private) {
        $status = ['Saved privately', 'Only you can see this post. Make it public any time from Edit.'];
    } else {
        $status = ['Published', $pageCount > 1 ? "Your post with {$pageCount} pages is live." : 'Your post is live.'];
    }
@endphp

@section('content')
    <section class="upload-done" aria-labelledby="upload-done-title">
        <div class="upload-done-card">
            {{-- Preview: the post as it will look, with what kind of post it is. --}}
            <div class="upload-done-media">
                <figure class="upload-done-preview">
                    <div class="upload-done-frame">
                        @if ($image->video_preview_url)
                            <video
                                src="{{ $image->video_preview_url }}"
                                poster="{{ $image->thumbnail_url }}"
                                muted
                                loop
                                autoplay
                                playsinline
                                disablepictureinpicture
                                aria-label="{{ $image->seo_alt }}"
                                @if ($image->width && $image->height) width="{{ $image->width }}" height="{{ $image->height }}" @endif
                            ></video>
                        @else
                            <img
                                src="{{ $image->thumbnail_url }}"
                                alt="{{ $image->seo_alt }}"
                                @if ($image->width && $image->height) width="{{ $image->width }}" height="{{ $image->height }}" @endif
                            >
                        @endif
                        <div class="upload-done-badges">
                            @if ($image->isVideo())
                                <span class="upload-done-badge">
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15l13-7.5z"/></svg>
                                    Video{{ $image->video_duration_label ? ' · '.$image->video_duration_label : '' }}
                                </span>
                            @elseif ($pageCount > 1)
                                <span class="upload-done-badge">{{ $pageCount }} pages</span>
                            @endif
                            @if ($image->is_nsfw)
                                <span class="upload-done-badge upload-done-badge--nsfw">NSFW</span>
                            @endif
                            @if ($image->is_private)
                                <span class="upload-done-badge">Private</span>
                            @endif
                        </div>
                    </div>
                </figure>

                @if ($pageCount > 1)
                    <ol class="upload-done-pages" aria-label="Pages">
                        <li><img src="{{ $image->thumbnail_url }}" alt="" width="56" height="56" loading="lazy"><span>1</span></li>
                        @foreach ($image->additionalImages as $extra)
                            <li><img src="{{ $extra->thumbnail_url }}" alt="" width="56" height="56" loading="lazy"><span>{{ $loop->iteration + 1 }}</span></li>
                        @endforeach
                    </ol>
                @endif
            </div>

            <div class="upload-done-body">
                <p class="upload-done-status {{ $videoFailed ? 'is-error' : '' }} {{ $isProcessing ? 'is-pending' : '' }}">
                    <span class="upload-done-status-icon" aria-hidden="true">
                        @if ($isProcessing)
                            <span class="gallery-loader-spinner"></span>
                        @elseif ($videoFailed)
                            <svg viewBox="0 0 16 16" width="12" height="12"><path d="M8 4v5M8 11.5v.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"/></svg>
                        @else
                            <svg viewBox="0 0 16 16" width="12" height="12"><path d="m3.5 8.5 3 3 6-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"/></svg>
                        @endif
                    </span>
                    {{ $status[0] }}
                </p>

                <h1 class="upload-done-title" id="upload-done-title">{{ $image->title }}</h1>
                <p class="upload-done-lead">{{ $status[1] }}</p>

                @unless ($image->is_private)
                    <div class="upload-done-link">
                        <label class="sr-only" for="upload-done-url">Link to your post</label>
                        <input id="upload-done-url" class="upload-done-url" type="text" value="{{ $postUrl }}" readonly onfocus="this.select()">
                        <button type="button" class="btn btn-secondary copy-link-btn" data-copy-url="{{ $postUrl }}">Copy link</button>
                    </div>
                @endunless

                @if ($image->hasArtistCredit() || filled($image->parody) || $image->tags->isNotEmpty())
                    <dl class="upload-done-facts">
                        @if ($image->hasArtistCredit())
                            <div>
                                <dt>Artist</dt>
                                <dd><a href="{{ route('gallery.artist', $image->artist_name) }}">{{ $image->artist_name }}</a></dd>
                            </div>
                        @endif
                        @if (filled($image->parody))
                            <div>
                                <dt>Parody</dt>
                                <dd><a href="{{ route('gallery.parody', $image->parody) }}">{{ $image->parody }}</a></dd>
                            </div>
                        @endif
                        @if ($image->tags->isNotEmpty())
                            <div>
                                <dt>Tags</dt>
                                <dd class="upload-done-tags">
                                    @foreach ($image->tags as $tag)
                                        <a href="{{ route('gallery.tag', $tag->name) }}" class="upload-done-tag">{{ $tag->name }}</a>
                                    @endforeach
                                </dd>
                            </div>
                        @endif
                    </dl>
                @endif

                {{-- What still helps people find the post; each gap links to its field. --}}
                <section class="upload-done-checklist" aria-labelledby="upload-done-checklist-title">
                    <header class="upload-done-checklist-head">
                        <h2 id="upload-done-checklist-title">Help people find it</h2>
                        <span class="upload-done-checklist-count">{{ $done }} of {{ count($checklist) }}</span>
                    </header>
                    <div class="upload-done-meter" aria-hidden="true">
                        @foreach ($checklist as $key => $item)
                            <span class="{{ in_array($key, $missing, true) ? '' : 'is-done' }}"></span>
                        @endforeach
                    </div>
                    <ul>
                        @foreach ($checklist as $key => [$label, $hint, $anchor])
                            @php $isMissing = in_array($key, $missing, true); @endphp
                            <li class="{{ $isMissing ? 'is-missing' : 'is-done' }}">
                                <span class="upload-done-check" aria-hidden="true">
                                    @unless ($isMissing)
                                        <svg viewBox="0 0 16 16" width="10" height="10"><path d="m3.5 8.5 3 3 6-7" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="square"/></svg>
                                    @endunless
                                </span>
                                <span class="upload-done-check-text">
                                    <strong>{{ $label }}</strong>
                                    <span>{{ $isMissing ? $hint : 'Added' }}</span>
                                </span>
                                @if ($isMissing)
                                    <a href="{{ $editUrl }}{{ $anchor }}" class="upload-done-check-add">Add<span class="sr-only"> {{ strtolower($label) }}</span></a>
                                @else
                                    <span class="sr-only">(done)</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>

                <div class="upload-done-actions">
                    <a href="{{ $postUrl }}" class="btn btn-primary">View post</a>
                    <a href="{{ $editUrl }}" class="btn btn-secondary">Edit post</a>
                    <a href="{{ route('profile.images.create') }}" class="btn btn-secondary upload-done-another">
                        <svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 3v10M3 8h10" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"/></svg>
                        Upload another
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        // The preview loop autoplays; respect a reduced-motion setting.
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.querySelectorAll('.upload-done-preview video').forEach(function (video) {
                video.removeAttribute('autoplay');
                video.pause();
            });
        }
    </script>
    <script src="{{ asset('js/copy-link.js') }}?v={{ filemtime(public_path('js/copy-link.js')) }}" defer></script>
@endpush
