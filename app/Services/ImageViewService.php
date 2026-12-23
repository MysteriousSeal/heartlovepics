<?php

namespace App\Services;

use App\Models\Image;
use App\Models\ImageViewEvent;
use App\Support\UserAgentParser;

class ImageViewService
{
    public function recordDetailView(Image $image, ?string $userAgent = null): void
    {
        // Bump the counter through the base query builder so updated_at stays
        // untouched: it feeds the sitemap <lastmod> and JSON-LD dateModified,
        // which must reflect real content edits, not the last page view.
        Image::query()->whereKey($image->id)->toBase()->increment('views');
        $image->views = ($image->views ?? 0) + 1;
        $image->syncOriginalAttribute('views');

        $this->recordViewEvents([$image->id], self::isBot($userAgent));
    }

    /** Browsers always send a user agent, so a request without one counts as a bot. */
    public static function isBot(?string $userAgent): bool
    {
        return trim((string) $userAgent) === '' || UserAgentParser::isBot($userAgent);
    }

    /** @param  array<int>  $imageIds */
    private function recordViewEvents(array $imageIds, bool $isBot): void
    {
        if ($imageIds === []) {
            return;
        }

        $timestamp = now();

        ImageViewEvent::query()->insert(
            collect($imageIds)->map(fn (int $imageId) => [
                'image_id' => $imageId,
                'is_bot' => $isBot,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->all()
        );
    }
}
