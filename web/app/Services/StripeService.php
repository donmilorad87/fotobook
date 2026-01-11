<?php

namespace App\Services;

use App\Models\User;
use Stripe\Checkout\Session;
use Stripe\Customer;
use Stripe\Stripe;
use Stripe\Subscription;
use Stripe\Webhook;

class StripeService
{
    public function __construct()
    {
        Stripe::setApiKey(config('subscription.stripe.secret'));
    }

    /**
     * Get or create Stripe customer for user.
     */
    public function getOrCreateCustomer(User $user): Customer
    {
        if ($user->stripe_customer_id) {
            return Customer::retrieve($user->stripe_customer_id);
        }

        $customer = Customer::create([
            'email' => $user->email,
            'name' => $user->name,
            'metadata' => [
                'user_id' => $user->id,
            ],
        ]);

        $user->update(['stripe_customer_id' => $customer->id]);

        return $customer;
    }

    /**
     * Create Stripe Checkout session for one-time payment.
     * This extends the user's subscription by the plan duration.
     */
    public function createCheckoutSession(User $user, string $plan): Session
    {
        // Get price in EUR from config (human-readable value like 5 or 50)
        $priceEur = config("subscription.stripe.prices.{$plan}");

        if (!$priceEur) {
            throw new \InvalidArgumentException("Invalid plan: {$plan}");
        }

        // Convert EUR to cents for Stripe
        $priceInCents = $priceEur * 100;

        $customer = $this->getOrCreateCustomer($user);

        // Product name based on plan
        $productName = $plan === 'yearly'
            ? 'Fotobook Pro - 1 Year'
            : 'Fotobook Pro - 1 Month';

        return Session::create([
            'customer' => $customer->id,
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'eur',
                    'unit_amount' => $priceInCents,
                    'product_data' => [
                        'name' => $productName,
                        'description' => "Unlimited galleries and pictures for " . ($plan === 'yearly' ? '1 year' : '1 month'),
                    ],
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => route('subscription.success') . '?session_id={CHECKOUT_SESSION_ID}&plan=' . $plan,
            'cancel_url' => route('pricing'),
            'metadata' => [
                'user_id' => $user->id,
                'plan' => $plan,
            ],
        ]);
    }

    /**
     * Handle successful subscription from webhook.
     */
    public function handleSubscriptionCreated(array $subscription): void
    {
        $customerId = $subscription['customer'];
        $user = User::where('stripe_customer_id', $customerId)->first();

        if (!$user) {
            return;
        }

        $plan = $this->getPlanFromPriceId($subscription['items']['data'][0]['price']['id']);
        $periodEnd = \Carbon\Carbon::createFromTimestamp($subscription['current_period_end']);

        $user->update([
            'subscription_tier' => $plan,
            'stripe_subscription_id' => $subscription['id'],
            'subscription_ends_at' => $periodEnd,
        ]);
    }

    /**
     * Handle subscription cancellation/expiration.
     */
    public function handleSubscriptionEnded(array $subscription): void
    {
        $user = User::where('stripe_subscription_id', $subscription['id'])->first();

        if (!$user) {
            return;
        }

        $user->update([
            'subscription_tier' => 'free',
            'stripe_subscription_id' => null,
            'subscription_ends_at' => null,
        ]);
    }

    /**
     * Handle subscription renewal.
     */
    public function handleSubscriptionUpdated(array $subscription): void
    {
        $user = User::where('stripe_subscription_id', $subscription['id'])->first();

        if (!$user) {
            return;
        }

        if ($subscription['status'] === 'active') {
            $periodEnd = \Carbon\Carbon::createFromTimestamp($subscription['current_period_end']);
            $plan = $this->getPlanFromPriceId($subscription['items']['data'][0]['price']['id']);

            $user->update([
                'subscription_tier' => $plan,
                'subscription_ends_at' => $periodEnd,
            ]);
        }
    }

    /**
     * Verify webhook signature.
     */
    public function constructWebhookEvent(string $payload, string $signature): \Stripe\Event
    {
        return Webhook::constructEvent(
            $payload,
            $signature,
            config('subscription.stripe.webhook_secret')
        );
    }

    /**
     * Get plan name from Stripe price ID.
     */
    private function getPlanFromPriceId(string $priceId): string
    {
        $prices = config('subscription.stripe.prices');

        foreach ($prices as $plan => $id) {
            if ($id === $priceId) {
                return $plan;
            }
        }

        return 'monthly'; // default fallback
    }

    /**
     * Cancel subscription for user immediately.
     * For one-time payments, this just resets user status (no Stripe subscription to cancel).
     * Returns true if cancelled, false if not eligible.
     */
    public function cancelSubscription(User $user): bool
    {
        // Check if user has active subscription
        if (!$user->hasActiveSubscription()) {
            return false;
        }

        // Check if within cancellation period (configured in subscription.cancellation_period_days)
        if (!$user->canCancelSubscription()) {
            return false;
        }

        // Reset user subscription status
        // Note: For one-time payments, there's no Stripe subscription to cancel
        // The payment has already been processed - this just removes access
        $user->update([
            'subscription_tier' => 'free',
            'stripe_subscription_id' => null,
            'subscription_ends_at' => null,
            'first_subscription_at' => null,
            'has_purchased_monthly' => false,
            'has_purchased_yearly' => false,
        ]);

        return true;
    }

    /**
     * Create Stripe billing portal session.
     */
    public function createBillingPortalSession(User $user): \Stripe\BillingPortal\Session
    {
        return \Stripe\BillingPortal\Session::create([
            'customer' => $user->stripe_customer_id,
            'return_url' => route('profile.edit'),
        ]);
    }

    /**
     * Extend subscription from successful checkout session.
     * Adds time to existing subscription or creates new one.
     */
    public function extendSubscriptionFromCheckout(string $sessionId, string $plan, User $user): bool
    {
        $session = Session::retrieve($sessionId);

        if ($session->payment_status !== 'paid') {
            return false;
        }

        // Calculate days to add based on plan
        $daysToAdd = $plan === 'yearly' ? 365 : 30;

        // Get current end date or now if no active subscription
        $currentEndDate = $user->subscription_ends_at && $user->subscription_ends_at->isFuture()
            ? $user->subscription_ends_at
            : now();

        // Calculate new end date
        $newEndDate = $currentEndDate->copy()->addDays($daysToAdd);

        // Track first subscription date for cancel policy
        $isFirstSubscription = !$user->first_subscription_at;

        // Build update data
        $updateData = [
            'subscription_tier' => $plan,
            'stripe_customer_id' => $session->customer,
            'subscription_ends_at' => $newEndDate,
            // Store first subscription date if this is the first purchase
            'first_subscription_at' => $isFirstSubscription ? now() : $user->first_subscription_at,
        ];

        // Track which plan user purchased - only mark the current plan as active
        if ($plan === 'monthly') {
            $updateData['has_purchased_monthly'] = true;
            $updateData['has_purchased_yearly'] = false;
        } elseif ($plan === 'yearly') {
            $updateData['has_purchased_monthly'] = false;
            $updateData['has_purchased_yearly'] = true;
        }

        $user->update($updateData);

        return true;
    }
}
