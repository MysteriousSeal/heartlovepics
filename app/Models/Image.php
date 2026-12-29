<?php

namespace App\Models;

use App\Services\PostMedia;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'title',
    'slug',
    'description',
    'alt_text',
    'meta_description',
    'file_path',
    'thumbnail_path',
    'width',
    'height',
    'is_published',
    'is_private',
    'is_nsfw',
    'is_nsfw_locked',
    'content_warning',
    'artist_name',
    'parody',
])]
class Image extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_private' => 'boolean',
            'is_nsfw' => 'boolean',
            'is_nsfw_locked' => 'boolean',
            'views' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /**
     * Soft-deleted posts keep their row (and their slug, which generateUniqueSlug()
     * still checks via withTrashed()) around for a possible restore. Renaming the
     * slug on the way out frees the original up for reuse immediately, while
     * leaving a trashed row that's obviously identifiable in the database.
     */
    private const SOFTDELETE_SLUG_PATTERN = '/-softdelete-\d{14}$/';

    protected static function booted(): void
    {
        static::deleting(function (Image $image) {
            if ($image->isForceDeleting()) {
                return;
            }

            $image->slug = $image->slug.'-softdelete-'.now()->format('YmdHis');
            $image->saveQuietly();
        });

        static::restoring(function (Image $image) {
            $originalSlug = preg_replace(self::SOFTDELETE_SLUG_PATTERN, '', $image->slug);

            if ($originalSlug === $image->slug) {
                return;
            }

            $slugTaken = static::withTrashed()
                ->where('id', '!=', $image->id)
                ->where('slug', $originalSlug)
                ->exists();

            if (! $slugTaken) {
                $image->slug = $originalSlug;
                $image->saveQuietly();
            }
        });
    }

    /**
     * Published, non-private images — safe to expose in feeds, search, tags,
     * and any other listing. Private images are excluded unconditionally,
     * even for their own owner: the only place a private image is visible is
     * the owner's profile page (handled separately via isVisibleTo()).
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)->where('is_private', false);
    }

    public function isVisibleTo(?User $viewer): bool
    {
        if (! $this->is_published) {
            return $viewer !== null && $viewer->id === $this->user_id;
        }

        if (! $this->is_private) {
            return true;
        }

        return $viewer !== null && $viewer->id === $this->user_id;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Matched by name, not a foreign key — see Artist::images(). */
    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class, 'artist_name', 'name');
    }

    public function getDescriptionHtmlAttribute(): ?string
    {
        return HtmlSanitizer::clean($this->description);
    }

    public function getDescriptionPlainAttribute(): string
    {
        return HtmlSanitizer::toPlainText($this->description);
    }

    public function hasDescription(): bool
    {
        return ! HtmlSanitizer::isEmpty($this->description);
    }

    /** One line of plain text; blank means "use the automatic description". */
    public function setMetaDescriptionAttribute(?string $value): void
    {
        $value = Str::squish((string) $value);

        $this->attributes['meta_description'] = $value === '' ? null : $value;
    }

    /**
     * Page title for search results: "Title: Transformation Comic by Artist —
     * HeartLovePics". The kind of work comes from the post's tags. When that is
     * too long for a search result, the theme is shortened, then dropped.
     */
    public function seoTitle(int $limit = 70): string
    {
        $tags = $this->tags->pluck('name')->map(fn (string $name) => Str::lower($name));

        $medium = match (true) {
            $this->isVideo() => 'Video',
            $tags->contains('comic') => 'Comic',
            $tags->contains('illustration') => 'Illustration',
            default => null,
        };
        $themes = match (true) {
            $tags->contains('gender transformation') => ['Gender Transformation ', 'Transformation ', ''],
            $tags->contains('transformation') => ['Transformation ', ''],
            $tags->contains('pinup') => ['Pinup ', ''],
            default => [''],
        };

        $by = $this->hasArtistCredit() ? ' by '.$this->artist_name : '';
        $separator = match (true) {
            // "What now?" already ends the phrase; a colon after it reads wrong.
            preg_match('/[?!.…]$/u', $this->title) === 1 => ' ',
            str_contains($this->title, ':') => ' – ',
            default => ': ',
        };

        $title = $this->title.$by.' — HeartLovePics';

        if ($medium !== null) {
            foreach ($themes as $theme) {
                $title = $this->title.$separator.$theme.$medium.$by.' — HeartLovePics';

                if (mb_strlen($title) <= $limit) {
                    break;
                }
            }
        }

        return $title;
    }

    /**
     * Meta/OG/JSON-LD description. Uses the post's meta description when one was
     * written, then the start of its own description; otherwise builds "Title by Artist on HeartLovePics. Tags: a, b, …"
     * so search snippets aren't just the title repeated. Tags are added whole
     * until the next one would push past the limit.
     */
    public function seoDescription(int $limit = 160): string
    {
        if (filled($this->meta_description)) {
            return Str::limit($this->meta_description, $limit);
        }

        if ($this->hasDescription()) {
            return Str::limit($this->description_plain, $limit);
        }

        $text = $this->title
            .($this->hasArtistCredit() ? ' by '.$this->artist_name : '')
            .' on HeartLovePics.';

        // Only when already eager-loaded: gallery lists call this per image.
        $tags = $this->relationLoaded('tags') ? $this->tags : collect();
        $included = [];

        foreach ($tags as $tag) {
            $candidate = $text.' Tags: '.implode(', ', [...$included, $tag->name]).'.';
            if (mb_strlen($candidate) > $limit) {
                break;
            }
            $included[] = $tag->name;
        }

        if ($included !== []) {
            $text .= ' Tags: '.implode(', ', $included).'.';
        }

        return Str::limit($text, $limit);
    }

    /** Alt text: the uploader's own alt text, else "Title by Artist". */
    public function getSeoAltAttribute(): string
    {
        if (filled($this->alt_text)) {
            return $this->alt_text;
        }

        return $this->title.($this->hasArtistCredit() ? ' by '.$this->artist_name : '');
    }

    public function hasArtistCredit(): bool
    {
        return filled($this->artist_name);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(ImageLike::class);
    }

    public function viewEvents(): HasMany
    {
        return $this->hasMany(ImageViewEvent::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(ImageBookmark::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class, 'collection_image')->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function additionalImages(): HasMany
    {
        return $this->hasMany(ImageFile::class)->chaperone()->orderBy('position');
    }

    public function hasAdditionalImages(): bool
    {
        return $this->relationLoaded('additionalImages')
            ? $this->additionalImages->isNotEmpty()
            : $this->additionalImages()->exists();
    }

    protected function performUpdate(Builder $query)
    {
        if ($this->isDirty('is_private')) {
            return PostMedia::changeVisibility($this, fn () => parent::performUpdate($query));
        }

        return parent::performUpdate($query);
    }

    public function mediaDisk(): string
    {
        return PostMedia::disk((bool) $this->is_private);
    }

    public function mediaUrl(string $path): string
    {
        // Keep the extension away from the end so Nginx forwards private media to Laravel.
        return $this->is_private ? "/private-media/{$this->id}/{$path}/view" : '/storage/'.$path;
    }

    public function getUrlAttribute(): string
    {
        return $this->mediaUrl($this->file_path);
    }

    public const VIDEO_PROCESSING = 'processing';

    public const VIDEO_READY = 'ready';

    public const VIDEO_FAILED = 'failed';

    public function isVideo(): bool
    {
        return $this->media_type === 'video';
    }

    public function isPlayableVideo(): bool
    {
        return $this->isVideo() && $this->video_status === self::VIDEO_READY && $this->video_path;
    }

    public function getVideoUrlAttribute(): ?string
    {
        return $this->video_path ? $this->mediaUrl($this->video_path) : null;
    }

    /** Silent loop of the video's start for gallery cards, once converted. */
    public function getVideoPreviewUrlAttribute(): ?string
    {
        return $this->isPlayableVideo() && $this->video_preview_path
            ? $this->mediaUrl($this->video_preview_path)
            : null;
    }

    /** 84 → "1:24", 3725 → "1:02:05". */
    public function getVideoDurationLabelAttribute(): ?string
    {
        if (! $this->video_duration) {
            return null;
        }

        $hours = intdiv($this->video_duration, 3600);
        $minutes = intdiv($this->video_duration % 3600, 60);
        $seconds = $this->video_duration % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $seconds)
            : sprintf('%d:%02d', $minutes, $seconds);
    }

    public function getThumbnailUrlAttribute(): string
    {
        return $this->mediaUrl($this->thumbnail_path ?: $this->file_path);
    }

    public function getThumbnailDirectUrlAttribute(): string
    {
        return url($this->thumbnail_url);
    }

    public function getDirectUrlAttribute(): string
    {
        return url($this->url);
    }

    public function resolution(): ?string
    {
        $this->syncDimensions();

        if (! $this->width || ! $this->height) {
            return null;
        }

        return $this->width.' × '.$this->height;
    }

    public function fileExtension(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        $extension = pathinfo($this->file_path, PATHINFO_EXTENSION);

        return $extension !== '' ? strtoupper($extension) : null;
    }

    public function fileSize(): ?int
    {
        if (! $this->file_path || ! Storage::disk($this->mediaDisk())->exists($this->file_path)) {
            return null;
        }

        return Storage::disk($this->mediaDisk())->size($this->file_path);
    }

    public function formattedFileSize(): ?string
    {
        $bytes = $this->fileSize();

        return $bytes !== null ? Number::fileSize($bytes, precision: 1) : null;
    }

    public function fileMeta(): ?string
    {
        $parts = array_filter([
            $this->resolution(),
            $this->fileExtension(),
            $this->formattedFileSize(),
        ]);

        return $parts !== [] ? implode(' · ', $parts) : null;
    }

    public function syncDimensions(): void
    {
        if ($this->width && $this->height) {
            return;
        }

        [$width, $height] = $this->readDimensionsFromPath($this->file_path);

        if ($width && $height) {
            $this->forceFill([
                'width' => $width,
                'height' => $height,
            ])->save();
        }
    }

    /** @return array{0: ?int, 1: ?int} */
    private function readDimensionsFromPath(string $filePath): array
    {
        $absolutePath = Storage::disk($this->mediaDisk())->path($filePath);

        if (! is_file($absolutePath)) {
            return [null, null];
        }

        $size = @getimagesize($absolutePath);

        if ($size === false) {
            return [null, null];
        }

        return [(int) $size[0], (int) $size[1]];
    }

    /**
     * Titles run to 255 characters but the slug column is only 255 wide, so the
     * base is capped to leave room for the "-1", "-2"… uniqueness suffix.
     */
    private const SLUG_MAX_LENGTH = 200;

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($title) ?: 'image';

        if (mb_strlen($baseSlug) > self::SLUG_MAX_LENGTH) {
            $baseSlug = rtrim(mb_substr($baseSlug, 0, self::SLUG_MAX_LENGTH), '-') ?: 'image';
        }

        $slug = $baseSlug;
        $counter = 1;

        while (static::withTrashed()
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
