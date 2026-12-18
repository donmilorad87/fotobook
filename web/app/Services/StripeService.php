<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Stripe\Checkout\Session;
use Stripe\Customer;
use Stripe\Event;
use Stripe\Refund;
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

        if (! $priceEur) {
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
                        'description' => 'Unlimited galleries and pictures for '.($plan === 'yearly' ? '1 year' : '1 month'),
                    ],
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => route('subscription.success').'?session_id={CHECKOUT_SESSION_ID}',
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

        if (! $user) {
            return;
        }

        $plan = $this->getPlanFromPriceId($subscription['items']['data'][0]['price']['id']);
        $periodEnd = Carbon::createFromTimestamp($subscription['current_period_end']);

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

        if (! $user) {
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

        if (! $user) {
            return;
        }

        if ($subscription['status'] === 'active') {
            $periodEnd = Carbon::createFromTimestamp($subscription['current_period_end']);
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
    public function constructWebhookEvent(string $payload, string $signature): Event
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
     * Cancel subscription for user immediately with full refund.
     * Issues a Stripe refund if within cancellation period.
     * Returns true if cancelled and refunded, false if not eligible.
     */
    public function cancelSubscription(User $user): bool
    {
        // Check if user has active subscription
        if (! $user->hasActiveSubscription()) {
            return false;
        }

        // Check if within cancellation period (configured in subscription.cancellation_period_days)
        if (! $user->canCancelSubscription()) {
            return false;
        }

        $this->refundSubscriptionPayments($user);

        Transaction::createCancellation($user, $user->stripe_last_payment_intent_id);

        // Reset user subscription status
        $user->update([
            'subscription_tier' => 'free',
            'stripe_subscription_id' => null,
            'stripe_last_payment_intent_id' => null,
            'subscription_ends_at' => null,
            'first_subscription_at' => null,
            'has_purchased_monthly' => false,
            'has_purchased_yearly' => false,
        ]);

        return true;
    }

    /**
     * Refund every payment of the user's current subscription that has not been refunded yet.
     * A user can stack several plans before cancelling; cancelling removes all of them, so all are refunded.
     */
    private function refundSubscriptionPayments(User $user): void
    {
        $alreadyRefunded = $user->transactions()->where('type', 'refund')->pluck('stripe_payment_intent_id');

        $paymentIntentIds = $user->transactions()
            ->where('type', 'payment')
            ->where('status', 'succeeded')
            ->where('created_at', '>=', $user->first_subscription_at)
            ->pluck('stripe_payment_intent_id')
            // Payments made before transactions were recorded are only known through this field.
            ->push($user->stripe_last_payment_intent_id)
            ->filter()
            ->unique()
            ->diff($alreadyRefunded);

        foreach ($paymentIntentIds as $paymentIntentId) {
            $this->refundPayment($user, $paymentIntentId);
        }
    }

    /**
     * Refund one payment in full and record it. A failure is logged and does not stop the cancellation;
     * the payment then shows in the admin portal without a matching refund.
     */
    public function refundPayment(User $user, string $paymentIntentId): bool
    {
        try {
            $refund = Refund::create(['payment_intent' => $paymentIntentId]);
            Transaction::createRefund($user, (int) $refund->amount, $paymentIntentId, $refund->id);
            \Log::info("Refund issued for user {$user->id}, payment_intent: {$paymentIntentId}");

            return true;
        } catch (\Exception $e) {
            \Log::error("Failed to issue refund for user {$user->id}, payment_intent {$paymentIntentId}: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Delete the customer at Stripe (account deletion): cancels its subscriptions and removes its name and e-mail.
     * Stripe keeps the payments themselves for its own legal obligations.
     */
    public function deleteCustomer(string $customerId): void
    {
        Customer::retrieve($customerId)->delete();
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
    public function extendSubscriptionFromCheckout(string $sessionId, User $user): bool
    {
        $session = Session::retrieve($sessionId);

        // Plan and owner come from the session we created, never from the success URL the browser can edit.
        $plan = $session->metadata['plan'] ?? null;
        if ($session->payment_status !== 'paid' || (string) ($session->metadata['user_id'] ?? '') !== (string) $user->id
            || ! in_array($plan, ['monthly', 'yearly'], true)) {
            return false;
        }

        // The success page can be reloaded: a payment that is already recorded must not extend again.
        if (Transaction::where('type', 'payment')->where('stripe_payment_intent_id', $session->payment_intent)->exists()) {
            return true;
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
        $isFirstSubscription = ! $user->first_subscription_at;

        // Build update data
        $updateData = [
            'subscription_tier' => $plan,
            'stripe_customer_id' => $session->customer,
            'stripe_last_payment_intent_id' => $session->payment_intent,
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
        Transaction::createPayment($user, $plan, (int) $session->amount_total, (string) $session->payment_intent);

        return true;
    }
}
