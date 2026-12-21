<?php

namespace App\Support;

use App\Models\Image;
use Illuminate\Database\Eloquent\Builder;

/**
 * Posts missing the information search engines and screen readers rely on:
 * a description, a meta description, alt text, or at least one tag. Used by the admin-only
 * "Missing info" tab on the admin's own profile.
 */
class SeoGaps
{
    public const FILTERS = [
        'description' => 'No description',
        'meta' => 'No meta description',
        'alt' => 'No alt text',
        'tags' => 'No tags',
    ];

    public static function query(?string $missing = null): Builder
    {
        $query = Image::query();

        return match ($missing) {
            'description' => self::whereBlank($query, 'description'),
            'meta' => self::whereBlank($query, 'meta_description'),
            'alt' => self::whereBlank($query, 'alt_text'),
            'tags' => $query->whereDoesntHave('tags'),
            default => $query->where(function (Builder $q) {
                self::whereBlank($q, 'description');
                $q->orWhere(fn (Builder $q) => self::whereBlank($q, 'meta_description'))
                    ->orWhere(fn (Builder $q) => self::whereBlank($q, 'alt_text'))
                    ->orWhereDoesntHave('tags');
            }),
        };
    }

    /** @return array{all: int, description: int, meta: int, alt: int, tags: int} */
    public static function counts(): array
    {
        return [
            'all' => self::query()->count(),
            'description' => self::query('description')->count(),
            'meta' => self::query('meta')->count(),
            'alt' => self::query('alt')->count(),
            'tags' => self::query('tags')->count(),
        ];
    }

    /** @return list<string> keys of FILTERS this image is missing */
    public static function missingFor(Image $image): array
    {
        return array_values(array_filter([
            self::isBlank($image->description) ? 'description' : null,
            blank($image->meta_description) ? 'meta' : null,
            self::isBlank($image->alt_text) ? 'alt' : null,
            ($image->tags_count ?? $image->tags()->count()) === 0 ? 'tags' : null,
        ]));
    }

    private static function whereBlank(Builder $query, string $column): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull($column)->orWhereRaw("trim({$column}) = ''"));
    }

    private static function isBlank(?string $value): bool
    {
        return trim(strip_tags((string) $value)) === '';
    }
}
