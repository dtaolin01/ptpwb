<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kondisi HP supir yang dilaporkan aplikasi bersama lokasi (izin, baterai, GPS, versi).
 * Dipakai Peta Armada untuk menjelaskan KENAPA lokasi truk berhenti terupdate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supir_tokens', function (Blueprint $table) {
            $table->json('kondisi_hp')->nullable()->after('fcm_dibangunkan_at');
            $table->timestamp('kondisi_hp_at')->nullable()->after('kondisi_hp');
        });
    }

    public function down(): void
    {
        Schema::table('supir_tokens', function (Blueprint $table) {
            $table->dropColumn(['kondisi_hp', 'kondisi_hp_at']);
        });
    }
};
