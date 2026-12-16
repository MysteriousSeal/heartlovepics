<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'title', 'body'])]
class Journal extends Model
{
    public const TITLE_MAX_LENGTH = 150;

    public const BODY_MAX_LENGTH = 10000;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getBodyHtmlAttribute(): ?string
    {
        return HtmlSanitizer::clean($this->body);
    }

    public function getBodyPlainAttribute(): string
    {
        return HtmlSanitizer::toPlainText($this->body);
    }

    /** The entry's opening heading, when it starts with one: shown as a subtitle. */
    public function getLeadHeadingAttribute(): ?string
    {
        if (! preg_match('#^\s*<h[1-6]\b[^>]*>(.*?)</h[1-6]>#is', (string) $this->body, $match)) {
            return null;
        }

        $heading = HtmlSanitizer::toPlainText($match[1]);

        return $heading === '' ? null : $heading;
    }

    /** Body text without headings, so a list excerpt doesn't run a heading into a sentence. */
    public function getExcerptAttribute(): string
    {
        $withoutHeadings = preg_replace('#<h[1-6]\b[^>]*>.*?</h[1-6]>#is', ' ', (string) $this->body) ?? (string) $this->body;
        // Bullet points read as sentences once the list markup is gone.
        $withoutHeadings = preg_replace('#([^.!?:;,\s>])(\s*</li>)#i', '$1.$2', $withoutHeadings) ?? $withoutHeadings;

        return HtmlSanitizer::toPlainText($withoutHeadings);
    }

    public function getReadingMinutesAttribute(): int
    {
        return max(1, (int) ceil(str_word_count($this->body_plain) / 220));
    }

    public function canBeManagedBy(?User $user): bool
    {
        return $user !== null && $user->id === $this->user_id;
    }
}
