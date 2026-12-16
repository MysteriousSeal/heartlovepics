<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImageApiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-admin-token';

    private Image $image;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.admin_api.token' => self::TOKEN]);

        $image = new Image;
        $image->forceFill([
            'title' => 'Old title',
            'slug' => 'old-title',
            'file_path' => 'images/a.webp',
            'thumbnail_path' => 'images/thumbnails/a.webp',
            'width' => 800,
            'height' => 1000,
            'is_published' => true,
            'user_id' => User::factory()->create(['username' => 'poster'])->id,
        ])->save();
        $this->image = $image;
    }

    public function test_patch_title_also_regenerates_the_slug(): void
    {
        $this->withToken(self::TOKEN)
            ->patchJson('/api/admin/images/old-title', ['title' => '  Embrace:   Vampire <b>Games</b> '])
            ->assertOk()
            ->assertJson(['title' => 'Embrace: Vampire Games', 'slug' => 'embrace-vampire-games']);

        $fresh = $this->image->fresh();
        $this->assertSame('Embrace: Vampire Games', $fresh->title);
        $this->assertSame('embrace-vampire-games', $fresh->slug);
        $this->get('/images/embrace-vampire-games')->assertOk()->assertSee('Embrace: Vampire Games');
        $this->get('/images/old-title')->assertNotFound();

        // Same title again: slug left alone, no "-2" suffix.
        $this->withToken(self::TOKEN)
            ->patchJson('/api/admin/images/embrace-vampire-games', ['title' => 'Embrace: Vampire Games'])
            ->assertOk()
            ->assertJson(['slug' => 'embrace-vampire-games']);
    }

    public function test_title_clash_gets_a_unique_slug(): void
    {
        $other = $this->image->replicate();
        $other->forceFill(['title' => 'Taken', 'slug' => 'taken'])->save();

        $this->withToken(self::TOKEN)
            ->patchJson('/api/admin/images/old-title', ['title' => 'Taken'])
            ->assertOk()
            ->assertJsonPath('slug', fn (string $slug) => $slug !== 'taken' && str_starts_with($slug, 'taken-'));
    }

    public function test_patch_title_is_validated(): void
    {
        foreach (['', '<b></b>', str_repeat('a', 256)] as $bad) {
            $this->withToken(self::TOKEN)
                ->patchJson('/api/admin/images/old-title', ['title' => $bad])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('title');
        }

        $this->flushHeaders()->patchJson('/api/admin/images/old-title', ['title' => 'No token'])->assertUnauthorized();
        $this->assertSame('Old title', $this->image->fresh()->title);
    }

    public function test_other_fields_still_update_without_a_title(): void
    {
        $this->withToken(self::TOKEN)
            ->patchJson('/api/admin/images/old-title', ['alt_text' => 'A comic page'])
            ->assertOk()
            ->assertJson(['title' => 'Old title', 'alt_text' => 'A comic page']);
    }
}
