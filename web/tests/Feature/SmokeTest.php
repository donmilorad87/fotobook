<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke tests: the pages and API endpoints a deploy must never break.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_health_endpoint_is_up(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_register_page_renders(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_user_without_google_is_sent_to_connect_google(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('google.connect'));
    }

    public function test_unknown_public_gallery_is_not_found(): void
    {
        $this->get('/gallery/does-not-exist')->assertNotFound();
    }

    public function test_api_login_validates_input(): void
    {
        $this->postJson('/api/auth/login', [])->assertUnprocessable();
    }

    public function test_api_login_rejects_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertUnauthorized();
    }

    public function test_api_login_requires_google_connection(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden();
    }

    public function test_api_rejects_requests_without_token(): void
    {
        $this->getJson('/api/galleries')->assertUnauthorized();
    }

    public function test_api_rejects_unknown_token(): void
    {
        $this->withToken('not-a-real-token')->getJson('/api/orders')->assertUnauthorized();
    }
}
