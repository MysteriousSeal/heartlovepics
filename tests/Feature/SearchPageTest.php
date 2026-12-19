<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Image;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SearchPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeImage(string $title, array $attributes = [], array $tags = []): void
    {
        $image = new Image;
        $image->forceFill([
            'title' => $title,
            'slug' => Str::slug($title),
            'file_path' => 'images/'.Str::slug($title).'.webp',
            'is_published' => true,
            ...$attributes,
        ])->save();

        foreach ($tags as $name) {
            $image->tags()->attach(Tag::firstOrCreate(['name' => $name]));
        }
    }

    public function test_results_header_links_matching_tags_artists_and_parodies(): void
    {
        $this->makeImage('Foxglove', ['artist_name' => 'FoxArt', 'parody' => 'Fox Saga'], ['red fox']);
        Artist::create(['name' => 'FoxArt'])->forceFill(['avatar_path' => 'artists/fox.webp'])->save();
        $this->makeImage('Hidden', ['artist_name' => 'SecretFox', 'is_published' => false], ['fox secret']);

        $this->get('/search?q=fox')
            ->assertOk()
            ->assertSee('“fox”')
            ->assertSee('Matching posts')
            ->assertSee(route('gallery.tag', 'red-fox'))
            ->assertSee(route('gallery.artist', 'FoxArt'))
            ->assertSee('artists/fox.webp')
            ->assertSee(route('gallery.parody', 'Fox Saga'))
            ->assertDontSee('SecretFox')
            ->assertDontSee('fox secret');
    }

    public function test_no_results_still_offers_matching_tags_and_drops_the_toolbar(): void
    {
        $this->makeImage('Untitled', [], ['red fox']);

        $this->get('/search?q=fox')
            ->assertOk()
            ->assertSee('Nothing found in post titles')
            ->assertSee(route('gallery.tag', 'red-fox'))
            ->assertDontSee('show-nsfw-toggle');
    }

    public function test_search_without_a_query_shows_the_form_and_latest_posts(): void
    {
        $this->makeImage('Foxglove');

        $this->get('/search')
            ->assertOk()
            ->assertSee('id="search-page-input"', false)
            ->assertSee('Latest posts')
            ->assertSee('Foxglove');
    }
}
