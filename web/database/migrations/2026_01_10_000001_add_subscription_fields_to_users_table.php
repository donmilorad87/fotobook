<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Subscription tier: 'free', 'monthly', 'yearly'
            $table->string('subscription_tier', 20)->default('free')->after('api_token');

            // Stripe customer ID (for managing subscriptions)
            $table->string('stripe_customer_id')->nullable()->after('subscription_tier');

            // Stripe subscription ID (current active subscription)
            $table->string('stripe_subscription_id')->nullable()->after('stripe_customer_id');

            // When the current subscription period ends
            $table->timestamp('subscription_ends_at')->nullable()->after('stripe_subscription_id');

            // Indexes for quick lookups
            $table->index('stripe_customer_id');
            $table->index('subscription_tier');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['stripe_customer_id']);
            $table->dropIndex(['subscription_tier']);
            $table->dropColumn([
                'subscription_tier',
                'stripe_customer_id',
                'stripe_subscription_id',
                'subscription_ends_at',
            ]);
        });
    }
};
