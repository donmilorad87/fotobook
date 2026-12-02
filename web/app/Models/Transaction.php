<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Transaction extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'type',
        'stripe_payment_intent_id',
        'stripe_refund_id',
        'amount',
        'currency',
        'plan',
        'status',
        'description',
        'metadata',
    ];

    protected $casts = [
        'amount' => 'integer',
        'metadata' => 'array',
    ];

    /**
     * Boot function to generate UUID on creation.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaction) {
            if (empty($transaction->uuid)) {
                $transaction->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * Get the user that owns this transaction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get formatted amount (converts cents to euros).
     */
    public function getFormattedAmountAttribute(): string
    {
        $amount = $this->amount / 100;
        $sign = $this->type === 'refund' ? '-' : '';
        return $sign . number_format($amount, 2) . ' ' . strtoupper($this->currency);
    }

    /**
     * Get type label for display.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'payment' => 'Payment',
            'refund' => 'Refund',
            'cancellation' => 'Cancellation',
            default => ucfirst($this->type),
        };
    }

    /**
     * Get status badge class.
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'succeeded' => 'badge--success',
            'pending' => 'badge--warning',
            'failed' => 'badge--danger',
            'refunded' => 'badge--info',
            default => 'badge--secondary',
        };
    }

    /**
     * Get plan label for display.
     */
    public function getPlanLabelAttribute(): string
    {
        return match ($this->plan) {
            'monthly' => 'Monthly Plan',
            'yearly' => 'Yearly Plan',
            default => $this->plan ?? '-',
        };
    }

    /**
     * Money received by the app, in cents: successful payments, successful refunds, and the difference.
     *
     * @return array{paid: int, refunded: int, net: int}
     */
    public static function moneyTotals(): array
    {
        $paid = (int) self::where('type', 'payment')->where('status', 'succeeded')->sum('amount');
        $refunded = (int) self::where('type', 'refund')->where('status', 'succeeded')->sum('amount');

        return ['paid' => $paid, 'refunded' => $refunded, 'net' => $paid - $refunded];
    }

    /**
     * Format an amount in cents for display, e.g. 5000 -> "50.00 EUR".
     */
    public static function formatCents(int $cents, string $currency = 'eur'): string
    {
        return number_format($cents / 100, 2).' '.strtoupper($currency);
    }

    /**
     * Create a payment transaction.
     */
    public static function createPayment(User $user, string $plan, int $amountCents, string $paymentIntentId): self
    {
        return self::create([
            'user_id' => $user->id,
            'type' => 'payment',
            'stripe_payment_intent_id' => $paymentIntentId,
            'amount' => $amountCents,
            'currency' => 'eur',
            'plan' => $plan,
            'status' => 'succeeded',
            'description' => 'Subscription payment for ' . ($plan === 'yearly' ? '1 year' : '1 month'),
        ]);
    }

    /**
     * Create a refund transaction.
     */
    public static function createRefund(User $user, int $amountCents, string $paymentIntentId, ?string $refundId = null): self
    {
        return self::create([
            'user_id' => $user->id,
            'type' => 'refund',
            'stripe_payment_intent_id' => $paymentIntentId,
            'stripe_refund_id' => $refundId,
            'amount' => $amountCents,
            'currency' => 'eur',
            'status' => 'succeeded',
            'description' => 'Subscription cancellation refund',
        ]);
    }

    /**
     * Create a cancellation record.
     */
    public static function createCancellation(User $user, ?string $paymentIntentId = null): self
    {
        return self::create([
            'user_id' => $user->id,
            'type' => 'cancellation',
            'stripe_payment_intent_id' => $paymentIntentId,
            'amount' => 0,
            'currency' => 'eur',
            'status' => 'succeeded',
            'description' => 'Subscription cancelled by user',
        ]);
    }
}
