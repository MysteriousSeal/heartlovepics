{{-- Slim "turn on adult content" bar; hidden once the visitor opts in (nsfw-toggle.js). --}}
<aside class="home-intro-gate" data-nsfw-cta @if ($showNsfw ?? false) hidden @endif aria-labelledby="home-intro-gate-title">
    <span class="home-intro-gate-badge" aria-hidden="true">18+</span>
    <p class="home-intro-gate-text">
        <strong id="home-intro-gate-title">{{ $gateTitle ?? 'Most posts here are for adults.' }}</strong>
        They stay blurred until you confirm you're 18 or older.
    </p>
    <button type="button" class="btn home-intro-gate-button" data-nsfw-enable>Show adult content</button>
</aside>
