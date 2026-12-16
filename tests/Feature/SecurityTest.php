<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOAD = '</script><script>alert(document.cookie)</script>';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['username' => 'owner']);
    }

    private function makeImage(array $attributes = []): Image
    {
        $image = new Image;
        $image->forceFill([
            'title' => 'Evil '.self::PAYLOAD,
            'slug' => 'evil-post',
            'file_path' => 'images/evil.webp',
            'thumbnail_path' => 'images/thumbnails/evil.webp',
            'width' => 800,
            'height' => 1000,
            'is_published' => true,
            'user_id' => $this->owner->id,
            'description' => '<p>'.e(self::PAYLOAD).'</p>',
            'alt_text' => self::PAYLOAD,
            ...$attributes,
        ])->save();

        return $image;
    }

    public function test_structured_data_cannot_break_out_of_its_script_tag(): void
    {
        $this->makeImage();

        foreach (['/images/evil-post', '/', '/users/owner'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertStringNotContainsString('<script>alert(document.cookie)', $html, "Injected script on {$url}");
        }
    }

    public function test_sign_in_is_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['username' => 'owner', 'password' => 'wrong-'.$attempt])->assertRedirect();
        }

        $this->post('/login', ['username' => 'owner', 'password' => 'wrong-again'])->assertStatus(429);
        // Same budget on the admin sign-in: no switching forms to get more tries.
        $this->post('/admin/login', ['username' => 'owner', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_admin_sign_in_is_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/admin/login', ['username' => 'boss', 'password' => 'wrong-'.$attempt]);
        }

        $this->post('/admin/login', ['username' => 'boss', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_changing_password_needs_the_current_one(): void
    {
        $this->owner->forceFill(['password' => 'old-password-123'])->save();

        $this->actingAs($this->owner)->put('/profile', [
            'username' => 'owner',
            'password' => 'Brand-new-pass-456',
            'password_confirmation' => 'Brand-new-pass-456',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($this->owner)->put('/profile', [
            'username' => 'owner',
            'current_password' => 'not-it',
            'password' => 'Brand-new-pass-456',
            'password_confirmation' => 'Brand-new-pass-456',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('old-password-123', $this->owner->fresh()->password));

        $this->actingAs($this->owner)->put('/profile', [
            'username' => 'owner',
            'current_password' => 'old-password-123',
            'password' => 'Brand-new-pass-456',
            'password_confirmation' => 'Brand-new-pass-456',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Brand-new-pass-456', $this->owner->fresh()->password));
    }

    public function test_upload_limit_spares_admins_and_allows_member_bursts(): void
    {
        $route = '/profile';
        $payload = ['username' => 'owner'];

        foreach (range(1, 10) as $i) {
            $this->actingAs($this->owner)->put($route, $payload)->assertRedirect();
        }
        $this->actingAs($this->owner)->put($route, $payload)->assertStatus(429);

        $admin = User::factory()->create(['username' => 'boss']);
        $admin->forceFill(['is_admin' => true])->save();

        foreach (range(1, 15) as $i) {
            $this->actingAs($admin)->put($route, ['username' => 'boss'])->assertRedirect();
        }
    }
}
