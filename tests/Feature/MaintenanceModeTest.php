<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_site_works_normally_when_off(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_blocks_everyone_when_on(): void
    {
        config(['app.maintenance_mode' => true, 'app.maintenance_message' => 'Moving servers tonight.']);
        $admin = User::factory()->create(['username' => 'boss', 'is_admin' => true]);

        $this->get('/')->assertStatus(503)
            ->assertHeader('Retry-After', '3600')
            ->assertSee("We're down for maintenance", false)
            ->assertSee('Moving servers tonight.');
        $this->get('/admin')->assertStatus(503);
        $this->get('/up')->assertStatus(503);
        $this->post('/login', ['email' => 'x', 'password' => 'y'])->assertStatus(503);
        $this->actingAs($admin)->get('/admin')->assertStatus(503);
        $this->actingAs($admin)->get('/users/boss/stats')->assertStatus(503);
        $this->getJson('/api/admin/journals')->assertStatus(503)
            ->assertJson(['message' => 'HeartLovePics is down for maintenance.']);
    }

    public function test_no_visits_are_recorded_while_blocked(): void
    {
        config(['app.maintenance_mode' => true]);

        $this->get('/')->assertStatus(503)->assertDontSee('class="message"', false);
        $this->assertDatabaseCount('site_visits', 0);
    }
}
