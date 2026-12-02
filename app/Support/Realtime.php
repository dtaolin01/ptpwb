<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Jembatan ke server realtime (folder realtime/, Express + WebSocket).
 *
 * - token(): izin sambung WebSocket untuk Peta Armada (website) & aplikasi PWB Admin.
 * - lokasi() / segarkan(): kirim kejadian ke server realtime, yang mendorongnya ke semua
 *   peta yang terbuka. Dikirim SETELAH jawaban ke HP supir terkirim, dengan batas waktu
 *   pendek: kalau server realtime mati, HP supir & website tetap berjalan seperti biasa
 *   (peta kembali memperbarui tiap 5 detik).
 */
class Realtime
{
    /** Masa berlaku token WebSocket (detik). Peta mengambil token baru di setiap pembaruan data. */
    public const TTL = 6 * 3600;

    public static function aktif(): bool
    {
        return strlen((string) config('services.realtime.rahasia')) >= 32;
    }

    /** Alamat WebSocket untuk browser / aplikasi (wss://domain/realtime) atau null. */
    public static function url(): ?string
    {
        if (! self::aktif()) {
            return null;
        }
        $url = config('services.realtime.ws');
        if ($url) {
            return $url;
        }
        $dasar = rtrim(config('app.url'), '/');

        return preg_replace('~^http~', 'ws', $dasar).'/realtime';
    }

    /** Token: base64url(JSON {sub, exp}).HMAC-SHA256 — diperiksa realtime/server.js. */
    public static function token(string $subjek, ?int $ttl = null): ?string
    {
        if (! self::aktif()) {
            return null;
        }
        $isi = self::b64(json_encode(['sub' => $subjek, 'exp' => time() + ($ttl ?? self::TTL)]));

        return $isi.'.'.self::b64(hash_hmac('sha256', $isi, config('services.realtime.rahasia'), true));
    }

    /** Data sambungan untuk halaman / aplikasi: {url, token} atau null bila tidak aktif. */
    public static function sambungan(string $subjek): ?array
    {
        return self::aktif() ? ['url' => self::url(), 'token' => self::token($subjek)] : null;
    }

    /** Lokasi truk baru masuk. */
    public static function lokasi(int $truckId, float $lat, float $lng, \DateTimeInterface $waktu, ?float $akurasi = null): void
    {
        self::siar([
            'tipe' => 'lokasi',
            'truk' => [
                'id'       => $truckId,
                'lat'      => round($lat, 7),
                'lng'      => round($lng, 7),
                'waktu_ms' => (int) ($waktu->format('U.u') * 1000),
                'akurasi'  => $akurasi !== null ? round($akurasi) : null,
            ],
        ]);
    }

    /** Ada perubahan selain posisi (status pesanan, pesanan baru, dll.) → peta mengambil data lengkap. */
    public static function segarkan(string $alasan = ''): void
    {
        self::siar(['tipe' => 'segarkan', 'alasan' => $alasan]);
    }

    private static function siar(array $pesan): void
    {
        if (! self::aktif()) {
            return;
        }
        $kirim = function () use ($pesan) {
            try {
                Http::withHeaders(['X-Rahasia' => config('services.realtime.rahasia')])
                    ->connectTimeout(1)->timeout(2)
                    ->post(rtrim(config('services.realtime.internal'), '/').'/internal/siar', $pesan);
            } catch (\Throwable $e) {
                Log::debug('Realtime tidak terjangkau: '.$e->getMessage());
            }
        };
        app()->runningInConsole() ? $kirim() : app()->terminating($kirim);
    }

    private static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }
}
