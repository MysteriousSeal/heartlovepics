<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UploadSuccessPageTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(User $owner, array $attributes = []): Image
    {
        return Image::create([
            'title' => 'Night shift',
            'slug' => 'night-shift',
            'file_path' => 'images/a.webp',
            'thumbnail_path' => 'thumbnails/a.webp',
            'is_published' => true,
            'user_id' => $owner->id,
            ...$attributes,
        ]);
    }

    public function test_the_owner_sees_the_link_and_what_is_missing(): void
    {
        $owner = User::factory()->create(['username' => 'maker']);
        $image = $this->makePost($owner, ['alt_text' => 'Two people at a desk']);

        $html = $this->actingAs($owner)->get(route('profile.images.success', $image))
            ->assertOk()
            ->assertSee('Published')
            ->assertSee('data-copy-url="'.route('images.show', 'night-shift').'"', false)
            ->assertSee('1 of 4')
            ->getContent();

        // Description and tags link to their field on the edit page; alt text is done.
        $edit = route('profile.images.edit', $image);
        $this->assertStringContainsString('href="'.$edit.'#description-editor"', $html);
        $this->assertStringContainsString('href="'.$edit.'#meta_description"', $html);
        $this->assertStringContainsString('href="'.$edit.'#tag-input"', $html);
        $this->assertStringNotContainsString('href="'.$edit.'#alt_text"', $html);
    }

    public function test_a_private_post_says_so_and_has_no_share_link(): void
    {
        $owner = User::factory()->create(['username' => 'maker']);
        $image = $this->makePost($owner, ['is_private' => true]);

        $this->actingAs($owner)->get(route('profile.images.success', $image))
            ->assertOk()
            ->assertSee('Saved privately')
            ->assertDontSee('copy-link-btn', false);
    }

    public function test_someone_else_cannot_open_it(): void
    {
        $image = $this->makePost(User::factory()->create(['username' => 'maker']));

        $this->actingAs(User::factory()->create(['username' => 'other']))
            ->get(route('profile.images.success', $image))
            ->assertForbidden();
    }
}
