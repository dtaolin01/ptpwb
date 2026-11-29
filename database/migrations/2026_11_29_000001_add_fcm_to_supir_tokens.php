<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Token Firebase (FCM) HP supir, untuk "membangunkan" HP saat admin membuka peta.
     */
    public function up(): void
    {
        Schema::table('supir_tokens', function (Blueprint $table) {
            $table->string('fcm_token', 255)->nullable()->after('token');
            $table->timestamp('fcm_dibangunkan_at')->nullable()->after('fcm_token');
            $table->index('fcm_token');
        });
    }

    public function down(): void
    {
        Schema::table('supir_tokens', function (Blueprint $table) {
            $table->dropIndex(['fcm_token']);
            $table->dropColumn(['fcm_token', 'fcm_dibangunkan_at']);
        });
    }
};
