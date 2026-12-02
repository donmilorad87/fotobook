<?php

namespace Tests\Unit;

use App\Models\Gallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserLimitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['subscription.payments_enabled' => true, 'subscription.limits.free' => ['max_galleries' => 2, 'max_pictures_per_gallery' => 5]]);
    }

    public function test_subscription_is_active_only_for_a_paid_tier_that_has_not_ended(): void
    {
        $this->assertFalse(User::factory()->make(['subscription_tier' => 'free', 'subscription_ends_at' => now()->addMonth()])->hasActiveSubscription());
        $this->assertFalse(User::factory()->make(['subscription_tier' => 'monthly', 'subscription_ends_at' => now()->subDay()])->hasActiveSubscription());
        $this->assertFalse(User::factory()->make(['subscription_tier' => 'monthly', 'subscription_ends_at' => null])->hasActiveSubscription());
        $this->assertTrue(User::factory()->make(['subscription_tier' => 'yearly', 'subscription_ends_at' => now()->addDay()])->hasActiveSubscription());
    }

    public function test_free_user_is_stopped_at_the_gallery_limit(): void
    {
        $user = User::factory()->create(['subscription_tier' => 'free']);
        Gallery::create(['user_id' => $user->id, 'name' => 'One']);
        $this->assertTrue($user->canCreateGallery());

        Gallery::create(['user_id' => $user->id, 'name' => 'Two']);
        $this->assertFalse($user->canCreateGallery());
    }

    public function test_free_user_picture_limit_is_inclusive(): void
    {
        $user = User::factory()->make(['subscription_tier' => 'free']);

        $this->assertTrue($user->canCreateGalleryWithPictures(5));
        $this->assertFalse($user->canCreateGalleryWithPictures(6));
    }

    public function test_paying_user_has_no_limits(): void
    {
        $user = User::factory()->create(['subscription_tier' => 'yearly', 'subscription_ends_at' => now()->addYear()]);
        Gallery::create(['user_id' => $user->id, 'name' => 'One']);
        Gallery::create(['user_id' => $user->id, 'name' => 'Two']);

        $this->assertTrue($user->canCreateGallery());
        $this->assertTrue($user->canCreateGalleryWithPictures(10000));
    }

    public function test_nobody_is_limited_when_pricing_is_off(): void
    {
        config(['subscription.payments_enabled' => false]);
        $user = User::factory()->make(['subscription_tier' => 'free']);

        $this->assertSame(['max_galleries' => null, 'max_pictures_per_gallery' => null], $user->getSubscriptionLimits());
    }

    public function test_cancellation_is_allowed_only_inside_the_window_after_the_first_purchase(): void
    {
        config(['subscription.cancellation_period_days' => 15]);
        $active = ['subscription_tier' => 'monthly', 'subscription_ends_at' => now()->addMonth()];

        $this->assertTrue(User::factory()->make($active + ['first_subscription_at' => now()->subDays(14)])->canCancelSubscription());
        $this->assertFalse(User::factory()->make($active + ['first_subscription_at' => now()->subDays(16)])->canCancelSubscription());
        $this->assertFalse(User::factory()->make($active + ['first_subscription_at' => null])->canCancelSubscription());
        $this->assertFalse(User::factory()->make(['subscription_tier' => 'free', 'first_subscription_at' => now()])->canCancelSubscription());
    }

    public function test_api_token_is_stored_hashed_and_never_in_plain_text(): void
    {
        $user = User::factory()->create();

        $plainToken = $user->generateApiToken();

        $this->assertSame(hash('sha256', $plainToken), $user->fresh()->api_token);
        $this->assertNotSame($plainToken, $user->fresh()->api_token);
    }
}
