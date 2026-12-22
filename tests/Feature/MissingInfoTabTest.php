<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MissingInfoTabTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['username' => 'boss']);
        $this->admin->forceFill(['is_admin' => true])->save();
        $this->member = User::factory()->create(['username' => 'member']);
    }

    private function makeImage(string $title, array $attributes = [], bool $tagged = true): Image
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
            'user_id' => $this->member->id,
            'description' => 'A description.',
            'alt_text' => 'Alt text.',
            'meta_description' => 'Meta description.',
            ...$attributes,
        ])->save();

        if ($tagged) {
            $image->tags()->attach(Tag::firstOrCreate(['slug' => 'comic'], ['name' => 'comic']));
        }

        return $image;
    }

    public function test_admin_sees_posts_missing_description_alt_text_or_tags(): void
    {
        $this->makeImage('Complete Post');
        $noDescription = $this->makeImage('No Description Post', ['description' => null]);
        $this->makeImage('Blank Alt Post', ['alt_text' => '   ']);
        $this->makeImage('Untagged Post', [], tagged: false);
        $this->makeImage('Draft Without Alt', ['alt_text' => null, 'is_published' => false]);

        $response = $this->actingAs($this->admin)->get('/users/boss/missing-info');

        $response->assertOk()
            ->assertSee('No Description Post')
            ->assertSee("<td class=\"missing-info-id\">{$noDescription->id}</td>", false)
            ->assertSee('Blank Alt Post')
            ->assertSee('Untagged Post')
            ->assertSee('Draft Without Alt')
            ->assertDontSee('Complete Post')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->actingAs($this->admin)->get('/users/boss/missing-info?missing=alt')
            ->assertOk()
            ->assertSee('Blank Alt Post')
            ->assertSee('Draft Without Alt')
            ->assertDontSee('No Description Post')
            ->assertDontSee('Untagged Post');

        $this->actingAs($this->admin)->get('/users/boss/missing-info?missing=tags')
            ->assertSee('Untagged Post')
            ->assertDontSee('Blank Alt Post');
    }

    public function test_posts_without_a_meta_description_have_their_own_filter(): void
    {
        $this->makeImage('Complete Post');
        $this->makeImage('Blank Alt Post', ['alt_text' => null]);
        $this->makeImage('No Meta Post', ['meta_description' => null]);
        $this->actingAs($this->admin);

        $this->get('/users/boss/missing-info')
            ->assertSee('No Meta Post')
            ->assertSee('<li class="missing-info-gap">No meta description</li>', false)
            ->assertDontSee('Complete Post')
            ->assertViewHas('gapCounts', ['all' => 2, 'description' => 0, 'meta' => 1, 'alt' => 1, 'tags' => 0]);

        $this->get('/users/boss/missing-info?missing=meta')
            ->assertSee('No Meta Post')
            ->assertDontSee('Blank Alt Post');
    }

    public function test_tab_shows_only_for_an_admin_on_their_own_profile(): void
    {
        // The profile tab, not the admin's own account menu in the header.
        $tab = fn (string $username) => 'href="'.route('users.missing-info', $username).'"
                class="user-profile-tab';

        $this->actingAs($this->admin)->get('/users/boss')->assertSee($tab('boss'), false);
        $this->actingAs($this->admin)->get('/users/member')->assertDontSee(route('users.missing-info', 'member'), false);
        $this->actingAs($this->member)->get('/users/member')->assertDontSee('Missing info');
    }

    public function test_page_is_forbidden_to_everyone_else(): void
    {
        $this->get('/users/boss/missing-info')->assertRedirect('/login');
        $this->actingAs($this->member)->get('/users/member/missing-info')->assertForbidden();
        $this->actingAs($this->member)->get('/users/boss/missing-info')->assertForbidden();
        $this->actingAs($this->admin)->get('/users/member/missing-info')->assertForbidden();
    }

    public function test_long_lists_use_the_site_pagination_and_keep_the_filter(): void
    {
        foreach (range(1, 51) as $i) {
            $this->makeImage("Blank Alt {$i}", ['alt_text' => null]);
        }

        $this->actingAs($this->admin)->get('/users/boss/missing-info?missing=alt')
            ->assertOk()
            ->assertSee('class="gallery-pagination"', false)
            ->assertSee('missing=alt&amp;page=2', false);

        $this->actingAs($this->admin)->get('/users/boss/missing-info?missing=alt&page=2')
            ->assertOk()
            ->assertSee('aria-current="page">2</span>', false);
    }
}
