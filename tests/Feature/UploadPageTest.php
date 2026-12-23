<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UploadPageTest extends TestCase
{
    use RefreshDatabase;

    private User $uploader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploader = User::factory()->create(['username' => 'maker']);
        $this->uploader->forceFill(['is_admin' => true])->save();
    }

    public function test_the_form_is_grouped_into_sections_with_a_publish_panel(): void
    {
        $html = $this->actingAs($this->uploader)->get('/profile/upload')->assertOk()
            ->assertSee('<h1 class="upload-page-title">New post</h1>', false)
            ->assertSeeInOrder(['>Files</h2>', 'id="drop-zone"', '>Details</h2>', 'id="title"', 'id="tag-input"',
                '>Accessibility and search</h2>', 'id="alt_text"', 'id="meta_description"',
                '>Credits</h2>', 'id="artist_name"', 'id="parody"',
                '>Audience</h2>', 'name="is_nsfw"', 'name="is_private"',
                'Ready to post?', 'data-check="files"', 'value="publish"', 'value="draft"'], false)
            ->assertDontSee('alt-text-callout', false)
            ->assertSee('js/upload-page.js?v=', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'name="is_private"'));
        // The publish buttons sit in the side panel but still inside the form.
        $start = strpos($html, 'id="upload-form"');
        $form = substr($html, $start, strpos($html, '</form>', $start) - $start);
        $this->assertStringContainsString('id="upload-publish-button"', $form);
        $this->assertStringContainsString('id="image-side-preview"', $form);
    }

    public function test_the_edit_form_keeps_its_single_column(): void
    {
        $image = new Image;
        $image->forceFill(['title' => 'Mine', 'slug' => 'mine', 'file_path' => 'images/mine.webp', 'is_published' => true, 'user_id' => $this->uploader->id])->save();

        $html = $this->actingAs($this->uploader)->get("/profile/images/{$image->id}/edit")->assertOk()
            ->assertDontSee('upload-section', false)
            ->assertDontSee('upload-checklist', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'name="is_private"'));
    }
}
