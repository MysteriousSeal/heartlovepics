<?php

namespace Tests\Feature;

use App\Console\Commands\ResetEngagement;
use App\Models\Image;
use App\Models\ImageLike;
use App\Models\ImageViewEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResetEngagementTest extends TestCase
{
    use RefreshDatabase;

    private function seedPosts(): void
    {
        foreach ([3, 10, 40, 250, 1200] as $views) {
            (new Image)->forceFill([
                'title' => "Post {$views}",
                'slug' => "post-{$views}",
                'file_path' => "images/{$views}.webp",
                'is_published' => true,
                'views' => $views,
                'updated_at' => '2026-01-01 00:00:00',
            ])->save();
        }
        $image = Image::where('slug', 'post-1200')->first();
        $member = User::factory()->create(['username' => 'fan']);
        ImageLike::create(['image_id' => $image->id, 'user_id' => $member->id]);
        ImageLike::create(['image_id' => $image->id, 'fingerprint' => hash('sha256', 'guest')]);
        ImageLike::create(['image_id' => $image->id, 'fingerprint' => 'cron-01abc']);
        ImageLike::create(['image_id' => $image->id, 'fingerprint' => 'cron-01abd']);
        ImageViewEvent::create(['image_id' => $image->id]);
    }

    public function test_preview_changes_nothing(): void
    {
        $this->seedPosts();

        $this->artisan('engagement:reset')->expectsOutputToContain('Preview only')->assertSuccessful();

        $this->assertSame([3, 10, 40, 250, 1200], Image::orderBy('id')->pluck('views')->all());
        $this->assertSame(4, ImageLike::count());
        $this->assertSame(1, ImageViewEvent::count());
    }

    public function test_force_scales_views_and_removes_only_cron_likes_and_history(): void
    {
        $this->seedPosts();
        Image::where('slug', 'post-250')->first()->delete();
        $updated = Image::withTrashed()->pluck('updated_at', 'id')->map->toIso8601String()->all();

        $this->artisan('engagement:reset --force')->assertSuccessful();

        $this->assertSame([3, 10, 36, 71, 100], Image::withTrashed()->orderBy('id')->pluck('views')->all());
        $this->assertSame($updated, Image::withTrashed()->pluck('updated_at', 'id')->map->toIso8601String()->all());
        $this->assertSame(2, ImageLike::count());
        $this->assertSame(0, ImageLike::where('fingerprint', 'like', 'cron-%')->count());
        $this->assertSame(0, ImageViewEvent::count());

        $this->artisan('engagement:reset --force')->assertSuccessful();
        $this->assertSame([3, 10, 36, 71, 100], Image::withTrashed()->orderBy('id')->pluck('views')->all());
    }

    public function test_scaling_never_adds_views_or_changes_the_order(): void
    {
        foreach ([50, 100, 101, 150, 5000, 1000000] as $most) {
            $previous = 0;
            foreach (range(0, min($most, 3000)) as $views) {
                $scaled = ResetEngagement::scale($views, $most);
                $this->assertTrue($scaled <= $views && $scaled <= 100 && $scaled >= $previous && $scaled >= min($views, 10), "{$views} of {$most} became {$scaled}");
                $previous = $scaled;
            }
            $this->assertSame(min($most, 100), ResetEngagement::scale($most, $most));
        }
    }
}
