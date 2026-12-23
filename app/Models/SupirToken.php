<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupirToken extends Model
{
    protected $fillable = ['supir_id', 'truck_id', 'token', 'terakhir_dipakai', 'fcm_token', 'fcm_dibangunkan_at', 'kondisi_hp', 'kondisi_hp_at'];

    protected $casts = ['terakhir_dipakai' => 'datetime', 'fcm_dibangunkan_at' => 'datetime', 'kondisi_hp' => 'array', 'kondisi_hp_at' => 'datetime'];

    /**
     * Daftar masalah di HP yang bisa membuat pelacakan berhenti, dalam bahasa untuk admin.
     * Kosong = HP siap (atau aplikasi versi lama yang belum melapor).
     */
    public function masalahHp(): array
    {
        $k = $this->kondisi_hp ?? [];
        if (! $k) {
            return [];
        }
        $m = [];
        if (($k['izin_latar'] ?? true) === false)   $m[] = 'Izin lokasi belum "Izinkan sepanjang waktu"';
        if (($k['gps'] ?? true) === false)          $m[] = 'GPS / Lokasi HP dimatikan';
        if (($k['baterai_bebas'] ?? true) === false) $m[] = 'Aplikasi masih dibatasi penghemat baterai';
        if (($k['hemat_daya'] ?? false) === true)   $m[] = 'Mode hemat daya HP menyala';
        if (($k['layanan'] ?? true) === false)      $m[] = 'Layanan pelacakan sempat dimatikan HP (dikirim oleh penjaga)';
        if (($k['dibatasi'] ?? false) === true)     $m[] = 'Android membatasi aplikasi di latar belakang';
        return $m;
    }

    public function supir(): BelongsTo
    {
        return $this->belongsTo(Supir::class);
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }
}
