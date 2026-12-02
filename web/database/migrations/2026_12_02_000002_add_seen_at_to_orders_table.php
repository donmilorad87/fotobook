<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the photographer first opened or exported the order; null = new (counted in the sidebar badge).
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('seen_at')->nullable()->after('selected_picture_ids');
            $table->index(['gallery_id', 'seen_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['gallery_id', 'seen_at']);
            $table->dropColumn('seen_at');
        });
    }
};
