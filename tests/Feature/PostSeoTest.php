<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostSeoTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-admin-token';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.admin_api.token' => self::TOKEN]);
        $this->owner = User::factory()->create(['username' => 'poster']);
    }

    /** @param  list<string>  $tags */
    private function makePost(string $title, array $tags = [], array $attributes = []): Image
    {
        $image = new Image;
        $image->forceFill([
            'title' => $title,
            'slug' => Str::slug($title),
            'file_path' => 'images/a.webp',
            'thumbnail_path' => 'images/thumbnails/a.webp',
            'width' => 800,
            'height' => 1000,
            'is_published' => true,
            'user_id' => $this->owner->id,
            ...$attributes,
        ])->save();

        foreach ($tags as $name) {
            $image->tags()->attach(Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]));
        }

        return $image;
    }

    public function test_title_names_the_kind_of_work_and_the_artist(): void
    {
        $artist = ['artist_name' => 'Someone'];
        $cases = [
            ['No costume', ['comic', 'transformation'], $artist, 'No costume: Transformation Comic by Someone'],
            ['Swap', ['comic', 'gender transformation', 'transformation'], $artist, 'Swap: Gender Transformation Comic by Someone'],
            ['Fox', ['illustration', 'pinup'], $artist, 'Fox: Pinup Illustration by Someone'],
            ['Alone', ['comic'], [], 'Alone: Comic'],
            ['Untagged', [], $artist, 'Untagged by Someone'],
            ['Bare', [], [], 'Bare'],
            ['What now?', ['comic'], $artist, 'What now? Comic by Someone'],
            ['Wetware: Network', ['comic'], $artist, 'Wetware: Network – Comic by Someone'],
            ['Fries (Vanilla)', ['comic'], $artist, 'Fries (Vanilla): Comic by Someone'],
            ['Clip', ['comic', 'transformation'], ['media_type' => 'video', ...$artist], 'Clip: Transformation Video by Someone'],
        ];

        foreach ($cases as [$title, $tags, $attributes, $expected]) {
            $this->assertSame($expected.' — HeartLovePics', $this->makePost($title, $tags, $attributes)->seoTitle());
        }
    }

    public function test_long_titles_lose_the_theme_first(): void
    {
        $tags = ['comic', 'gender transformation'];

        $this->assertSame(
            'A fairly long post title: Transformation Comic by Someone — HeartLovePics',
            $this->makePost('A fairly long post title', $tags, ['artist_name' => 'Someone'])->seoTitle(75),
        );
        $long = str_repeat('Long ', 14).'end';
        $this->assertSame("{$long}: Comic by Someone — HeartLovePics", $this->makePost($long, $tags, ['artist_name' => 'Someone'])->seoTitle());
    }

    public function test_page_uses_the_title_and_keeps_the_plain_heading(): void
    {
        $this->makePost('No costume', ['comic', 'transformation'], ['artist_name' => 'Someone']);

        $this->get('/images/no-costume')
            ->assertOk()
            ->assertSee('<title>No costume: Transformation Comic by Someone — HeartLovePics</title>', false)
            ->assertSee('<meta property="og:title" content="No costume: Transformation Comic by Someone — HeartLovePics">', false)
            ->assertSee('<h1>No costume</h1>', false);
    }

    public function test_meta_description_replaces_the_automatic_one_and_is_escaped(): void
    {
        $image = $this->makePost('Post', [], ['description' => '<p>The full story.</p>']);
        $this->get('/images/post')->assertSee('<meta name="description" content="The full story.">', false);

        $image->update(['meta_description' => 'Short "><script>alert(1)</script> pitch']);
        $this->get('/images/post')
            ->assertSee('<meta name="description" content="Short &quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt; pitch">', false)
            ->assertDontSee('<script>alert(1)', false)
            ->assertSee('The full story.');
    }

    public function test_api_reads_sets_and_clears_it(): void
    {
        $this->makePost('Post', [], ['description' => 'The full story.']);
        $this->withToken(self::TOKEN);

        $this->patchJson('/api/admin/images/post', ['meta_description' => "  A short\n pitch. "])
            ->assertOk()->assertJson(['meta_description' => 'A short pitch.', 'description' => 'The full story.']);
        $this->getJson('/api/admin/images/post')->assertOk()->assertJsonPath('meta_description', 'A short pitch.');

        // Other edits leave it alone.
        $this->patchJson('/api/admin/images/post', ['alt_text' => 'Alt'])->assertJson(['meta_description' => 'A short pitch.']);

        $this->patchJson('/api/admin/images/post', ['meta_description' => str_repeat('a', 161)])
            ->assertUnprocessable()->assertJsonValidationErrors('meta_description');
        $this->patchJson('/api/admin/images/post', ['meta_description' => ['x']])->assertUnprocessable();

        foreach ([null, '  '] as $blank) {
            $this->patchJson('/api/admin/images/post', ['meta_description' => 'Again'])->assertOk();
            $this->patchJson('/api/admin/images/post', ['meta_description' => $blank])
                ->assertOk()->assertJsonPath('meta_description', null);
        }
    }

    public function test_owner_and_admin_forms_save_it(): void
    {
        $image = $this->makePost('Post');
        $admin = User::factory()->create(['username' => 'boss']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($this->owner)->get(route('profile.images.edit', $image))
            ->assertOk()->assertSee('name="meta_description"', false);
        $this->actingAs($this->owner)
            ->put(route('profile.images.update', $image), ['title' => 'Post', 'meta_description' => 'From the owner'])
            ->assertSessionHasNoErrors();
        $this->assertSame('From the owner', $image->fresh()->meta_description);

        $this->actingAs($admin)
            ->put(route('admin.images.update', $image->fresh()), ['title' => 'Post', 'is_published' => 1, 'meta_description' => 'From the admin'])
            ->assertSessionHasNoErrors();
        $this->assertSame('From the admin', $image->fresh()->meta_description);
    }
}
