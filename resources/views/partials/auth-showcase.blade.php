{{-- Left half of the sign-in / create-account pages: a collage of popular
     (safe-for-work) posts with the page's pitch over it. --}}
@php $showcase = \App\Support\AuthShowcase::data(); @endphp
<aside class="auth-showcase" aria-label="About HeartLovePics">
    @if ($showcase['thumbnails'] !== [])
        <div class="auth-showcase-collage" aria-hidden="true" style="--tiles: {{ count($showcase['thumbnails']) }}">
            @foreach ($showcase['thumbnails'] as $thumbnail)
                <img src="{{ $thumbnail }}" alt="" loading="lazy" decoding="async">
            @endforeach
        </div>
    @endif

    <div class="auth-showcase-copy">
        <p class="auth-showcase-brand">HeartLove<span>Pics</span></p>
        <p class="auth-showcase-heading">{{ $heading }}</p>
        <p class="auth-showcase-lead">{{ $lead }}</p>

        @if (! empty($points))
            <ul class="auth-showcase-points">
                @foreach ($points as $point)
                    <li>
                        <svg viewBox="0 0 16 16" width="12" height="12" aria-hidden="true" focusable="false"><path d="m3.5 8.5 3 3 6-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="square"/></svg>
                        {{ $point }}
                    </li>
                @endforeach
            </ul>
        @endif

        <p class="auth-showcase-figures">
            <span><strong>{{ number_format($showcase['posts']) }}</strong> posts</span>
            <span aria-hidden="true">·</span>
            <span><strong>{{ number_format($showcase['artists']) }}</strong> artists</span>
        </p>
    </div>
</aside>
