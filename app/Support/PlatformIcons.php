<?php

namespace App\Support;

/**
 * Brand marks for the artist link platforms, as 24x24 SVG path data.
 * Source: Simple Icons 16.41.0 (https://simpleicons.org), CC0 1.0. Each
 * brand's own guidelines still apply: use as-is, only to link to profiles.
 */
class PlatformIcons
{
    /**
     * Platform key => [label, brand colour, path, image]. Order is display order.
     * A platform with an image (under public/) shows it instead of a path;
     * with 'mask', only the image's shape is used, painted in currentColor.
     */
    public const PLATFORMS = [
        'deviantart' => ['DeviantArt', '#05cc47', 'M19.207 4.794l.23-.43V0H15.07l-.436.44-2.058 3.925-.646.436H4.58v5.993h4.04l.36.436-4.175 7.98-.24.43V24H8.93l.436-.44 2.07-3.925.644-.436h7.35v-5.993h-4.05l-.36-.438 4.186-7.977z'],
        // A one-colour paw print, drawn through a CSS mask so it takes the text colour.
        'furaffinity' => ['FurAffinity', null, null, 'images/platforms/furaffinity.png', 'mask'],
        'pixiv' => ['Pixiv', '#0096fa', 'M4.94 0A4.953 4.953 0 0 0 0 4.94v14.12A4.953 4.953 0 0 0 4.94 24h14.12A4.953 4.953 0 0 0 24 19.06c-.014 1.355 0-14.12 0-14.12A4.953 4.953 0 0 0 19.06 0Zm1.783 5.465h.904a.37.37 0 0 1 .31.17l.752 1.17a6.172 6.172 0 0 1 10.01 4.834 6.172 6.172 0 0 1-9.394 5.265v2.016a.37.37 0 0 1-.37.367H6.724a.37.37 0 0 1-.37-.367V5.834a.37.37 0 0 1 .37-.37m5.804 2.951a3.222 3.222 0 1 0-.002 6.443 3.222 3.222 0 0 0 .002-6.443'],
        'x' => ['X', null, 'M14.234 10.162 22.977 0h-2.072l-7.591 8.824L7.251 0H.258l9.168 13.343L.258 24H2.33l8.016-9.318L16.749 24h6.993zm-2.837 3.299-.929-1.329L3.076 1.56h3.182l5.965 8.532.929 1.329 7.754 11.09h-3.182z'],
        'patreon' => ['Patreon', '#ff424d', 'M22.957 7.21c-.004-3.064-2.391-5.576-5.191-6.482-3.478-1.125-8.064-.962-11.384.604C2.357 3.231 1.093 7.391 1.046 11.54c-.039 3.411.302 12.396 5.369 12.46 3.765.047 4.326-4.804 6.068-7.141 1.24-1.662 2.836-2.132 4.801-2.618 3.376-.836 5.678-3.501 5.673-7.031Z'],
        // Not in Simple Icons: SubscribeStar's own full-colour logo, as an image.
        'subscribestar' => ['SubscribeStar', '#009688', null, 'images/platforms/subscribestar.png'],
    ];

    /**
     * The artist's filled links, in display order.
     *
     * @return array<string, array{label: string, url: string}>
     */
    public static function linksFor(?\App\Models\Artist $artist): array
    {
        if (! $artist) {
            return [];
        }

        $links = [];

        foreach (array_keys(self::PLATFORMS) as $platform) {
            $url = $artist->{$platform.'_url'};

            if (filled($url)) {
                $links[$platform] = ['label' => self::PLATFORMS[$platform][0], 'url' => $url];
            }
        }

        return $links;
    }
}
