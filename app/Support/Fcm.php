<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Firebase Cloud Messaging (FCM HTTP v1) untuk "membangunkan" HP supir seperti Life360:
 * saat admin membuka peta, server mengirim sinyal prioritas tinggi → HP supir yang sedang
 * tidur / aplikasinya tertutup langsung mengirim lokasi dan masuk mode live.
 *
 * Dua berkas dari Firebase Console disimpan di website (menu "Bangunkan HP Supir"):
 *  - fcm_akun_layanan : service account JSON (rahasia, disimpan terenkripsi) → untuk MENGIRIM sinyal
 *  - fcm_klien        : google-services.json → nilai publiknya dikirim ke aplikasi supir supaya
 *                       Firebase di HP bisa menyala tanpa membangun ulang aplikasi.
 */
class Fcm
{
    public const PAKET_SUPIR = 'com.pwb.app';

    /* ---------------- Konfigurasi ---------------- */

    /** Service account (array) atau null bila belum diatur / rusak. */
    public static function akunLayanan(): ?array
    {
        $simpan = Pengaturan::ambil('fcm_akun_layanan');
        if (! $simpan) {
            return null;
        }
        try {
            $a = json_decode(Crypt::decryptString($simpan), true);
        } catch (\Throwable) {
            return null;
        }

        return is_array($a) && ! empty($a['client_email']) && ! empty($a['private_key']) && ! empty($a['project_id']) ? $a : null;
    }

    /** Nilai Firebase untuk aplikasi supir (dari google-services.json) atau null. */
    public static function opsiAplikasi(): ?array
    {
        $o = json_decode((string) Pengaturan::ambil('fcm_klien'), true);

        return is_array($o) && ! empty($o['app_id']) && ! empty($o['api_key']) && ! empty($o['project_id']) && ! empty($o['sender_id']) ? $o : null;
    }

    public static function aktif(): bool
    {
        return self::akunLayanan() !== null && self::opsiAplikasi() !== null;
    }

    /**
     * Periksa & simpan service account JSON.
     *
     * @return string|null pesan galat, null bila berhasil
     */
    public static function simpanAkunLayanan(string $json): ?string
    {
        $a = json_decode($json, true);
        if (! is_array($a) || ($a['type'] ?? '') !== 'service_account' || empty($a['private_key']) || empty($a['client_email']) || empty($a['project_id'])) {
            return 'Berkas bukan "service account" Firebase. Unduh dari Project settings → Service accounts → Generate new private key.';
        }
        if (! openssl_pkey_get_private($a['private_key'])) {
            return 'Kunci di dalam berkas service account tidak bisa dibaca.';
        }
        $klien = self::opsiAplikasi();
        if ($klien && $klien['project_id'] !== $a['project_id']) {
            return 'Service account dari project "'.$a['project_id'].'", sedangkan google-services.json dari project "'.$klien['project_id'].'". Pakai berkas dari project yang sama.';
        }
        Pengaturan::simpan('fcm_akun_layanan', Crypt::encryptString(json_encode([
            'project_id'   => $a['project_id'],
            'client_email' => $a['client_email'],
            'private_key'  => $a['private_key'],
            'token_uri'    => $a['token_uri'] ?? 'https://oauth2.googleapis.com/token',
        ])));
        Cache::forget('fcm:akses');

        return null;
    }

    /**
     * Ambil nilai untuk aplikasi PWB Supir dari google-services.json.
     *
     * @return string|null pesan galat, null bila berhasil
     */
    public static function simpanKlien(string $json): ?string
    {
        $g = json_decode($json, true);
        $proyek = $g['project_info'] ?? null;
        if (! is_array($g) || ! is_array($proyek) || empty($g['client'])) {
            return 'Berkas bukan google-services.json. Unduh dari Project settings → Your apps → aplikasi Android "'.self::PAKET_SUPIR.'".';
        }
        $klien = collect($g['client'])->first(
            fn ($c) => ($c['client_info']['android_client_info']['package_name'] ?? '') === self::PAKET_SUPIR
        );
        if (! $klien) {
            return 'Di google-services.json belum ada aplikasi Android dengan nama paket '.self::PAKET_SUPIR.'. Tambahkan aplikasi Android itu di Firebase lalu unduh ulang berkasnya.';
        }
        $opsi = [
            'project_id' => $proyek['project_id'] ?? null,
            'sender_id'  => $proyek['project_number'] ?? null,
            'app_id'     => $klien['client_info']['mobilesdk_app_id'] ?? null,
            'api_key'    => $klien['api_key'][0]['current_key'] ?? null,
        ];
        if (in_array(null, $opsi, true)) {
            return 'Isi google-services.json tidak lengkap. Unduh ulang dari Firebase Console.';
        }
        $akun = self::akunLayanan();
        if ($akun && $akun['project_id'] !== $opsi['project_id']) {
            return 'google-services.json dari project "'.$opsi['project_id'].'", sedangkan service account dari project "'.$akun['project_id'].'". Pakai berkas dari project yang sama.';
        }
        Pengaturan::simpan('fcm_klien', json_encode($opsi));

        return null;
    }

    public static function hapus(): void
    {
        Pengaturan::where('kunci', 'like', 'fcm_%')->delete();
        Cache::forget('fcm:akses');
    }

    /* ---------------- Mengirim ---------------- */

    /** Token akses OAuth Google (berlaku 1 jam, disimpan 50 menit). */
    public static function tokenAkses(): ?string
    {
        $akun = self::akunLayanan();
        if (! $akun) {
            return null;
        }

        return Cache::remember('fcm:akses', 50 * 60, function () use ($akun) {
            $b64 = fn ($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $kini = time();
            $isi = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64(json_encode([
                'iss'   => $akun['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => $akun['token_uri'],
                'iat'   => $kini,
                'exp'   => $kini + 3600,
            ]));
            if (! openssl_sign($isi, $ttd, $akun['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new \RuntimeException('Gagal menandatangani token Firebase.');
            }
            $res = Http::asForm()->timeout(10)->post($akun['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $isi.'.'.$b64($ttd),
            ]);
            if (! $res->successful() || ! $res->json('access_token')) {
                throw new \RuntimeException('Google menolak service account: '.($res->json('error_description') ?? $res->status()));
            }

            return $res->json('access_token');
        });
    }

    /**
     * Kirim pesan data prioritas tinggi ke satu HP.
     *
     * @return string 'ok' | 'tidak_terdaftar' (token kedaluwarsa / aplikasi dihapus) | 'gagal'
     */
    public static function kirim(string $tokenHp, array $data, int $ttlDetik = 60): string
    {
        try {
            $akses = self::tokenAkses();
            if (! $akses) {
                return 'gagal';
            }
            $proyek = self::akunLayanan()['project_id'];
            $res = Http::withToken($akses)->timeout(8)->post(
                "https://fcm.googleapis.com/v1/projects/{$proyek}/messages:send",
                ['message' => [
                    'token'   => $tokenHp,
                    'data'    => array_map('strval', $data),
                    'android' => ['priority' => 'HIGH', 'ttl' => $ttlDetik.'s'],
                ]]
            );
            if ($res->successful()) {
                return 'ok';
            }
            $kode = $res->json('error.details.0.errorCode') ?? $res->json('error.status');
            if ($res->status() === 404 || in_array($kode, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
                return 'tidak_terdaftar';
            }
            if ($res->status() === 401) {
                Cache::forget('fcm:akses');
            }
            Log::warning('FCM gagal', ['status' => $res->status(), 'kode' => $kode]);
        } catch (\Throwable $e) {
            Log::warning('FCM galat: '.$e->getMessage());
        }

        return 'gagal';
    }
}
