<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\StripeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;
use Tests\TestCase;

/**
 * Payments and refunds must leave a transaction row; the admin portal's money totals are built from them.
 */
class StripeTransactionsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(CurlClient::instance());
        parent::tearDown();
    }

    /** Answer every Stripe API call with the given object, without touching the network. */
    private function fakeStripe(array $responseBody): void
    {
        config(['subscription.stripe.secret' => 'sk_test_fake']);
        ApiRequestor::setHttpClient(new class($responseBody) implements ClientInterface
        {
            public function __construct(private array $body) {}

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                return [json_encode($this->body), 200, []];
            }
        });
    }

    public function test_a_paid_checkout_is_recorded_once_even_if_the_success_page_is_reloaded(): void
    {
        $user = User::factory()->create();
        $this->fakeStripe(['id' => 'cs_1', 'object' => 'checkout.session', 'payment_status' => 'paid', 'customer' => 'cus_1', 'payment_intent' => 'pi_1', 'amount_total' => 5000, 'metadata' => ['user_id' => (string) $user->id, 'plan' => 'yearly']]);
        $stripe = new StripeService;

        $stripe->extendSubscriptionFromCheckout('cs_1', $user);
        $endsAt = $user->fresh()->subscription_ends_at;
        $stripe->extendSubscriptionFromCheckout('cs_1', $user->fresh());

        $this->assertSame(1, Transaction::where('type', 'payment')->count());
        $this->assertSame(5000, Transaction::first()->amount);
        $this->assertEquals($endsAt, $user->fresh()->subscription_ends_at, 'a reload must not extend the subscription again');
    }

    public function test_cancelling_records_the_refund_and_the_cancellation(): void
    {
        $this->fakeStripe(['id' => 're_1', 'object' => 'refund', 'amount' => 5000, 'payment_intent' => 'pi_1']);
        $user = User::factory()->create([
            'subscription_tier' => 'yearly', 'subscription_ends_at' => now()->addYear(),
            'first_subscription_at' => now(), 'stripe_last_payment_intent_id' => 'pi_1',
        ]);

        $this->assertTrue((new StripeService)->cancelSubscription($user));

        $refund = Transaction::where('type', 'refund')->sole();
        $this->assertSame(5000, $refund->amount);
        $this->assertSame('re_1', $refund->stripe_refund_id);
        $this->assertSame(1, Transaction::where('type', 'cancellation')->count());
    }

    public function test_cancelling_refunds_every_payment_of_the_subscription_not_only_the_last(): void
    {
        $this->fakeStripe(['id' => 're_x', 'object' => 'refund', 'amount' => 3000]);
        $user = User::factory()->create([
            'subscription_tier' => 'monthly', 'subscription_ends_at' => now()->addYear(),
            'first_subscription_at' => now()->subDay(), 'stripe_last_payment_intent_id' => 'pi_second',
        ]);
        Transaction::createPayment($user, 'yearly', 3000, 'pi_first');
        Transaction::createPayment($user, 'monthly', 5400, 'pi_second');
        // A payment from an earlier, already cancelled subscription must not be refunded again.
        $old = Transaction::createPayment($user, 'monthly', 5400, 'pi_old');
        $old->forceFill(['created_at' => now()->subMonths(3)])->save();

        $this->assertTrue((new StripeService)->cancelSubscription($user));

        $refunded = Transaction::where('type', 'refund')->pluck('stripe_payment_intent_id')->sort()->values()->all();
        $this->assertSame(['pi_first', 'pi_second'], $refunded);
        $this->assertSame(1, Transaction::where('type', 'cancellation')->count());
    }
}
