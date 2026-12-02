<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

/**
 * Google lets people untick the Drive permission on its consent screen. Without it every upload fails,
 * so the connection must be refused instead of saved.
 */
class GoogleConnectScopeTest extends TestCase
{
    use RefreshDatabase;

    private function connectWithScopes(array $approvedScopes): array
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $googleUser = (new GoogleUser)->map(['email' => 'photographer@example.com'])
            ->setToken('access-token')->setRefreshToken('refresh-token')->setExpiresIn(3600)
            ->setApprovedScopes($approvedScopes);
        Socialite::shouldReceive('driver->user')->andReturn($googleUser);

        return [$user, $this->actingAs($user)->get('/google/callback?code=abc')];
    }

    public function test_connection_without_drive_permission_is_refused(): void
    {
        [$user, $response] = $this->connectWithScopes(['openid', 'email', 'profile']);

        $response->assertRedirect(route('google.connect'))->assertSessionHas('error');
        $this->assertFalse($user->fresh()->isGoogleConnected());
    }

    public function test_connection_with_drive_permission_is_saved(): void
    {
        [$user, $response] = $this->connectWithScopes(['openid', 'email', 'https://www.googleapis.com/auth/drive']);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->isGoogleConnected());
    }
}
