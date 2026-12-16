<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->member = User::factory()->create(['username' => 'maker']);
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
            'user_id' => $this->member->id,
            ...$attributes,
        ])->save();

        return $image;
    }

    public function test_profile_pages_posts_twenty_at_a_time_with_infinite_scroll(): void
    {
        foreach (range(1, 23) as $i) {
            $this->makeImage("Post {$i}", ['created_at' => now()->subMinutes(100 - $i)]);
        }

        $html = $this->get('/users/maker')->assertOk()->getContent();

        $this->assertSame(20, substr_count($html, 'class="masonry-item"'));
        $this->assertStringContainsString('id="gallery-sentinel"', $html);
        $this->assertStringContainsString('<h1 class="profile-masthead-name">@maker</h1>', $html);

        $this->getJson('/users/maker?page=2', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJson(['offset' => 20, 'has_more' => false]);
    }

    public function test_profile_can_sort_by_views(): void
    {
        $this->makeImage('Quiet Post', ['views' => 3]);
        $this->makeImage('Popular Post', ['views' => 900, 'created_at' => now()->subYear()]);

        $this->get('/users/maker?sort=views')
            ->assertOk()
            ->assertSeeInOrder(['Popular Post', 'Quiet Post'])
            ->assertSee('Most viewed first');
    }

    public function test_figures_count_public_posts_and_views_only(): void
    {
        $this->makeImage('Public One', ['views' => 1200]);
        $this->makeImage('Private One', ['views' => 50, 'is_private' => true]);

        $this->get('/users/maker')
            ->assertSee('<span class="profile-masthead-figure-value" title="1,200">1.2K</span>', false);
    }

    public function test_banner_is_blurred_until_the_visitor_opts_in(): void
    {
        $this->member->forceFill(['banner_path' => 'banners/maker.webp'])->save();

        $this->get('/users/maker')->assertSee('profile-masthead-banner is-nsfw', false);

        $this->withUnencryptedCookies(['show_nsfw' => '1', 'nsfw_age_confirmed' => '1'])
            ->get('/users/maker')
            ->assertDontSee('profile-masthead-banner is-nsfw', false);

        $this->actingAs($this->member)->get('/users/maker')
            ->assertDontSee('profile-masthead-banner is-nsfw', false);
    }

    public function test_journal_list_splits_the_opening_heading_from_the_excerpt(): void
    {
        $journal = new \App\Models\Journal;
        $journal->forceFill([
            'user_id' => $this->member->id,
            'title' => 'Looking back',
            'body' => '<h2>A retrospective</h2><p>Some notes:</p><ul><li>Consistency</li><li>Tighter writing</li></ul>',
        ])->save();

        $this->get('/users/maker/journal')
            ->assertOk()
            ->assertSee('<p class="journal-entry-dek">A retrospective</p>', false)
            ->assertSee('Some notes: Consistency. Tighter writing.')
            ->assertDontSee('A retrospective Some notes')
            ->assertDontSee('journal-entry-edit', false);

        $this->actingAs($this->member)->get('/users/maker/journal')
            ->assertSee('journal-entry-edit', false)
            ->assertSee('New entry');
    }

    public function test_journal_entry_links_to_older_and_newer_entries(): void
    {
        $make = function (string $title, int $minutesAgo) {
            $journal = new \App\Models\Journal;
            $journal->forceFill(['user_id' => $this->member->id, 'title' => $title, 'body' => '<p>Body of '.$title.'</p>'])->save();
            $journal->forceFill(['created_at' => now()->subMinutes($minutesAgo), 'updated_at' => now()->subMinutes($minutesAgo)])->save();

            return $journal;
        };

        $first = $make('First entry', 30);
        $middle = $make('Middle entry', 20);
        $last = $make('Last entry', 10);

        $this->get(route('journals.show', $middle))
            ->assertOk()
            ->assertSee('<h1 class="journal-article-title" id="journal-title">Middle entry</h1>', false)
            ->assertSee('href="'.route('journals.show', $first).'" class="journal-pager-link journal-pager-link--older" rel="prev"', false)
            ->assertSee('href="'.route('journals.show', $last).'" class="journal-pager-link journal-pager-link--newer" rel="next"', false)
            ->assertSee('View profile')
            ->assertDontSee('journal-article-actions', false);

        $this->get(route('journals.show', $last))
            ->assertDontSee('journal-pager-link--newer', false)
            ->assertSee('3 journal entries');

        $this->actingAs($this->member)->get(route('journals.show', $last))
            ->assertSee('journal-article-actions', false);
    }
}
