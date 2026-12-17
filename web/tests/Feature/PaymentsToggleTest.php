<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PRICING=false (production): everything is free and unlimited, and no payment page or link exists.
 * PRICING=true (local): free-plan limits and the Stripe pages work as before.
 */
class PaymentsToggleTest extends TestCase
{
    use RefreshDatabase;

    private function googleConnectedUser(): User
    {
        return User::factory()->create([
            'google_access_token' => 'test-token',
            'google_token_expires_at' => now()->addHour(),
        ]);
    }

    private function createGalleries(User $user, int $count): void
    {
        for ($number = 1; $number <= $count; $number++) {
            Gallery::create(['user_id' => $user->id, 'name' => "Gallery {$number}"]);
        }
    }

    public function test_without_payments_a_free_user_has_no_limits(): void
    {
        config(['subscription.payments_enabled' => false, 'subscription.limits.free.max_galleries' => 2]);
        $user = User::factory()->create();
        $this->createGalleries($user, 3);

        $this->assertNull($user->getSubscriptionLimits()['max_galleries']);
        $this->assertNull($user->getSubscriptionLimits()['max_pictures_per_gallery']);
        $this->assertTrue($user->canCreateGallery());
        $this->assertNull($user->getRemainingGalleries());
        $this->assertTrue($user->canCreateGalleryWithPictures(5000));
    }

    public function test_with_payments_a_free_user_is_limited(): void
    {
        config([
            'subscription.payments_enabled' => true,
            'subscription.limits.free.max_galleries' => 2,
            'subscription.limits.free.max_pictures_per_gallery' => 20,
        ]);
        $user = User::factory()->create();
        $this->createGalleries($user, 2);

        $this->assertFalse($user->canCreateGallery());
        $this->assertSame(0, $user->getRemainingGalleries());
        $this->assertFalse($user->canCreateGalleryWithPictures(21));
    }

    public function test_without_payments_the_payment_pages_do_not_exist(): void
    {
        config(['subscription.payments_enabled' => false]);
        // Only the payments switch is under test; without this a missing CSRF token answers 419 first.
        $this->withoutMiddleware(PreventRequestForgery::class);
        $user = User::factory()->create();

        $this->get('/pricing')->assertNotFound();
        $this->actingAs($user)->post('/subscription/checkout', ['plan' => 'monthly'])->assertNotFound();
        $this->actingAs($user)->get('/subscription/billing')->assertNotFound();
        $this->actingAs($user)->post('/subscription/cancel')->assertNotFound();
        $this->postJson('/stripe/webhook', [])->assertNotFound();
    }

    public function test_with_payments_the_pricing_page_renders(): void
    {
        config(['subscription.payments_enabled' => true]);

        $this->get('/pricing')->assertOk();
    }

    public function test_without_payments_the_profile_shows_no_subscription_section_or_pricing_link(): void
    {
        config(['subscription.payments_enabled' => false]);

        $this->actingAs($this->googleConnectedUser())->get('/profile')
            ->assertOk()
            ->assertDontSee('Manage your subscription plan.')
            ->assertDontSee('/pricing');
    }

    public function test_with_payments_the_profile_shows_the_subscription_section_and_pricing_link(): void
    {
        config(['subscription.payments_enabled' => true]);

        $this->actingAs($this->googleConnectedUser())->get('/profile')
            ->assertOk()
            ->assertSee('Manage your subscription plan.')
            ->assertSee('/pricing');
    }

    public function test_api_reports_unlimited_plan_when_payments_are_off(): void
    {
        config(['subscription.payments_enabled' => false]);
        $user = $this->googleConnectedUser();
        $token = $user->generateApiToken();

        $this->withToken($token)->getJson('/api/subscription')
            ->assertOk()
            ->assertJsonPath('limits.max_galleries', null)
            ->assertJsonPath('limits.max_pictures_per_gallery', null)
            ->assertJsonPath('can_create_gallery', true);
    }
}
