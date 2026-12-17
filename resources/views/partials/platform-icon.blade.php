{{-- Brand mark for an artist link platform (App\Support\PlatformIcons). Decorative: the label sits next to it. --}}
@php $platformIcon = \App\Support\PlatformIcons::PLATFORMS[$platform] ?? null; @endphp
@if ($platformIcon)
    <svg class="platform-icon platform-icon--{{ $platform }}" viewBox="0 0 24 24" width="{{ $size ?? 16 }}" height="{{ $size ?? 16 }}" aria-hidden="true" focusable="false"><path fill="currentColor" d="{{ $platformIcon[2] }}"/></svg>
@endif
