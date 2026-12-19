{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">
@foreach ($urls as $url)
    <url>
        <loc>{{ $url['loc'] }}</loc>
@if ($url['lastmod'])
        <lastmod>{{ $url['lastmod'] }}</lastmod>
@endif
        <changefreq>{{ $url['changefreq'] }}</changefreq>
        <priority>{{ $url['priority'] }}</priority>
@foreach ($url['images'] ?? [] as $imageUrl)
        <image:image>
            <image:loc>{{ $imageUrl }}</image:loc>
        </image:image>
@endforeach
@if ($url['video'] ?? null)
        <video:video>
@foreach (array_filter($url['video']) as $field => $value)
            <video:{{ $field }}>{{ $value }}</video:{{ $field }}>
@endforeach
        </video:video>
@endif
    </url>
@endforeach
</urlset>