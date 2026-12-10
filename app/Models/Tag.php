<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    protected static function booted(): void
    {
        static::creating(function (Tag $tag) {
            $tag->slug ??= static::uniqueSlugFor(
                $tag->name,
                fn (string $candidate) => static::query()->where('slug', $candidate)->exists(),
            );
        });
    }

    /** Tag URLs use the hyphenated slug: /tags/big-tits. */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * "big tits" -> "big-tits". Names Str::slug can't transliterate (e.g.
     * CJK) keep their characters with spaces hyphenated. A numeric suffix
     * resolves the rare clash ("big-tits" and "big tits" both existing).
     *
     * @param  callable(string): bool  $exists
     */
    public static function uniqueSlugFor(string $name, callable $exists): string
    {
        $base = Str::slug($name);

        if ($base === '') {
            $base = Str::of($name)->trim()->lower()->replaceMatches('/[\s\/?#%]+/u', '-')->trim('-')->toString();
        }

        if ($base === '') {
            $base = 'tag';
        }

        $slug = $base;
        for ($i = 2; $exists($slug); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function images(): BelongsToMany
    {
        return $this->belongsToMany(Image::class);
    }

    public static function normalizeName(string $name): string
    {
        return Str::of($name)
            ->trim()
            ->lower()
            ->replaceMatches('/\s+/', ' ')
            ->toString();
    }
}