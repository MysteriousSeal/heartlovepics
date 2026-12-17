<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_and_create_account_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back.')->assertSee('data-password-toggle="password"', false);
        $this->get('/register')->assertOk()->assertSee('Join the collection.')->assertSee('register/check-username', false);
    }

    public function test_the_username_check_reports_taken_and_free_names(): void
    {
        User::factory()->create(['username' => 'taken_name']);

        $this->getJson('/register/check-username?username=taken_name')->assertOk()->assertJson(['available' => false]);
        $this->getJson('/register/check-username?username=fresh_name')->assertOk()->assertJson(['available' => true]);
        $this->getJson('/register/check-username?username=no spaces')->assertOk()->assertJson(['available' => false]);
    }

    public function test_a_failed_sign_in_shows_the_error_once(): void
    {
        $html = $this->from('/login')->followingRedirects()
            ->post('/login', ['username' => 'nobody', 'password' => 'wrong'])
            ->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'Invalid credentials.'));
    }
}
