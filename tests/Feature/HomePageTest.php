<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomePageTest extends TestCase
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

    public function test_homepage_has_one_h1_and_card_titles_are_h3(): void
    {
        $this->makeImage('First Post');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('Adult comics &amp; illustrated stories', $html);
        $this->assertStringContainsString('<h2 class="gallery-toolbar-title">Featured posts</h2>', $html);
        $this->assertStringContainsString('<h3 class="masonry-card-title line-clamp-2">First Post</h3>', $html);
    }

    public function test_adult_content_card_shows_until_the_visitor_opts_in(): void
    {
        $this->makeImage('First Post', ['is_nsfw' => true]);
        $gate = '/<aside class="home-intro-gate" data-nsfw-cta\s*(hidden)?\s*aria-labelledby/';

        $html = $this->get('/')->assertOk()->assertSee('Show adult content')->getContent();
        $this->assertMatchesRegularExpression($gate, $html);
        preg_match($gate, $html, $guest);
        $this->assertEmpty($guest[1] ?? '', 'The card is visible to visitors who have not opted in.');

        $html = $this->withUnencryptedCookies(['show_nsfw' => '1', 'nsfw_age_confirmed' => '1'])
            ->get('/')->assertOk()->getContent();
        preg_match($gate, $html, $optedIn);
        $this->assertSame('hidden', $optedIn[1] ?? '', 'The card is hidden once the visitor opted in.');
    }

    public function test_link_preview_image_is_never_nsfw(): void
    {
        $this->makeImage('Safe Post', ['created_at' => now()->subDay()]);
        $this->makeImage('Adult Post', ['is_nsfw' => true]);

        $html = $this->get('/')->assertOk()->getContent();

        preg_match('/<meta property="og:image" content="([^"]+)"/', $html, $match);
        $this->assertNotEmpty($match);
        $this->assertStringContainsString('safe-post', $match[1]);
    }

    public function test_featured_artists_are_listed_by_post_count_without_anonymous(): void
    {
        foreach (['Busy Artist', 'Quiet Artist', 'Anonymous'] as $name) {
            (new Artist)->forceFill(['name' => $name])->save();
        }
        $this->makeImage('One', ['artist_name' => 'Busy Artist']);
        $this->makeImage('Two', ['artist_name' => 'Busy Artist']);
        $this->makeImage('Three', ['artist_name' => 'Quiet Artist']);
        $this->makeImage('Four', ['artist_name' => 'Anonymous']);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                '<span class="home-artist-name">Busy Artist</span>',
                '2 posts',
                '<span class="home-artist-name">Quiet Artist</span>',
                '1 post',
            ], false)
            ->assertDontSee('<span class="home-artist-name">Anonymous</span>', false);
    }

    public function test_cards_always_show_views_likes_and_comments(): void
    {
        $this->makeImage('First Post', ['views' => 1234]);

        $this->get('/')
            ->assertOk()
            ->assertSee('masonry-card-stats', false)
            ->assertSee('1,234<span class="sr-only"> views</span>', false)
            ->assertSee('0<span class="sr-only"> likes</span>', false)
            ->assertSee('0<span class="sr-only"> comments</span>', false);
    }

    public function test_long_strips_are_cropped_in_the_grid(): void
    {
        $this->makeImage('Long Strip', ['width' => 800, 'height' => 3200]);

        $this->get('/')->assertOk()->assertSee('is-capped', false)->assertSee('data-ratio="1.5"', false);
    }

    public function test_wide_strips_get_room_for_the_caption(): void
    {
        $this->makeImage('Wide Strip', ['width' => 3000, 'height' => 600]);
        $this->makeImage('Normal Post', ['width' => 1000, 'height' => 900]);
        $this->makeImage('Landscape Post', ['width' => 1500, 'height' => 1000]);
        $this->makeImage('Wide Square', ['width' => 1400, 'height' => 1000]);

        $html = $this->get('/latest')->assertOk()->getContent();

        $this->assertSame(3, substr_count($html, 'is-wide'));
        $this->assertStringNotContainsString('masonry-card-backdrop', $html);
        // Column balancing counts the card's own shape, not the strip's.
        preg_match('/is-wide"\s*style="--card-ratio: ([\d.]+)"/', $html, $wide);
        $this->assertNotEmpty($wide);
        $this->assertStringContainsString('data-ratio="'.$wide[1].'"', $html);
        $this->assertGreaterThanOrEqual(0.75, (float) $wide[1]);
        $this->assertLessThanOrEqual(1.25, (float) $wide[1]);
        // Wide posts offer their full image to sharp screens; others don't.
        $this->assertStringContainsString('srcset="/storage/images/thumbnails/wide-strip.webp 600w, /storage/images/wide-strip.webp 3000w"', $html);
        $this->assertSame(3, substr_count($html, 'srcset='));
        $this->assertStringContainsString('data-natural-ratio="0.2"', $html);
        // Posts at least 3:2 may span two columns; squarer ones may not.
        $this->assertSame(1, substr_count($html, 'data-wide-ratio="0.2"'));
        $this->assertSame(1, substr_count($html, 'data-wide-ratio="0.6667"'));
        $this->assertSame(2, substr_count($html, 'data-wide-ratio'));
        // Same post, same height on the next load.
        $this->assertStringContainsString($wide[0], $this->get('/latest')->getContent());
        $this->assertStringContainsString('data-ratio="0.9"', $html);
        $this->assertStringContainsString('alt="Wide Strip"', $html);
    }

    public function test_other_gallery_pages_keep_their_own_h1_and_the_18_switch(): void
    {
        $this->makeImage('First Post');

        $html = $this->get('/views')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        // Same masthead as the homepage, but the feed title is the page's H1.
        $this->assertStringContainsString('<section class="home-masthead"', $html);
        $this->assertStringContainsString('<p class="home-masthead-title"', $html);
        $this->assertStringContainsString('<h1 class="gallery-toolbar-title">Most viewed images</h1>', $html);
        $this->assertStringContainsString('id="show-nsfw-toggle"', $html);
        $this->assertMatchesRegularExpression('/aria-current="page"\s*>Most viewed</', $html);
    }

    public function test_masthead_is_not_on_tag_or_later_pages(): void
    {
        $this->makeImage('First Post');

        $this->get('/random')->assertOk()->assertDontSee('<section class="home-masthead"', false);
    }

    public function test_post_total_leaves_out_private_posts(): void
    {
        $this->makeImage('Public Post');
        $this->makeImage('Private Post', ['is_private' => true]);

        $this->get('/')->assertOk()->assertViewHas('totalImages', 1);
    }

    public function test_homepage_stays_within_its_query_budget(): void
    {
        (new Artist)->forceFill(['name' => 'Busy Artist'])->save();
        foreach (range(1, 5) as $i) {
            $this->makeImage("Post {$i}", ['artist_name' => 'Busy Artist']);
        }
        $this->get('/')->assertOk()->assertSee('Busy Artist');

        // Second visit: masthead and footer come from the cache, top artists included.
        DB::enableQueryLog();
        $this->get('/')->assertOk()->assertSee('<span class="home-artist-name">Busy Artist</span>', false);

        $this->assertLessThanOrEqual(8, count(DB::getQueryLog()), collect(DB::getQueryLog())->pluck('query')->implode("\n"));
    }
}
