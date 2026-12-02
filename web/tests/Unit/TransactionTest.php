<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_cents_are_formatted_as_money(): void
    {
        $this->assertSame('0.00 EUR', Transaction::formatCents(0));
        $this->assertSame('0.05 EUR', Transaction::formatCents(5));
        $this->assertSame('1,234.50 EUR', Transaction::formatCents(123450));
    }

    public function test_refunds_are_shown_as_negative_amounts(): void
    {
        $user = User::factory()->create();

        $this->assertSame('54.00 EUR', Transaction::createPayment($user, 'monthly', 5400, 'pi_1')->formatted_amount);
        $this->assertSame('-54.00 EUR', Transaction::createRefund($user, 5400, 'pi_1', 're_1')->formatted_amount);
    }

    public function test_money_totals_count_only_successful_payments_and_refunds(): void
    {
        $user = User::factory()->create();
        Transaction::createPayment($user, 'yearly', 3000, 'pi_1');
        Transaction::createPayment($user, 'monthly', 5400, 'pi_2');
        Transaction::createPayment($user, 'monthly', 9999, 'pi_failed')->update(['status' => 'failed']);
        Transaction::createRefund($user, 5400, 'pi_2', 're_1');
        Transaction::createCancellation($user, 'pi_2');

        $this->assertSame(['paid' => 8400, 'refunded' => 5400, 'net' => 3000], Transaction::moneyTotals());
    }

    public function test_money_totals_are_zero_without_transactions(): void
    {
        $this->assertSame(['paid' => 0, 'refunded' => 0, 'net' => 0], Transaction::moneyTotals());
    }

    public function test_every_transaction_gets_its_own_uuid(): void
    {
        $user = User::factory()->create();

        $first = Transaction::createPayment($user, 'monthly', 500, 'pi_1');
        $second = Transaction::createPayment($user, 'monthly', 500, 'pi_2');

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $first->uuid);
        $this->assertNotSame($first->uuid, $second->uuid);
    }
}
