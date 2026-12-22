<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteHeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_get_the_skip_link_search_hint_and_current_tab(): void
    {
        $html = $this->get(route('gallery.artists'))->assertOk()->getContent();

        $this->assertStringContainsString('<a href="#main-content" class="skip-link">Skip to content</a>', $html);
        $this->assertStringContainsString('id="main-content"', $html);
        $this->assertSame(1, substr_count($html, 'class="gallery-search-kbd"'), 'Only the wide-screen search shows the "/" hint.');
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('gallery.artists'), '#').'"\s+class="sort-tab active"\s+aria-current="page"#', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        $this->assertStringContainsString('aria-label="Switch to dark mode"', $html);
        $this->assertStringNotContainsString('data-account-menu', $html);
    }

    public function test_members_get_an_account_menu_without_admin_links(): void
    {
        $member = User::factory()->create(['username' => 'reader']);

        $html = $this->actingAs($member)->get(route('gallery.latest'))->assertOk()->getContent();

        $this->assertStringContainsString('aria-controls="site-account-menu"', $html);
        foreach ([route('users.show', $member), route('users.bookmarks', $member), route('users.likes', $member),
            route('users.journal', $member), route('users.stats', $member), route('profile.edit')] as $url) {
            $this->assertStringContainsString('href="'.$url.'" class="site-account', $html);
        }
        $this->assertStringContainsString('site-account-logout">Log out</button>', $html);
        $this->assertStringNotContainsString(route('users.drafts', $member), $html);
        $this->assertStringNotContainsString(route('users.missing-info', $member), $html);
        $this->assertStringNotContainsString(route('admin.dashboard'), $html);
        // The phone menu keeps its own profile link and Logout button.
        $this->assertStringContainsString('class="site-auth-logout"', $html);
    }

    public function test_admins_also_get_drafts_missing_info_and_the_dashboard(): void
    {
        $admin = User::factory()->create(['username' => 'boss', 'is_admin' => true]);

        $html = $this->actingAs($admin)->get(route('gallery.latest'))->assertOk()->getContent();

        $this->assertStringContainsString('href="'.route('users.drafts', $admin).'" class="site-account-item"', $html);
        $this->assertStringContainsString('href="'.route('users.missing-info', $admin).'" class="site-account-item"', $html);
        $this->assertStringContainsString('href="'.route('admin.dashboard').'" class="site-account-item"', $html);
    }
}
