<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoogleTagManagerTest extends TestCase
{
    use RefreshDatabase;

    private const TAG = 'googletagmanager.com/gtm.js?id=GTM-5FNWM4FV';

    public function test_the_tag_loads_for_visitors_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/privacy')->assertOk()->assertSee(self::TAG, false);
    }

    public function test_the_tag_is_skipped_outside_production(): void
    {
        $this->get('/privacy')->assertOk()->assertDontSee('googletagmanager', false);
    }

    public function test_the_tag_is_skipped_for_admins(): void
    {
        $this->app['env'] = 'production';
        $admin = User::factory()->create(['is_admin' => true, 'username' => 'gtmadmin']);

        $this->actingAs($admin)->get('/privacy')->assertOk()->assertDontSee('googletagmanager', false);
    }

    public function test_an_empty_id_disables_the_tag(): void
    {
        $this->app['env'] = 'production';
        config(['services.google_tag_manager.id' => '']);

        $this->get('/privacy')->assertOk()->assertDontSee('googletagmanager', false);
    }
}
