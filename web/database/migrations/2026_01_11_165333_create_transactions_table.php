<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['payment', 'refund', 'cancellation']);
            $table->string('stripe_payment_intent_id')->nullable();
            $table->string('stripe_refund_id')->nullable();
            $table->integer('amount')->default(0); // Amount in cents
            $table->string('currency', 3)->default('eur');
            $table->string('plan')->nullable(); // monthly, yearly
            $table->enum('status', ['pending', 'succeeded', 'failed', 'refunded'])->default('succeeded');
            $table->text('description')->nullable();
            $table->json('metadata')->nullable(); // For any extra data
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('stripe_payment_intent_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
