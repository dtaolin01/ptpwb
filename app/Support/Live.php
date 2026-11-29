<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * "Mode live" seperti Life360: selama ada yang sedang melihat peta (dashboard Peta Armada,
 * aplikasi PWB Admin), HP supir diminta mengirim lokasi tiap beberapa detik.
 * Begitu peta ditutup ±2 menit, HP kembali ke mode hemat baterai dengan sendirinya.
 *
 * Halaman peta "menandai" live di setiap pembaruan; aplikasi supir membaca tandanya
 * dari jawaban setiap kiriman lokasi (field pelacakan.live_detik).
 */
class Live
{
    /** HP mengirim lokasi tiap sekian detik selama live. */
    public const DETIK = 5;

    /** Live berakhir sekian detik setelah peta terakhir diperbarui (peta ditutup). */
    public const LAMA = 120;

    public static function tandaiSemua(): void
    {
        Cache::put('live:semua', now()->getTimestamp(), self::LAMA);
    }

    public static function tandai(?int $truckId): void
    {
        if ($truckId) {
            Cache::put('live:truk:'.$truckId, now()->getTimestamp(), self::LAMA);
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
}
