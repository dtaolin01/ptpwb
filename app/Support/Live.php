<?php

namespace App\Support;

use App\Models\LokasiTruk;
use App\Models\SupirToken;
use Illuminate\Support\Facades\Cache;

/**
 * "Mode live" seperti Life360: selama ada yang sedang melihat peta (dashboard Peta Armada,
 * aplikasi PWB Admin), HP supir diminta mengirim lokasi tiap beberapa detik.
 * Begitu peta ditutup ±2 menit, HP kembali ke mode hemat baterai dengan sendirinya.
 *
 * Halaman peta "menandai" live di setiap pembaruan; aplikasi supir membaca tandanya
 * dari jawaban setiap kiriman lokasi (field pelacakan.live_detik).
 *
 * HP yang sedang tidur / aplikasinya tertutup tidak akan tahu ada yang membuka peta sampai
 * kiriman berikutnya (bisa 15 menit saat truk diam). Karena itu HP yang lokasinya sudah
 * lama tidak masuk "dibangunkan" lewat Firebase ({@see Fcm}) — sama seperti cara Life360.
 */
class Live
{
    /** HP mengirim lokasi tiap sekian detik selama live. */
    public const DETIK = 5;

    /** Live berakhir sekian detik setelah peta terakhir diperbarui (peta ditutup). */
    public const LAMA = 120;

    /** HP dianggap perlu dibangunkan bila lokasinya tidak masuk selama ini (detik). */
    public const BASI_DETIK = 45;

    /** Satu HP paling sering dibangunkan sekali tiap sekian detik (hemat kuota prioritas FCM). */
    public const JEDA_BANGUN_DETIK = 90;

    public static function tandaiSemua(): void
    {
        Cache::put('live:semua', now()->getTimestamp(), self::LAMA);
        self::bangunkanNanti(null);
    }

    public static function tandai(?int $truckId): void
    {
        if ($truckId) {
            Cache::put('live:truk:'.$truckId, now()->getTimestamp(), self::LAMA);
            self::bangunkanNanti($truckId);
        }
    }

    public static function aktif(?int $truckId): bool
    {
        return Cache::has('live:semua') || ($truckId && Cache::has('live:truk:'.$truckId));
    }

    /** Detik interval live untuk truk ini (0 = tidak live). */
    public static function detik(?int $truckId): int
    {
        return self::aktif($truckId) ? self::DETIK : 0;
    }

    /**
     * Bangunkan HP setelah jawaban terkirim ke browser (peta tidak ikut melambat).
     * Peta memanggil tiap 5 detik, pengecekan cukup tiap 20 detik.
     */
    private static function bangunkanNanti(?int $truckId): void
    {
        if (! Fcm::aktif() || ! Cache::add('live:cek:'.($truckId ?? 'semua'), 1, 20)) {
            return;
        }
        if (app()->runningInConsole()) {
            self::bangunkan($truckId);
        } else {
            app()->terminating(fn () => self::bangunkan($truckId));
        }
    }

    /**
     * Kirim sinyal Firebase ke HP supir yang lokasinya basi.
     *
     * @return int jumlah HP yang dibangunkan
     */
    public static function bangunkan(?int $truckId = null, bool $paksa = false): int
    {
        if (! Fcm::aktif()) {
            return 0;
        }

        $token = SupirToken::with('truck')
            ->whereNotNull('fcm_token')
            ->when($truckId, fn ($q) => $q->where('truck_id', $truckId))
            ->orderByDesc('terakhir_dipakai')
            ->get()
            // Token lama (supir sudah dipindah ke truk lain) diabaikan; satu HP cukup satu sinyal
            ->filter(fn (SupirToken $t) => $t->truck && (int) $t->truck->supir_id === (int) $t->supir_id)
            ->unique('fcm_token');

        if ($token->isEmpty()) {
            return 0;
        }

        $terakhir = LokasiTruk::whereIn('truck_id', $token->pluck('truck_id'))
            ->groupBy('truck_id')
            ->selectRaw('truck_id, MAX(created_at) as terakhir')
            ->pluck('terakhir', 'truck_id');

        $dibangunkan = 0;
        foreach ($token as $t) {
            $masuk = isset($terakhir[$t->truck_id]) ? \Illuminate\Support\Carbon::parse($terakhir[$t->truck_id]) : null;
            if (! $paksa) {
                if ($masuk && $masuk->gt(now()->subSeconds(self::BASI_DETIK))) {
                    continue;   // lokasi masih mengalir, tidak perlu dibangunkan
                }
                if ($t->fcm_dibangunkan_at && $t->fcm_dibangunkan_at->gt(now()->subSeconds(self::JEDA_BANGUN_DETIK))) {
                    continue;
                }
            }

            $hasil = Fcm::kirim($t->fcm_token, ['tipe' => 'live', 'detik' => self::DETIK]);
            if ($hasil === 'tidak_terdaftar') {
                $t->forceFill(['fcm_token' => null, 'fcm_dibangunkan_at' => null])->save();
            } else {
                $t->forceFill(['fcm_dibangunkan_at' => now()])->save();
                if ($hasil === 'ok') {
                    $dibangunkan++;
                }
            }
        }

        return $dibangunkan;
    }

    /** Truk sedang jalan tapi lokasinya tidak masuk sekian menit → HP dibangunkan oleh penjaga. */
    public const MENIT_PENJAGA = 15;

    /**
     * PENJAGA (dijadwalkan tiap 5 menit): HP supir yang sedang membawa pesanan tapi lokasinya
     * tidak masuk lebih dari 15 menit dikirimi sinyal Firebase "detak". Sinyal prioritas tinggi
     * boleh menyalakan lagi layanan pelacakan yang sempat dimatikan HP (penghemat baterai,
     * aplikasi digeser dari daftar terbaru), tanpa perlu admin membuka peta.
     * Tiap HP paling sering 1 sinyal per 15 menit supaya tidak dibatasi Google.
     *
     * @return int jumlah HP yang dibangunkan
     */
    public static function penjaga(): int
    {
        if (! Fcm::aktif()) {
            return 0;
        }

        $truk = \App\Models\Pengiriman::whereIn('status', ['menuju_pabrik', 'muat', 'dalam_perjalanan', 'tertunda'])
            ->whereNotNull('truck_id')
            ->pluck('truck_id')
            ->unique();
        if ($truk->isEmpty()) {
            return 0;
        }

        $token = SupirToken::with('truck')
            ->whereNotNull('fcm_token')
            ->whereIn('truck_id', $truk)
            ->orderByDesc('terakhir_dipakai')
            ->get()
            ->filter(fn (SupirToken $t) => $t->truck && (int) $t->truck->supir_id === (int) $t->supir_id)
            ->unique('truck_id');

        $terakhir = LokasiTruk::whereIn('truck_id', $token->pluck('truck_id'))
            ->groupBy('truck_id')
            ->selectRaw('truck_id, MAX(created_at) as terakhir')
            ->pluck('terakhir', 'truck_id');

        $n = 0;
        foreach ($token as $t) {
            $masuk = isset($terakhir[$t->truck_id]) ? \Illuminate\Support\Carbon::parse($terakhir[$t->truck_id]) : null;
            if ($masuk && $masuk->gt(now()->subMinutes(self::MENIT_PENJAGA))) {
                continue;
            }
            if ($t->fcm_dibangunkan_at && $t->fcm_dibangunkan_at->gt(now()->subMinutes(self::MENIT_PENJAGA - 1))) {
                continue;
            }
            $hasil = Fcm::kirim($t->fcm_token, ['tipe' => 'detak'], 300);
            if ($hasil === 'tidak_terdaftar') {
                $t->forceFill(['fcm_token' => null, 'fcm_dibangunkan_at' => null])->save();
            } else {
                $t->forceFill(['fcm_dibangunkan_at' => now()])->save();
                $n += $hasil === 'ok' ? 1 : 0;
            }
        }

        return $n;
    }
}
