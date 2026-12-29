<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateMediaTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('private-posts');
        $this->owner = User::factory()->create(['username' => 'owner', 'is_admin' => true]);
    }

    private function upload(bool $private): Image
    {
        $this->actingAs($this->owner)->postJson('/profile/upload', [
            'title' => 'Test comic', 'publish_action' => 'publish', 'is_private' => $private,
            'image' => UploadedFile::fake()->image('cover.jpg', 800, 640),
            'additional_images' => [UploadedFile::fake()->image('page.jpg', 800, 640)],
        ])->assertOk();

        return Image::firstOrFail();
    }

    public function test_private_switch_removes_public_files_and_republishing_restores_original_urls(): void
    {
        $image = $this->upload(false);
        $page = $image->additionalImages->first();
        $paths = [$image->file_path, $image->thumbnail_path, $page->file_path, $page->thumbnail_path];
        $original = [];
        foreach ($paths as $path) {
            $original[$path] = Storage::disk('public')->get($path);
            $this->assertNotEmpty($original[$path]);
        }

        $this->put(route('profile.images.update', $image), ['title' => $image->title, 'is_private' => 1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $image->refresh();
        $this->assertTrue($image->is_private);
        $this->assertSame("/private-media/{$image->id}/{$image->file_path}/view", $image->url);
        $this->assertSame($image->mediaUrl($page->file_path), $image->additionalImages->first()->url);
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
            $this->get('/storage/'.$path)->assertNotFound();
            $this->assertStringEndsWith('/view', $image->mediaUrl($path));
            $response = $this->get($image->mediaUrl($path))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, noarchive');
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        }

        $privateUrl = $image->url;
        $this->actingAsGuest()->get($privateUrl)->assertNotFound();
        $this->actingAs(User::factory()->create(['username' => 'other']))->get($privateUrl)->assertNotFound();
        $this->actingAs($this->owner)->put(route('profile.images.update', $image), ['title' => $image->title])
            ->assertRedirect()->assertSessionHasNoErrors();
        $image->refresh();
        $this->assertSame('/storage/'.$image->file_path, $image->url);
        $this->get($privateUrl)->assertNotFound();
        foreach ($paths as $path) {
            $this->assertSame($original[$path], Storage::disk('public')->get($path));
            Storage::disk('private-posts')->assertMissing($path);
        }
    }

    public function test_backfill_only_moves_existing_private_posts_and_is_repeatable(): void
    {
        $image = $this->upload(false);
        Image::whereKey($image->id)->update(['is_private' => true]);
        Storage::disk('public')->put('images/public.webp', 'public');
        $this->artisan('images:protect-private')->assertSuccessful();
        $this->artisan('images:protect-private')->assertSuccessful();
        $this->assertSame(['images/public.webp'], Storage::disk('public')->allFiles());
        $this->get($image->refresh()->url)->assertOk();
    }

    public function test_private_upload_and_thumbnail_regeneration_stay_off_public_disk(): void
    {
        $image = $this->upload(true);
        $this->artisan('images:generate-thumbnails')->assertSuccessful();
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->get($image->url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get($image->thumbnail_url)->assertOk();
        $this->get($image->additionalImages->first()->url)->assertOk();
        Storage::disk('private-posts')->put('images/other.webp', 'unrelated');
        $this->get($image->mediaUrl('images/other.webp'))->assertNotFound();
    }
}
