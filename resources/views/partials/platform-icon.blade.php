{{-- Brand mark for an artist link platform (App\Support\PlatformIcons). Decorative: the label sits next to it. --}}
@php $platformIcon = \App\Support\PlatformIcons::PLATFORMS[$platform] ?? null; @endphp
@if ($platformIcon && ($platformIcon[4] ?? null) === 'mask')
    <span class="platform-icon platform-icon--mask platform-icon--{{ $platform }}" style="--platform-mask: url('{{ asset($platformIcon[3]) }}?v={{ filemtime(public_path($platformIcon[3])) }}'); width: {{ $size ?? 16 }}px; height: {{ $size ?? 16 }}px" aria-hidden="true"></span>
@elseif ($platformIcon && ($platformIcon[3] ?? null))
    <img class="platform-icon platform-icon--{{ $platform }}" src="{{ asset($platformIcon[3]) }}?v={{ filemtime(public_path($platformIcon[3])) }}" width="{{ $size ?? 16 }}" height="{{ $size ?? 16 }}" alt="" aria-hidden="true">
@elseif ($platformIcon)
    <svg class="platform-icon platform-icon--{{ $platform }}" viewBox="0 0 24 24" width="{{ $size ?? 16 }}" height="{{ $size ?? 16 }}" aria-hidden="true" focusable="false"><path fill="currentColor" d="{{ $platformIcon[2] }}"/></svg>
@endif
