<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Image;
use App\Models\ImageViewEvent;
use App\Models\User;
use App\Support\DailyChart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StatsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 12:00:00');
        $this->member = User::factory()->create(['username' => 'maker']);
    }

    private function makeImage(string $title, array $attributes = []): Image
    {
        $image = new Image;
        $image->forceFill([
            'title' => $title,
            'slug' => Str::slug($title),
            'file_path' => 'images/'.Str::slug($title).'.webp',
            'is_published' => true,
            'user_id' => $this->member->id,
            ...$attributes,
        ])->save();

        return $image;
    }

    public function test_only_the_owner_can_open_it(): void
    {
        $this->get('/users/maker/stats')->assertRedirect();
        $this->actingAs(User::factory()->create(['username' => 'other']))->get('/users/maker/stats')->assertForbidden();
        $this->actingAs($this->member)->get('/users/maker/stats')->assertOk();
    }

    public function test_shows_daily_numbers_and_the_best_day(): void
    {
        $image = $this->makeImage('Hit', ['views' => 5]);
        $this->makeImage('Draft', ['is_published' => false]);
        foreach ([0, 2, 2, 2, 40] as $daysAgo) {
            ImageViewEvent::query()->insert(['image_id' => $image->id, 'created_at' => now()->subDays($daysAgo), 'updated_at' => now()]);
        }

        $this->actingAs($this->member)->get('/users/maker/stats')->assertOk()
            ->assertSee('May 17 – Jun 15')
            ->assertSee('Best day: Jun 13, 3 views')
            ->assertSee('Show views per day, 4 in total')
            ->assertSee('Show posts per day, 1 in total')
            ->assertSee('No new likes in the last 30 days.');
    }

    public function test_lists_the_five_most_viewed_published_posts(): void
    {
        foreach (range(1, 6) as $i) {
            $this->makeImage("Post {$i}", ['views' => $i * 10]);
        }
        $this->makeImage('Secret Draft', ['views' => 999, 'is_published' => false]);
        $this->makeImage('Never Seen');
        $other = User::factory()->create(['username' => 'other']);
        $this->makeImage('Not Mine', ['views' => 999, 'user_id' => $other->id]);
        Comment::create(['image_id' => Image::where('title', 'Post 6')->value('id'), 'author_name' => 'Guest', 'body' => 'Hi']);

        $response = $this->actingAs($this->member)->get('/users/maker/stats')->assertOk()->assertSee('0 likes · 1 comment')
            ->assertSee('0.1 per post');

        $this->assertSame(['Post 6', 'Post 5', 'Post 4', 'Post 3', 'Post 2'], $response->viewData('topPosts')->pluck('title')->all());
    }

    public function test_nsfw_thumbnails_follow_the_18_plus_setting(): void
    {
        $this->makeImage('Spicy', ['views' => 3, 'is_nsfw' => true]);

        $this->actingAs($this->member)->get('/users/maker/stats')->assertSee('stats-top-thumb is-blurred', false);
        $this->withUnencryptedCookies(['show_nsfw' => '1', 'nsfw_age_confirmed' => '1'])
            ->get('/users/maker/stats')->assertDontSee('is-blurred', false);
    }

    public function test_works_for_a_member_with_no_posts(): void
    {
        $this->actingAs($this->member)->get('/users/maker/stats')->assertOk()
            ->assertSee('Your published posts will show up here')
            ->assertSee('– per post');
    }

    public function test_chart_axis_rounds_up_to_an_even_number(): void
    {
        foreach ([0 => 2, 1 => 2, 3 => 4, 9 => 10, 10 => 10, 11 => 20, 61 => 80, 1001 => 2000] as $best => $axisMax) {
            $this->assertSame($axisMax, (new DailyChart([$best], ['Jun 15']))->axisMax);
        }
    }
}
