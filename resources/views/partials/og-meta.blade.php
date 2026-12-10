<meta property="og:type" content="{{ $type ?? 'website' }}">
<meta property="og:site_name" content="HeartLovePics">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $url }}">
@if (! empty($image))
    <meta property="og:image" content="{{ $image }}">
    @if (! empty($imageWidth) && ! empty($imageHeight))
        <meta property="og:image:width" content="{{ $imageWidth }}">
        <meta property="og:image:height" content="{{ $imageHeight }}">
    @endif
    @if (! empty($imageAlt))
        <meta property="og:image:alt" content="{{ $imageAlt }}">
        <meta name="twitter:image:alt" content="{{ $imageAlt }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ $image }}">
@else
    <meta name="twitter:card" content="summary">
@endif
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">