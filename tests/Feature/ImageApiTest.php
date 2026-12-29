<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_patch_privacy_moves_files_and_restores_the_original_urls(): void
    {
        $public = Storage::fake('public');
        $private = Storage::fake('private-posts');
        $paths = [$this->image->file_path, $this->image->thumbnail_path];
        foreach ($paths as $path) {
            $public->put($path, 'original');
        }

        $endpoint = '/api/admin/images/old-title';
        $this->withToken(self::TOKEN)->patchJson($endpoint, ['is_private' => true])
            ->assertOk()->assertJsonPath('is_private', true);
        $public->assertMissing($paths);
        $private->assertExists($paths);
        $this->get('/storage/images/a.webp')->assertNotFound();
        $this->get('/images/old-title')->assertNotFound();

        $this->patchJson($endpoint, ['alt_text' => 'Updated caption'])
            ->assertOk()->assertJsonPath('is_private', true);
        $this->getJson($endpoint)->assertOk()
            ->assertJsonPath('url', url("/private-media/{$this->image->id}/images/a.webp/view"));

        $this->patchJson($endpoint, ['is_private' => false])
            ->assertOk()->assertJsonPath('is_private', false);
        $private->assertMissing($paths);
        foreach ($paths as $path) {
            $this->assertSame('original', $public->get($path));
        }
        $this->getJson($endpoint)->assertOk()->assertJsonPath('url', url('/storage/images/a.webp'));
        $this->get('/images/old-title')->assertOk();
    }

    public function test_restoring_a_post_preserves_shared_directory_permissions(): void
    {
        $public = Storage::fake('public', ['visibility' => 'public']);
        $private = Storage::fake('private-posts');
        $this->image->update(['is_private' => true]);
        $private->put($this->image->file_path, 'original');
        $private->put($this->image->thumbnail_path, 'thumbnail');
        $public->makeDirectory('images/thumbnails');
        $permissions = [];
        foreach (['images', 'images/thumbnails'] as $directory) {
            chmod($public->path($directory), 02775);
            clearstatcache();
            $permissions[$directory] = fileperms($public->path($directory)) & 07777;
        }

        $this->withToken(self::TOKEN)->patchJson('/api/admin/images/old-title', ['is_private' => false])
            ->assertOk()->assertJsonPath('is_private', false);

        clearstatcache();
        foreach (['images', 'images/thumbnails'] as $directory) {
            $this->assertSame($permissions[$directory], fileperms($public->path($directory)) & 07777);
        }
        $public->assertExists([$this->image->file_path, $this->image->thumbnail_path]);
    }

    public function test_restore_conflict_rolls_back_earlier_moves_without_overwriting_files(): void
    {
        $public = Storage::fake('public');
        $private = Storage::fake('private-posts');
        $this->image->update(['is_private' => true]);
        $private->put($this->image->file_path, 'original');
        $private->put($this->image->thumbnail_path, 'thumbnail');
        $public->put($this->image->thumbnail_path, 'existing file');

        $this->withToken(self::TOKEN)->patchJson('/api/admin/images/old-title', ['is_private' => false])
            ->assertServerError();

        $this->assertTrue($this->image->fresh()->is_private);
        $public->assertMissing($this->image->file_path);
        $this->assertSame('original', $private->get($this->image->file_path));
        $this->assertSame('thumbnail', $private->get($this->image->thumbnail_path));
        $this->assertSame('existing file', $public->get($this->image->thumbnail_path));
    }

    public function test_privacy_requires_authorization_and_a_boolean(): void
    {
        $endpoint = '/api/admin/images/old-title';
        $this->patchJson($endpoint, ['is_private' => true])->assertUnauthorized();
        $this->withToken(self::TOKEN)->patchJson($endpoint, ['is_private' => 'private'])
            ->assertUnprocessable()->assertJsonValidationErrors('is_private');
        $this->assertFalse($this->image->fresh()->is_private);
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
