<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Titik penting di Peta Armada (SPBU langganan, gudang, dll.) — hanya penanda, tanpa deteksi otomatis.
     */
    public function up(): void
    {
        Schema::create('titik_penting', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('jenis', 20)->default('lainnya');   // spbu | gudang | lainnya
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->timestamps();
        });

        $kini = now();
        DB::table('titik_penting')->insert([
            ['nama' => 'SPBU KM 36', 'jenis' => 'spbu', 'lat' => -0.9956046, 'lng' => 116.9781970, 'created_at' => $kini, 'updated_at' => $kini],
            ['nama' => 'PWB Warehouse', 'jenis' => 'gudang', 'lat' => -0.5525188, 'lng' => 117.1539404, 'created_at' => $kini, 'updated_at' => $kini],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('titik_penting');
    }
};
