<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Image;
use App\Models\ImageViewEvent;
use App\Models\User;
use App\Support\TrendChart;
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
            ImageViewEvent::query()->insert(['image_id' => $image->id, 'is_bot' => false, 'created_at' => now()->subDays($daysAgo), 'updated_at' => now()]);
        }

        $this->actingAs($this->member)->get('/users/maker/stats')->assertOk()
            ->assertSee('May 17 – Jun 15')
            ->assertSee('Best day: Jun 13, 3 views')
            ->assertSee('Show views per day, 4 in total')
            ->assertSee('Show posts per day, 1 in total')
            ->assertSee('No new likes in the last 30 days.');
    }

    public function test_ranges_change_the_period_and_the_year_uses_months(): void
    {
        $image = $this->makeImage('Hit', ['created_at' => '2025-07-01 00:00:00']);
        $this->makeImage('Too Old', ['created_at' => '2025-06-30 23:59:59']);
        foreach (['2026-06-15', '2026-06-09', '2026-06-08', '2026-03-18', '2026-03-17'] as $day) {
            ImageViewEvent::query()->insert(['image_id' => $image->id, 'is_bot' => false, 'created_at' => "{$day} 10:00:00"]);
        }
        $this->actingAs($this->member);

        $this->assertSame([2, 7], $this->viewsIn('?range=7'));
        $this->assertSame([3, 30], $this->viewsIn(''));
        $this->assertSame([3, 30], $this->viewsIn('?range=9999'));
        $this->assertSame([4, 90], $this->viewsIn('?range=90'));
        $this->assertSame([5, 12], $this->viewsIn('?range=year'));

        $year = $this->get('/users/maker/stats?range=year&metric=posts')
            ->assertSee('Last 12 months')->assertSee('Jul 2025 – Jun 2026')
            ->assertSee('Best month: Jun 2026, 3 views')
            ->assertSee('Show posts per month, 1 in total')
            ->assertSee('Views per month are only known from Mar 17, 2026.')
            ->assertSee('range=7&amp;metric=posts#trend', false);
        $this->assertMatchesRegularExpression('/id="stats-metric-posts"[^>]*checked/', $year->getContent());

        $this->get('/users/maker/stats?range=7')->assertDontSee('only known from');
        $this->get('/users/maker/stats?range[]=7&metric[]=x')->assertOk();
    }

    public function test_today_shows_hours_and_matches_todays_bar(): void
    {
        $image = $this->makeImage('Hit');
        foreach (['2026-06-15 00:00:00', '2026-06-15 09:05:00', '2026-06-15 09:59:59', '2026-06-14 23:59:59'] as $time) {
            ImageViewEvent::query()->insert(['image_id' => $image->id, 'is_bot' => false, 'created_at' => $time]);
        }
        $this->actingAs($this->member);

        $response = $this->get('/users/maker/stats?range=today')->assertOk()
            ->assertSee('Jun 15 · hours are in UTC')
            ->assertSee('Best hour: 09:00, 2 views')
            ->assertSee('Show views per hour, 3 in total')
            ->assertSee('Hourly numbers')
            ->assertSee('No new likes today.')
            // It is 12:00: later hours are drawn empty and left out of the table.
            ->assertSee('<th scope="row">12:00</th>', false)
            ->assertDontSee('<th scope="row">13:00</th>', false);

        $views = $response->viewData('trend')['views'];
        $this->assertCount(24, $views);
        $this->assertSame([0 => 1, 9 => 2], array_filter($views));

        $week = $this->get('/users/maker/stats?range=7')->viewData('trend')['views'];
        $this->assertSame(array_sum($views), end($week));
    }

    /** @return array{int, int} total views, number of columns */
    private function viewsIn(string $query): array
    {
        $views = $this->get("/users/maker/stats{$query}")->assertOk()->viewData('trend')['views'];

        return [array_sum($views), count($views)];
    }

    public function test_view_history_is_kept_long_enough_for_the_year(): void
    {
        $image = $this->makeImage('Hit');
        foreach (['2025-07-01', '2025-01-01'] as $day) {
            ImageViewEvent::query()->insert(['image_id' => $image->id, 'is_bot' => false, 'created_at' => "{$day} 10:00:00"]);
        }

        $this->artisan('view-events:prune')->assertSuccessful();

        $this->assertSame(['2025-07-01'], ImageViewEvent::pluck('created_at')->map->toDateString()->all());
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

    public function test_lists_the_top_posts_of_the_chosen_range(): void
    {
        $old = $this->makeImage('Old Favorite', ['views' => 500]);
        $fresh = $this->makeImage('Fresh Hit', ['views' => 3]);
        $draft = $this->makeImage('Secret Draft', ['is_published' => false]);
        $view = fn (Image $image, $at, ?bool $bot = false) => ImageViewEvent::query()->insert(['image_id' => $image->id, 'is_bot' => $bot, 'created_at' => $at]);
        $view($old, now()->subDays(20));
        $view($old, now()->subDays(20));
        $view($old, now()->subDays(20));
        $view($fresh, now()->subHour());
        $view($fresh, now()->subHour(), true);
        $view($draft, now()->subHour());
        Comment::create(['image_id' => $fresh->id, 'author_name' => 'Guest', 'body' => 'Hi']);
        foreach (range(1, 11) as $i) {
            $view($this->makeImage("Filler {$i}"), now()->subDays(40));
        }

        $this->actingAs($this->member);
        $today = $this->get('/users/maker/stats?range=today')->assertOk()
            ->assertSee('Top 10 posts today')
            ->assertSee('1 from people · 1 from bots · 0 likes · 1 comment');
        $this->assertSame(['Fresh Hit'], $today->viewData('periodPosts')->pluck('title')->all());

        $month = $this->get('/users/maker/stats?range=30')->viewData('periodPosts');
        $this->assertSame(['Old Favorite', 'Fresh Hit'], $month->pluck('title')->all());
        $this->assertSame(3, $month->first()->period_views_count);

        $this->assertCount(10, $this->get('/users/maker/stats?range=year')->viewData('periodPosts'));
        $this->get('/users/maker/stats?range=7')->assertSee('Top 10 posts in the last 7 days');
    }

    public function test_top_posts_of_the_range_can_be_empty(): void
    {
        $this->actingAs($this->member)->get('/users/maker/stats?range=today')->assertOk()
            ->assertSee('None of your posts were viewed today.');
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

    public function test_views_are_split_between_people_and_bots(): void
    {
        $image = $this->makeImage('Hit');
        $browser = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

        $this->withHeader('User-Agent', $browser)->get('/images/hit')->assertOk();
        $this->withHeader('User-Agent', $browser)->get('/images/hit')->assertOk();
        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; AhrefsBot/7.0; +http://ahrefs.com/robot/)')->get('/images/hit')->assertOk();
        $this->withHeader('User-Agent', '')->get('/images/hit')->assertOk();
        // Added by the engagement commands: no browser details.
        ImageViewEvent::query()->insert(['image_id' => $image->id, 'created_at' => now()]);

        $this->assertSame([0 => 2, 1 => 2], ImageViewEvent::query()->whereNotNull('is_bot')
            ->selectRaw('is_bot, count(*) as total')->groupBy('is_bot')->pluck('total', 'is_bot')->map(fn ($n) => (int) $n)->all());

        $response = $this->actingAs($this->member)->get('/users/maker/stats?metric=bot_views')->assertOk()
            // Views include bots, stacked in each bar; the old Bot views tab falls back to Views.
            ->assertSee('id="stats-metric-views" value="views" class="stats-metric-input sr-only" aria-label="Show views per day, 4 in total" checked', false)
            ->assertDontSee('stats-metric-bot_views', false)
            ->assertSee('2 people · 2 bots')
            ->assertSee('<span class="stats-chart-part is-bots" style="flex-grow: 2"></span>', false)
            ->assertSee('<span class="stats-chart-part is-people" style="flex-grow: 2"></span>', false)
            ->assertSee('1 other view in the last 30 days was recorded without browser details and isn’t counted here.')
            ->assertSee('2 from people · 2 from bots')
            ->assertSee('<th scope="col">People</th>', false)
            ->assertSee('0 comments · 2 from people · 2 from bots');

        $this->assertSame(2, array_sum($response->viewData('trend')['views']));
        $this->assertSame(2, array_sum($response->viewData('trend')['bot_views']));
        $this->assertSame(1, $response->viewData('trend')['unknown_views']);
    }

    public function test_older_views_are_classified_from_the_visit_log(): void
    {
        $hit = $this->makeImage('Hit');
        $other = $this->makeImage('Other');
        $browser = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';
        $visit = fn (string $path, ?string $agent, string $at) => \DB::table('site_visits')->insert(['path' => $path, 'user_agent' => $agent, 'created_at' => $at]);
        $view = fn (Image $image, string $at, ?bool $isBot = null) => ImageViewEvent::query()->insertGetId(['image_id' => $image->id, 'is_bot' => $isBot, 'created_at' => $at]);

        $visit('/images/hit', $browser, '2026-06-01 10:00:00');
        $person = $view($hit, '2026-06-01 10:00:01');
        $visit('/images/hit', 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)', '2026-06-01 10:00:00');
        $bot = $view($hit, '2026-06-01 10:00:01');
        $visit('/images/hit', null, '2026-06-02 08:00:00');
        $noAgent = $view($hit, '2026-06-02 08:00:00');
        // A visit to another post, and a view long after any visit: no match.
        $visit('/images/other', $browser, '2026-06-03 09:00:00');
        $seeded = $view($hit, '2026-06-03 09:00:00');
        $late = $view($other, '2026-06-03 09:05:00');
        // Already known views are left alone.
        $known = $view($other, '2026-06-03 09:00:01', true);

        $this->artisan('view-events:classify')
            ->expectsOutput('Checked 5 unknown view(s): 1 from people, 2 from bots, 2 left unknown.')
            ->assertSuccessful();

        $flags = ImageViewEvent::query()->pluck('is_bot', 'id')->map(fn ($flag) => $flag === null ? null : (bool) $flag);
        $this->assertFalse($flags[$person]);
        $this->assertTrue($flags[$bot]);
        $this->assertTrue($flags[$noAgent]);
        $this->assertNull($flags[$seeded]);
        $this->assertNull($flags[$late]);
        $this->assertTrue($flags[$known]);

        $this->artisan('view-events:classify')
            ->expectsOutput('Checked 2 unknown view(s): 0 from people, 0 from bots, 2 left unknown.');
    }

    public function test_chart_axis_rounds_up_to_an_even_number(): void
    {
        foreach ([0 => 2, 1 => 2, 3 => 4, 9 => 10, 10 => 10, 11 => 20, 61 => 80, 1001 => 2000] as $best => $axisMax) {
            $this->assertSame($axisMax, (new TrendChart([$best], ['Jun 15']))->axisMax);
        }
    }
}
