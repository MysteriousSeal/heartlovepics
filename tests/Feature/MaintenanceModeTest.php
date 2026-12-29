<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PublicStorageLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        // A stand-in for public/storage, so the real link is never touched.
        $this->dir = sys_get_temp_dir().'/maintenance-test-'.uniqid();
        File::ensureDirectoryExists("{$this->dir}/target/images");
        file_put_contents("{$this->dir}/target/images/a.webp", 'img');
        symlink("{$this->dir}/target", "{$this->dir}/link");
        $this->app->bind(PublicStorageLink::class, fn () => $this->storageLink());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    private function storageLink(): PublicStorageLink
    {
        return new PublicStorageLink("{$this->dir}/link", "{$this->dir}/target", "{$this->dir}/state");
    }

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

    public function test_uploaded_images_are_blocked_until_maintenance_ends(): void
    {
        config(['app.maintenance_mode' => true]);
        $this->get('/storage/images/a.webp')->assertStatus(503);
        $this->assertFalse(is_link("{$this->dir}/link"));
        $this->assertFileExists("{$this->dir}/target/images/a.webp");

        config(['app.maintenance_mode' => false]);
        $this->get('/')->assertOk();
        $this->assertTrue(is_link("{$this->dir}/link"));
        $this->assertFileExists("{$this->dir}/link/images/a.webp");
        $this->assertFileDoesNotExist("{$this->dir}/state");
    }

    public function test_a_real_folder_is_never_removed(): void
    {
        unlink("{$this->dir}/link");
        File::ensureDirectoryExists("{$this->dir}/link");
        file_put_contents("{$this->dir}/link/keep.webp", 'img');
        config(['app.maintenance_mode' => true]);

        $this->get('/')->assertStatus(503);
        $this->artisan('maintenance:sync')->expectsOutputToContain('real folder')->assertFailed();
        $this->assertFileExists("{$this->dir}/link/keep.webp");
    }

    public function test_the_sync_command_applies_the_switch(): void
    {
        config(['app.maintenance_mode' => true]);
        $this->artisan('maintenance:sync')->expectsOutputToContain('images are blocked')->assertSuccessful();
        $this->assertFalse(is_link("{$this->dir}/link"));

        config(['app.maintenance_mode' => false]);
        $this->artisan('maintenance:sync')->expectsOutputToContain('served normally')->assertSuccessful();
        $this->assertTrue(is_link("{$this->dir}/link"));
    }

    public function test_normal_requests_leave_the_link_alone(): void
    {
        $this->get('/')->assertOk();
        $this->assertTrue(is_link("{$this->dir}/link"));
        $this->assertFileDoesNotExist("{$this->dir}/state");
    }
}
