<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\Journal;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $username, string $updatedAt = '2026-01-01 00:00:00', array $attributes = []): User
    {
        $user = User::factory()->create(['username' => $username]);
        $user->timestamps = false;
        $user->forceFill(['updated_at' => $updatedAt, ...$attributes])->save();

        return $user;
    }

    private function makeImage(string $title, array $attributes = []): Image
    {
        $image = new Image;
        $image->timestamps = false;
        $image->forceFill([
            'title' => $title,
            'slug' => Str::slug($title),
            'file_path' => 'images/'.Str::slug($title).'.webp',
            'is_published' => true,
            'created_at' => '2026-02-01 00:00:00',
            'updated_at' => '2026-02-01 00:00:00',
            ...$attributes,
        ])->save();

        return $image;
    }

    /** Fetches a sitemap, which also proves it is well-formed XML. */
    private function sitemap(string $path): SimpleXMLElement
    {
        $response = $this->get($path)->assertOk();
        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));

        return new SimpleXMLElement($response->getContent());
    }

    /** @return array<string, ?string> URL path => lastmod */
    private function entries(string $path): array
    {
        $entries = [];
        foreach ($this->sitemap($path)->children() as $entry) {
            $entries[(string) parse_url((string) $entry->loc, PHP_URL_PATH)] = (string) $entry->lastmod ?: null;
        }

        return $entries;
    }

    public function test_index_dates_each_sitemap_by_its_newest_entry(): void
    {
        $user = $this->makeUser('poster');
        $tagged = $this->makeImage('Tagged', ['artist_name' => 'Zed', 'updated_at' => '2026-03-01 00:00:00']);
        $tagged->tags()->attach(Tag::create(['name' => 'comic']));
        $this->makeImage('Newest', ['user_id' => $user->id, 'updated_at' => '2026-04-01 00:00:00']);
        $this->makeImage('Draft', ['is_published' => false, 'updated_at' => '2026-05-01 00:00:00']);

        $this->assertSame([
            '/sitemap-pages.xml' => null,
            '/sitemap-tags.xml' => '2026-03-01T00:00:00+00:00',
            '/sitemap-posts.xml' => '2026-04-01T00:00:00+00:00',
            '/sitemap-users.xml' => '2026-04-01T00:00:00+00:00',
            '/sitemap-journals.xml' => null,
            '/sitemap-artists.xml' => '2026-03-01T00:00:00+00:00',
            '/sitemap-parodies.xml' => null,
        ], $this->entries('/sitemap.xml'));
    }

    public function test_users_sitemap_lists_only_profiles_with_public_content(): void
    {
        $this->makeUser('empty');
        $this->makeImage('Hidden', ['user_id' => $this->makeUser('private')->id, 'is_private' => true]);
        $this->makeImage('Draft', ['user_id' => $this->makeUser('drafter')->id, 'is_published' => false]);
        $this->makeImage('Banned Post', ['user_id' => $this->makeUser('banned', attributes: ['is_banned' => true])->id]);
        $this->makeImage('Public', ['user_id' => $this->makeUser('poster')->id]);
        Journal::create(['user_id' => $this->makeUser('writer')->id, 'title' => 'Hi', 'body' => 'Text']);

        $this->assertSame(['/users/poster', '/users/writer'], array_keys($this->entries('/sitemap-users.xml')));
    }

    public function test_profile_date_is_the_latest_of_account_posts_and_journal(): void
    {
        $poster = $this->makeUser('poster');
        $this->makeImage('Public', ['user_id' => $poster->id, 'updated_at' => '2026-03-01 00:00:00']);
        $this->makeImage('Draft', ['user_id' => $poster->id, 'is_published' => false, 'updated_at' => '2026-06-01 00:00:00']);

        $edited = $this->makeUser('edited', '2026-07-01 00:00:00');
        $this->makeImage('Older', ['user_id' => $edited->id]);

        $journal = new Journal;
        $journal->timestamps = false;
        $journal->forceFill([
            'user_id' => $this->makeUser('writer')->id, 'title' => 'Hi', 'body' => 'Text',
            'created_at' => '2026-04-01 00:00:00', 'updated_at' => '2026-04-01 00:00:00',
        ])->save();

        $this->assertSame([
            '/users/edited' => '2026-07-01T00:00:00+00:00',
            '/users/poster' => '2026-03-01T00:00:00+00:00',
            '/users/writer' => '2026-04-01T00:00:00+00:00',
        ], $this->entries('/sitemap-users.xml'));
    }

    public function test_journal_entries_are_listed_unless_the_author_is_banned(): void
    {
        $entry = Journal::create(['user_id' => $this->makeUser('writer')->id, 'title' => 'Hi', 'body' => 'Text']);
        Journal::create(['user_id' => $this->makeUser('banned', attributes: ['is_banned' => true])->id, 'title' => 'No', 'body' => 'Text']);

        $expected = ["/journals/{$entry->id}" => $entry->updated_at->toAtomString()];
        $this->assertSame($expected, $this->entries('/sitemap-journals.xml'));
        $this->assertSame($entry->updated_at->toAtomString(), $this->entries('/sitemap.xml')['/sitemap-journals.xml']);

        $this->get("/journals/{$entry->id}")->assertOk()->assertSee('content="index, follow"', false);
    }

    public function test_playable_videos_are_described(): void
    {
        $this->makeImage('Cats & <Dogs>', [
            'slug' => 'clip', 'media_type' => 'video', 'video_status' => Image::VIDEO_READY,
            'video_path' => 'videos/clip.mp4', 'video_duration' => 60, 'is_nsfw' => true,
        ]);

        $entry = $this->sitemap('/sitemap-posts.xml')->url[0];
        $video = $entry->children('video', true)->video;

        $this->assertSame(url('/storage/images/cats-dogs.webp'), (string) $video->thumbnail_loc);
        $this->assertSame('Cats & <Dogs>', (string) $video->title);
        $this->assertNotSame('', (string) $video->description);
        $this->assertSame(url('/storage/videos/clip.mp4'), (string) $video->content_loc);
        $this->assertSame('60', (string) $video->duration);
        $this->assertSame('2026-02-01T00:00:00+00:00', (string) $video->publication_date);
        $this->assertSame('no', (string) $video->family_friendly);
    }

    public function test_images_and_unfinished_videos_have_no_video_entry(): void
    {
        $this->makeImage('Picture');
        $this->makeImage('Converting', ['media_type' => 'video', 'video_status' => Image::VIDEO_PROCESSING]);

        $this->get('/sitemap-posts.xml')->assertOk()->assertDontSee('<video:video>', false);
    }

    public function test_drafts_and_private_posts_stay_out_of_every_sitemap(): void
    {
        foreach (['Draft' => ['is_published' => false], 'Private' => ['is_private' => true]] as $title => $state) {
            $this->makeImage($title, ['artist_name' => "{$title} Artist", 'parody' => "{$title} Parody", ...$state])
                ->tags()->attach(Tag::create(['name' => "{$title} tag"]));
        }

        foreach (['posts', 'tags', 'artists', 'parodies'] as $name) {
            $this->assertSame([], $this->entries("/sitemap-{$name}.xml"), $name);
        }
    }

    public function test_robots_points_to_the_sitemap_index_and_pages_load(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'));

        foreach (array_keys($this->entries('/sitemap-pages.xml')) as $path) {
            $this->get($path ?: '/')->assertOk()->assertSee('content="index, follow"', false);
        }
    }
}
