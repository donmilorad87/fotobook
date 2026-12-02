<?php

namespace App\Http\Controllers;

use App\Services\StripeService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(
        private StripeService $stripeService
    ) {}

    /**
     * Show pricing page.
     */
    public function pricing()
    {
        $user = auth()->user();

        return view('subscription.pricing', [
            'currentTier' => $user?->subscription_tier ?? 'free',
            'hasActiveSubscription' => $user?->hasActiveSubscription() ?? false,
            'subscriptionEndsAt' => $user?->subscription_ends_at,
            'canCancel' => $user?->canCancelSubscription() ?? false,
            'daysToCancel' => $user?->getDaysToCancelSubscription() ?? 0,
            'limits' => config('subscription.limits.free'),
            'prices' => config('subscription.prices'),
            'hasPurchasedMonthly' => $user?->has_purchased_monthly ?? false,
            'hasPurchasedYearly' => $user?->has_purchased_yearly ?? false,
        ]);
    }

    /**
     * Redirect to Stripe Checkout.
     */
    public function checkout(Request $request)
    {
        $validated = $request->validate([
            'plan' => ['required', 'in:monthly,yearly'],
        ]);

        $user = auth()->user();

        try {
            // Create checkout session (works for both new and extending subscriptions)
            $session = $this->stripeService->createCheckoutSession($user, $validated['plan']);
            return redirect($session->url);
        } catch (\Exception $e) {
            \Log::error('Stripe checkout error: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'plan' => $validated['plan'],
                'trace' => $e->getTraceAsString(),
            ]);
            return redirect()->route('pricing')
                ->with('error', 'Unable to start checkout: ' . $e->getMessage());
        }
    }

    /**
     * Handle successful checkout return.
     */
    public function success(Request $request)
    {
        $sessionId = $request->query('session_id');
        $plan = $request->query('plan');
        $user = auth()->user();

        // Extend subscription from checkout (works without webhooks for local dev)
        if ($sessionId && $plan && $user) {
            try {
                $this->stripeService->extendSubscriptionFromCheckout($sessionId, $plan, $user);
            } catch (\Exception $e) {
                // Log error but don't fail - webhook may handle it later
                \Log::warning('Failed to extend subscription from checkout: ' . $e->getMessage());
            }
        }

        return view('subscription.success');
    }

    /**
     * Redirect to Stripe billing portal.
     */
    public function billingPortal()
    {
        $user = auth()->user();

        if (!$user->stripe_customer_id) {
            return redirect()->route('pricing')
                ->with('warning', 'No billing history found.');
        }

        try {
            $session = $this->stripeService->createBillingPortalSession($user);
            return redirect($session->url);
        } catch (\Exception $e) {
            return redirect()->route('profile.edit')
                ->with('error', 'Unable to access billing portal.');
        }
    }

    /**
     * Cancel subscription (within configurable cancellation period).
     */
    public function cancel(Request $request)
    {
        $user = auth()->user();
        $cancellationDays = config('subscription.cancellation_period_days', 15);

        if (!$user->canCancelSubscription()) {
            return redirect()->route('pricing')
                ->with('error', 'Cancellation period has expired. You can only cancel within the first ' . $cancellationDays . ' days.');
        }

        try {
            $cancelled = $this->stripeService->cancelSubscription($user);

            if ($cancelled) {
                return redirect()->route('pricing')
                    ->with('success', 'Your subscription has been cancelled and a full refund has been issued. You are now on the free plan.');
            } else {
                return redirect()->route('pricing')
                    ->with('error', 'Unable to cancel subscription. Please try again.');
            }
        } catch (\Exception $e) {
            return redirect()->route('pricing')
                ->with('error', 'Unable to cancel subscription. Please try again.');
        }
    }
}
