<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\ImageViewEvent;
use App\Services\FeaturedFeedService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FeaturedFeedTest extends TestCase
{
    use RefreshDatabase;

    private function makeImage(string $title, array $attributes = []): Image
    {
        $image = new Image;
        $image->forceFill([
            'title' => $title,
            'slug' => Str::slug($title),
            'file_path' => 'images/'.Str::slug($title).'.webp',
            'is_published' => true,
            ...$attributes,
        ])->save();

        return $image;
    }

    private function makeImages(string $artist, int $count, array $attributes = []): void
    {
        foreach (range(1, $count) as $i) {
            $this->makeImage("{$artist} {$i}", ['artist_name' => $artist, ...$attributes]);
        }
    }

    /** @return list<int> */
    private function order(): array
    {
        return app(FeaturedFeedService::class)->orderedIds();
    }

    public function test_one_artists_batch_does_not_fill_the_first_page(): void
    {
        foreach (range(1, 12) as $i) {
            $this->makeImages("Artist {$i}", 3, ['created_at' => now()->subYear()]);
        }
        $this->makeImages('Batch', 40);

        $artists = $this->get('/')->assertOk()->viewData('images')->pluck('artist_name');

        $this->assertCount(20, $artists);
        $this->assertLessThanOrEqual(2, $artists->countBy()->max());
    }

    public function test_every_public_post_appears_exactly_once_across_pages(): void
    {
        $this->makeImages('Big', 35);
        $this->makeImages('Small', 10);
        $this->makeImage('Draft', ['is_published' => false]);
        $this->makeImage('Private', ['is_private' => true]);

        $seen = collect([1, 2, 3])->flatMap(fn ($page) => $this->get("/?page={$page}")->assertOk()->viewData('images')->pluck('id'));

        $this->assertCount(45, $seen);
        $this->assertEqualsCanonicalizing(Image::query()->publiclyVisible()->pluck('id')->all(), $seen->all());
        $this->get('/?page=4')->assertNotFound();
    }

    public function test_order_holds_for_the_day_and_changes_the_next(): void
    {
        $this->travelTo('2026-06-01 08:00:00');
        $this->makeImages('Solo', 30);
        $today = $this->order();

        $hidden = Image::find($today[0]);
        $hidden->update(['is_private' => true]);
        $new = $this->makeImage('Brand New');
        $this->travelTo('2026-06-01 20:00:00');
        $this->assertSame([...array_slice($today, 1), $new->id], $this->order());

        $this->travelTo('2026-06-02 08:00:00');
        $this->assertNotSame([...array_slice($today, 1), $new->id], $this->order());
    }

    public function test_recently_viewed_posts_rank_above_quiet_ones(): void
    {
        $this->makeImages('Quiet', 20, ['created_at' => now()->subYear()]);
        $popular = $this->makeImage('Popular', ['artist_name' => 'Hit', 'created_at' => now()->subYear()]);
        foreach (range(1, 50) as $i) {
            ImageViewEvent::create(['image_id' => $popular->id]);
        }

        $this->assertSame($popular->id, $this->order()[0]);
    }

    public function test_latest_has_its_own_page_and_tabs_link_both(): void
    {
        $this->makeImage('Older', ['created_at' => now()->subDay()]);
        $this->makeImage('Newer');

        $html = $this->get('/latest')->assertOk()
            ->assertSee('<h1 class="gallery-toolbar-title">Latest posts</h1>', false)
            ->assertSee('rel="canonical" href="'.url('/latest').'"', false)
            ->assertSee('content="index, follow"', false)
            ->getContent();
        $this->assertLessThan(strpos($html, '>Older</'), strpos($html, '>Newer</'));

        $this->get('/')->assertOk()
            ->assertSee('Featured posts')
            ->assertSee('href="'.route('gallery.latest').'"', false);
    }

    public function test_only_the_first_featured_page_is_indexable(): void
    {
        $this->makeImages('Solo', 21);

        $this->get('/')->assertSee('content="index, follow"', false);
        $this->get('/?page=2')->assertOk()->assertSee('content="noindex, follow"', false);
    }

    public function test_infinite_scroll_returns_the_next_featured_page(): void
    {
        $this->makeImages('Solo', 21);
        $last = Image::find($this->order()[20]);

        $json = $this->getJson('/?page=2')->assertOk()->assertJson(['has_more' => false, 'offset' => 20])->json();
        $this->assertStringContainsString(">{$last->title}</h3>", $json['html']);
    }

    public function test_homepage_works_with_no_posts(): void
    {
        $this->get('/')->assertOk()->assertSee('No images to display yet.');
        $this->get('/latest')->assertOk();
    }
}
