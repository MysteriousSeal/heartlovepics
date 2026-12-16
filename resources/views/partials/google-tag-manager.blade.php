@php
    $gtmId = config('services.google_tag_manager.id');
    $loadGtm = $gtmId
        && app()->environment('production')
        && ! auth()->user()?->is_admin
        && ! request()->is('admin', 'admin/*');
@endphp
@if ($loadGtm)
    <script async src="https://www.googletagmanager.com/gtm.js?id={{ urlencode($gtmId) }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
    </script>
@endif
