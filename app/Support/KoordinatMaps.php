<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Ambil koordinat dari teks yang ditempel admin:
 *  - "-0.5525, 117.1539"
 *  - link Google Maps lengkap (…/place/…/@lat,lng… atau …!3dLAT!4dLNG…)
 *  - link pendek maps.app.goo.gl / goo.gl/maps (diikuti dulu ke link lengkap)
 */
class KoordinatMaps
{
    /** @return array{0: float, 1: float}|null */
    public static function dari(string $teks): ?array
    {
        $teks = trim($teks);

        if (preg_match('~^(-?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)$~', $teks, $m)) {
            return self::sah((float) $m[1], (float) $m[2]);
        }

        if (preg_match('~^https?://(maps\.app\.goo\.gl|goo\.gl/maps)/~i', $teks)) {
            $teks = self::ikuti($teks) ?? $teks;
        }

        // Titik tempat (lebih tepat) didahulukan daripada tengah tampilan peta (@lat,lng)
        if (preg_match('~!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)~', $teks, $m)
            || preg_match('~@(-?\d+\.\d+),(-?\d+\.\d+)~', $teks, $m)
            || preg_match('~[?&](?:q|query|ll)=(-?\d+\.\d+)(?:,|%2C)(-?\d+\.\d+)~i', $teks, $m)) {
            return self::sah((float) $m[1], (float) $m[2]);
        }

        return null;
    }

    /** Ikuti pengalihan link pendek (maks. 3 kali) dan kembalikan link akhirnya. */
    private static function ikuti(string $url): ?string
    {
        for ($i = 0; $i < 3; $i++) {
            try {
                $res = Http::withoutRedirecting()->timeout(8)->get($url);
            } catch (\Throwable) {
                return null;
            }
            $ke = $res->header('Location');
            if (! $ke) {
                return $url;
            }
            $url = $ke;
            if (str_contains($url, '!3d') || str_contains($url, '/@')) {
                return $url;
            }
        }

        return $url;
    }

    private static function sah(float $lat, float $lng): ?array
    {
        return ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180 && ($lat != 0.0 || $lng != 0.0)) ? [$lat, $lng] : null;
    }
}
