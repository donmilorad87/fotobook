<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Name of the computer the gallery was uploaded from. It travels in the order export, so the desktop
     * app on another computer can tell the photographer where the original pictures are.
     */
    public function up(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->string('device_name')->nullable()->after('local_gallery_id');
        });
    }

    public function down(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->dropColumn('device_name');
        });
    }
};
