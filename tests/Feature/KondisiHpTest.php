<?php

namespace Tests\Feature;

use App\Models\Supir;
use App\Models\SupirToken;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KondisiHpTest extends TestCase
{
    use RefreshDatabase;

    private function sesi(): array
    {
        $supir = Supir::create(['nama' => 'Budi', 'telepon' => '0812']);
        $truck = Truck::create(['plat' => 'KT 1 AB', 'jenis' => 'Fuso', 'kapasitas_ton' => 8, 'supir_id' => $supir->id]);
        SupirToken::create(['supir_id' => $supir->id, 'truck_id' => $truck->id, 'token' => hash('sha256', 'tok'), 'terakhir_dipakai' => now()]);

        return [$truck, 'tok'];
    }

    public function test_kondisi_hp_disimpan_dan_tampil_di_peta(): void
    {
        [$truck, $tok] = $this->sesi();

        $this->withToken($tok)->postJson('/api/supir/lokasi', [
            'lat' => -0.5, 'lng' => 117.1, 'akurasi' => 12,
            'kondisi' => ['izin_latar' => true, 'gps' => true, 'baterai_bebas' => false, 'hemat_daya' => true,
                'layanan' => true, 'versi' => '4.3.13', 'hp' => 'vivo Y21', 'android' => '13', 'asing' => 'x'],
        ])->assertOk();

        $k = SupirToken::first()->kondisi_hp;
        $this->assertFalse($k['baterai_bebas']);
        $this->assertArrayNotHasKey('asing', $k);

        $user = User::create(['username' => 'admin1', 'email' => 'a@contoh.test', 'password' => 'rahasia-sekali', 'disetujui' => true]);
        $t = collect(app(\App\Http\Controllers\PetaArmadaController::class)->susun()['truk'])->firstWhere('id', $truck->id);
        $this->assertContains('Aplikasi masih dibatasi penghemat baterai', $t['hp_masalah']);
        $this->assertContains('Mode hemat daya HP menyala', $t['hp_masalah']);
        $this->assertStringContainsString('vivo Y21', $t['hp_info']);
    }

    public function test_aplikasi_lama_tanpa_kondisi_tetap_jalan(): void
    {
        [$truck, $tok] = $this->sesi();
        $this->withToken($tok)->postJson('/api/supir/lokasi', ['lat' => -0.5, 'lng' => 117.1])->assertOk();
        $this->assertNull(SupirToken::first()->kondisi_hp);
        $t = collect(app(\App\Http\Controllers\PetaArmadaController::class)->susun()['truk'])->firstWhere('id', $truck->id);
        $this->assertSame([], $t['hp_masalah']);
    }

    public function test_penjaga_aman_tanpa_firebase(): void
    {
        $this->sesi();
        $this->artisan('pelacakan:penjaga')->expectsOutput('0 HP supir dibangunkan.')->assertSuccessful();
    }
}
