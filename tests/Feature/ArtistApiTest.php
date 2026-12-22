<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtistApiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-admin-token';

    private Image $image;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.admin_api.token' => self::TOKEN]);

        Artist::create(['name' => 'XChange-Pill', 'patreon_url' => 'https://patreon.com/x']);

        $image = new Image;
        $image->forceFill([
            'title' => 'A post', 'slug' => 'a-post',
            'file_path' => 'images/a.webp', 'thumbnail_path' => 'images/thumbnails/a.webp',
            'width' => 800, 'height' => 1000, 'is_published' => true,
            'artist_name' => 'XChange-Pill',
            'user_id' => User::factory()->create(['username' => 'poster'])->id,
        ])->save();
        $this->image = $image;
    }

    public function test_show_returns_the_artist(): void
    {
        $this->withToken(self::TOKEN)->getJson('/api/admin/artists/XChange-Pill')
            ->assertOk()
            ->assertJson(['name' => 'XChange-Pill', 'patreon_url' => 'https://patreon.com/x', 'post_count' => 1, 'description' => null]);

        $this->withToken(self::TOKEN)->getJson('/api/admin/artists/Nobody')->assertNotFound();
    }

    public function test_description_is_saved_and_sanitized(): void
    {
        $this->withToken(self::TOKEN)->patchJson('/api/admin/artists/XChange-Pill', [
            'description' => '<p>Gender-swap comics.</p><script>alert(1)</script>',
        ])->assertOk()->assertJsonPath('description', '<p>Gender-swap comics.</p>');

        $artist = Artist::where('name', 'XChange-Pill')->first();
        $this->assertSame('<p>Gender-swap comics.</p>', $artist->description);
        $this->assertSame('https://patreon.com/x', $artist->patreon_url, 'fields not sent stay as they were');

        $this->withToken(self::TOKEN)->patchJson('/api/admin/artists/XChange-Pill', ['description' => '<p> </p>'])
            ->assertOk()->assertJsonPath('description', null);
    }

    public function test_rename_carries_posts_along(): void
    {
        $this->withToken(self::TOKEN)->patchJson('/api/admin/artists/XChange-Pill', ['name' => 'XChange Pill'])
            ->assertOk()->assertJsonPath('name', 'XChange Pill')->assertJsonPath('post_count', 1);

        $this->assertSame('XChange Pill', $this->image->fresh()->artist_name);
    }

    public function test_rename_to_an_existing_artist_is_refused(): void
    {
        Artist::create(['name' => 'Other']);

        $this->withToken(self::TOKEN)->patchJson('/api/admin/artists/XChange-Pill', ['name' => 'Other'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertSame('XChange-Pill', $this->image->fresh()->artist_name);
    }

    public function test_bad_link_is_refused_and_token_is_required(): void
    {
        $this->withToken(self::TOKEN)->patchJson('/api/admin/artists/XChange-Pill', ['patreon_url' => 'not a url'])
            ->assertUnprocessable()->assertJsonValidationErrors('patreon_url');

        $this->flushHeaders();
        $this->patchJson('/api/admin/artists/XChange-Pill', ['description' => 'x'])->assertUnauthorized();
    }

    public function test_unknown_artist_is_created(): void
    {
        $this->withToken(self::TOKEN)->patchJson('/api/admin/artists/Newcomer', ['description' => '<p>Hi</p>'])
            ->assertOk()->assertJsonPath('name', 'Newcomer');

        $this->assertDatabaseHas('artists', ['name' => 'Newcomer', 'description' => '<p>Hi</p>']);
    }

    public function test_x_and_pixiv_links_are_saved_and_shown(): void
    {
        $this->withToken(self::TOKEN)->patchJson('/api/admin/artists/XChange-Pill', [
            'x_url' => 'https://x.com/xchangepill',
            'pixiv_url' => 'https://www.pixiv.net/users/12345',
        ])->assertOk()
            ->assertJsonPath('x_url', 'https://x.com/xchangepill')
            ->assertJsonPath('pixiv_url', 'https://www.pixiv.net/users/12345');

        $this->withToken(self::TOKEN)->patchJson('/api/admin/artists/XChange-Pill', ['x_url' => 'nope'])
            ->assertUnprocessable()->assertJsonValidationErrors('x_url');

        $this->get(route('gallery.artist', 'XChange-Pill'))->assertOk()
            ->assertSee('href="https://x.com/xchangepill"', false)
            ->assertSee('href="https://www.pixiv.net/users/12345"', false);
    }

    public function test_subscribestar_link_is_saved_and_shown(): void
    {
        $this->withToken(self::TOKEN)->patchJson('/api/admin/artists/XChange-Pill', [
            'subscribestar_url' => 'https://subscribestar.adult/xchangepill',
        ])->assertOk()->assertJsonPath('subscribestar_url', 'https://subscribestar.adult/xchangepill');

        $this->withToken(self::TOKEN)->patchJson('/api/admin/artists/XChange-Pill', ['subscribestar_url' => 'nope'])
            ->assertUnprocessable()->assertJsonValidationErrors('subscribestar_url');

        $this->get(route('gallery.artist', 'XChange-Pill'))->assertOk()
            ->assertSee('href="https://subscribestar.adult/xchangepill"', false)
            ->assertSee('SubscribeStar')
            ->assertSee('src="'.asset('images/platforms/subscribestar.png').'?v=', false);
    }

    public function test_furaffinity_shows_the_paw_icon(): void
    {
        $this->withToken(self::TOKEN)->patchJson('/api/admin/artists/XChange-Pill', [
            'furaffinity_url' => 'https://www.furaffinity.net/user/xchangepill',
        ])->assertOk();

        $this->get(route('gallery.artist', 'XChange-Pill'))->assertOk()
            ->assertSee('href="https://www.furaffinity.net/user/xchangepill"', false)
            ->assertSee('platform-icon--mask platform-icon--furaffinity', false)
            ->assertSee("url('".asset('images/platforms/furaffinity.png').'?v=', false);
    }
}
