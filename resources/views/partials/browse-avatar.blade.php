<span class="home-artist-avatar" aria-hidden="true">
    @if ($entry->image)
        <img src="{{ $entry->image }}" alt="" width="36" height="36" loading="lazy">
    @else
        <span class="home-artist-initial" style="--hue: {{ crc32($entry->name) % 360 }}">{{ $entry->initials }}</span>
    @endif
</span>
