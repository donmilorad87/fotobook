<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Forms are posted without a session token here; CSRF itself is framework behaviour.
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function verificationUrl(User $user, ?string $email = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($email ?? $user->email),
        ]);
    }

    public function test_registration_sends_a_verification_email_and_asks_to_verify(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'New Photographer',
            'email' => 'new@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'gdpr_terms' => '1',
            'gdpr_age' => '1',
        ]);

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_unverified_user_cannot_reach_the_app(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/google/connect')->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('verification.notice'));
    }

    public function test_verification_notice_renders_for_unverified_user(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/email/verify')->assertOk()->assertSee($user->email);
    }

    public function test_verified_user_is_sent_on_from_the_notice(): void
    {
        $this->actingAs(User::factory()->create())->get('/email/verify')->assertRedirect(route('google.connect'));
    }

    public function test_signed_link_verifies_the_email(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get($this->verificationUrl($user))->assertRedirect(route('google.connect'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_link_for_another_email_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get($this->verificationUrl($user, 'someone-else@example.com'))->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_tampered_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get($this->verificationUrl($user).'tampered')->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_email_can_be_resent(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post('/email/verification-notification')->assertRedirect();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_resend_does_nothing_for_a_verified_user(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/email/verification-notification')->assertRedirect(route('google.connect'));

        Notification::assertNothingSent();
    }

    public function test_login_returns_to_the_verification_link_opened_while_logged_out(): void
    {
        $user = User::factory()->unverified()->create();
        $url = $this->verificationUrl($user);

        $this->get($url)->assertRedirect(route('login'));
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect($url);
    }

    public function test_desktop_api_login_requires_a_verified_email(): void
    {
        $user = User::factory()->unverified()->create(['google_access_token' => 'test-token']);

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('error', 'Email not verified');
    }
}
