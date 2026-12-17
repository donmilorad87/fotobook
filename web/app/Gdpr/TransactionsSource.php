<?php

namespace App\Gdpr;

use App\Models\Transaction;
use App\Services\StripeService;
use BlazingSun\Gdpr\Contracts\DataSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Stripe payments, refunds and cancellations (GDPR export + erasure; config/gdpr.php). Accounting law requires keeping
 * them, so erasure only unlinks them from the account (Art. 17(3)(b)); after commit the Stripe customer is deleted,
 * which also cancels any Stripe subscription and removes the name and e-mail stored at Stripe.
 */
class TransactionsSource implements DataSource
{
    public function key(): string
    {
        return 'transactions';
    }

    public function label(): string
    {
        return 'Payments';
    }

    public function export(Model $user): iterable
    {
        return Transaction::where('user_id', $user->getKey())->orderBy('id')
            ->get(['uuid', 'type', 'plan', 'amount', 'currency', 'status', 'description', 'stripe_payment_intent_id', 'stripe_refund_id', 'created_at']);
    }

    public function erase(Model $user): void
    {
        Transaction::where('user_id', $user->getKey())->update(['user_id' => null]);

        $customerId = $user->getAttribute('stripe_customer_id');
        if ($customerId !== null) {
            DB::afterCommit(fn () => $this->deleteStripeCustomer($customerId, $user->getKey()));
        }
    }

    private function deleteStripeCustomer(string $customerId, int $userId): void
    {
        try {
            app(StripeService::class)->deleteCustomer($customerId);
        } catch (Throwable $exception) {
            Log::warning('GDPR erasure: could not delete the Stripe customer', ['user_id' => $userId, 'error' => $exception->getMessage()]);
        }
    }
}
