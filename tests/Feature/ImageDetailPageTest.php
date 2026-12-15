<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ImageDetailPageTest extends TestCase
{
    use RefreshDatabase;

    private User $uploader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploader = User::factory()->create(['username' => 'uploader']);
    }

    private function makeImage(string $title, array $attributes = []): Image
    {
        $image = new Image;
        $image->forceFill([
            'title' => $title,
            'slug' => Str::slug($title),
            'file_path' => 'images/'.Str::slug($title).'.webp',
            'thumbnail_path' => 'images/thumbnails/'.Str::slug($title).'.webp',
            'width' => 800,
            'height' => 1000,
            'is_published' => true,
            'user_id' => $this->uploader->id,
            ...$attributes,
        ])->save();

        return $image;
    }

    public function test_page_has_exactly_one_h1(): void
    {
        $this->makeImage('Main Post');

        $html = $this->get('/images/main-post')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<h1>Main Post</h1>', $html);
    }

    public function test_byline_credits_artist_and_uploader(): void
    {
        $this->makeImage('Main Post', ['artist_name' => 'Someone']);

        $this->get('/images/main-post')
            ->assertOk()
            ->assertSee('<span class="image-detail-creator-name">Someone</span>', false)
            ->assertSee('Original artist')
            ->assertSee('@uploader');
    }

    public function test_byline_without_artist_falls_back_to_uploader(): void
    {
        $this->makeImage('Main Post');

        $this->get('/images/main-post')
            ->assertOk()
            ->assertSee('<span class="image-detail-creator-name">@uploader</span>', false)
            ->assertSee('Uploader');
    }

    public function test_nsfw_related_thumbnails_are_blurred_without_opt_in(): void
    {
        $this->makeImage('Main Post', ['artist_name' => 'Someone']);
        $this->makeImage('Spicy Post', ['artist_name' => 'Someone', 'is_nsfw' => true]);

        $this->get('/images/main-post')
            ->assertOk()
            ->assertSee('related-image-media is-nsfw', false)
            ->assertSee('data-is-nsfw="1"', false);
    }

    public function test_nsfw_related_thumbnails_are_shown_after_age_confirmation_and_opt_in(): void
    {
        $this->makeImage('Main Post', ['artist_name' => 'Someone']);
        $this->makeImage('Spicy Post', ['artist_name' => 'Someone', 'is_nsfw' => true]);

        $this->withUnencryptedCookies(['show_nsfw' => '1', 'nsfw_age_confirmed' => '1'])
            ->get('/images/main-post')
            ->assertOk()
            ->assertSee('Spicy Post')
            ->assertDontSee('related-image-media is-nsfw', false);
    }

    public function test_a_post_appears_in_at_most_one_related_section(): void
    {
        $this->makeImage('Main Post', ['artist_name' => 'Someone']);
        // Same artist AND same uploader: eligible for every section.
        $this->makeImage('Shared Post', ['artist_name' => 'Someone']);

        $html = $this->get('/images/main-post')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'href="'.url('/images/shared-post').'"'));
        $this->assertStringContainsString('More by Someone', $html);
    }

    public function test_counts_have_screen_reader_units(): void
    {
        $this->makeImage('Main Post', ['views' => 1]);

        $this->get('/images/main-post')
            ->assertOk()
            // The request itself records a view: 1 + 1.
            ->assertSee('<span class="sr-only"> views</span>', false)
            ->assertSee('<span class="sr-only"> comments</span>', false);
    }

    public function test_plain_text_separates_paragraphs(): void
    {
        $this->assertSame(
            'One. Two. Three',
            HtmlSanitizer::toPlainText('<p>One.</p><p>Two.<br>Three</p>')
        );
        $this->assertSame('bold text', HtmlSanitizer::toPlainText('<p><strong>bold</strong> text</p>'));
    }
}
