<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Image;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BrowsePagesTest extends TestCase
{
    use RefreshDatabase;

    /** @param list<string> $tags */
    private function makeImage(string $title, array $tags, bool $published = true, array $attributes = []): void
    {
        $image = new Image;
        $image->forceFill([
            'title' => $title,
            'slug' => Str::slug($title),
            'file_path' => 'images/'.Str::slug($title).'.webp',
            'is_published' => $published,
            ...$attributes,
        ])->save();

        foreach ($tags as $name) {
            $image->tags()->attach(Tag::firstOrCreate(['name' => $name]));
        }
    }

    public function test_tags_are_grouped_by_letter_and_posts_are_counted_once(): void
    {
        $this->makeImage('One', ['comic', 'blonde', '3d']);
        $this->makeImage('Two', ['comic']);
        $this->makeImage('Draft', ['secret'], published: false);

        $this->get('/tags')
            ->assertOk()
            ->assertSeeInOrder(['id="tags-letter-other"', 'id="tags-letter-B"', 'id="tags-letter-C"'], false)
            ->assertDontSee('secret')
            ->assertViewHas('taggedPostTotal', 2);
    }

    public function test_most_used_view_ranks_tags_by_post_count(): void
    {
        $this->makeImage('One', ['comic', 'blonde']);
        $this->makeImage('Two', ['comic']);

        $this->get('/tags?sort=count')
            ->assertOk()
            ->assertSeeInOrder(['data-browse-name="comic"', 'data-browse-name="blonde"'], false);
    }

    public function test_artists_and_parodies_list_names_pictures_and_counts(): void
    {
        Artist::create(['name' => 'Zed'])->forceFill(['avatar_path' => 'artists/zed.webp'])->save();
        $this->makeImage('One', [], attributes: ['artist_name' => 'Zed', 'parody' => 'Some Game']);
        $this->makeImage('Two', [], attributes: ['artist_name' => 'Zed']);
        $this->makeImage('Three', [], attributes: ['artist_name' => 'amy']);

        $this->get('/artists')
            ->assertOk()
            ->assertSeeInOrder(['id="artists-letter-A"', 'amy', '1 post', 'id="artists-letter-Z"', 'artists/zed.webp', 'Zed', '2 posts'], false);
        $this->get('/artists?sort=count')
            ->assertOk()
            ->assertSeeInOrder(['data-browse-name="Zed"', 'data-browse-name="amy"'], false);
        $this->get('/parodies')
            ->assertOk()
            ->assertSeeInOrder(['id="parodies-letter-S"', 'Some Game', '1 post'], false);
    }

    public function test_pages_render_when_empty(): void
    {
        $this->get('/tags')->assertOk()->assertSee('No tags yet.');
        $this->get('/artists')->assertOk()->assertSee('No artists yet.');
        $this->get('/parodies')->assertOk()->assertSee('No parodies yet.');
    }
}
