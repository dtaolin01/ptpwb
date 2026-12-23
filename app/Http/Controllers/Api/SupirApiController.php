<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LokasiTruk;
use App\Models\Pengiriman;
use App\Models\SupirToken;
use App\Models\Truck;
use App\Support\DeteksiPabrik;
use App\Support\FotoBukti;
use App\Support\PetaPengiriman;
use App\Support\Pelacakan;
use App\Support\ProgresPengiriman;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * API untuk aplikasi Android supir.
 *
 *   POST /api/supir/login              telepon + plat         -> token
 *   GET  /api/supir/pesanan            pesanan aktif truk ini
 *   POST /api/supir/lokasi             lat, lng (tiap 30 menit)
 *   POST /api/supir/pesanan/{id}/selesai
 *   POST /api/supir/logout
 *
 * Semua data (nama supir, plat, perusahaan tujuan, muatan) diambil dari
 * data yang diatur admin: menu Supir, Truck & Supir, dan Tracking.
 */
class SupirApiController extends Controller
{

    public function login(Request $request)
    {
        $data = $request->validate([
            'telepon' => ['required', 'string', 'max:30'],
            'plat'    => ['required', 'string', 'max:20'],
        ], [], ['telepon' => 'nomor telepon', 'plat' => 'plat nomor']);

        $telepon = self::normalTelepon($data['telepon']);
        $plat = self::normalPlat($data['plat']);

        $truck = Truck::with('supir')->get()
            ->first(fn (Truck $t) => self::normalPlat($t->plat) === $plat);

        if (! $truck || ! $truck->supir || self::normalTelepon((string) $truck->supir->telepon) !== $telepon || $telepon === '') {
            return response()->json([
                'message' => 'Nomor telepon atau plat nomor tidak cocok. Hubungi admin bila data Anda belum terdaftar.',
            ], 422);
        }

        $plain = Str::random(60);

        SupirToken::create([
            'supir_id'         => $truck->supir_id,
            'truck_id'         => $truck->id,
            'token'            => hash('sha256', $plain),
            'terakhir_dipakai' => now(),
        ]);

        return response()->json([
            'token' => $plain,
            'supir' => ['id' => $truck->supir->id, 'nama' => $truck->supir->nama],
            'truck' => ['id' => $truck->id, 'plat' => $truck->plat, 'jenis' => $truck->jenis],
            'pelacakan' => Pelacakan::untukAplikasi($truck->id),
        ]);
    }

    public function pesanan(Request $request)
    {
        $truck = $request->attributes->get('truck');
        $p = $this->pesananAktif($truck);

        return response()->json([
            'supir'   => ['nama' => $request->attributes->get('supir')->nama],
            'truck'   => ['plat' => $truck->plat, 'jenis' => $truck->jenis],
            'pesanan' => $p ? $this->formatPesanan($p) : null,
            'pelacakan' => Pelacakan::untukAplikasi($truck->id),
        ]);
    }

    /** Simpan laporan kondisi HP (paling sering tiap 5 menit, cukup untuk Peta Armada). */
    private function simpanKondisiHp(Request $request, ?array $kondisi): void
    {
        $token = $request->attributes->get('supir_token');
        if (! $token || ! $kondisi) {
            return;
        }
        $bersih = [];
        foreach (['izin_latar', 'gps', 'baterai_bebas', 'hemat_daya', 'layanan', 'dibatasi'] as $k) {
            if (array_key_exists($k, $kondisi)) {
                $bersih[$k] = filter_var($kondisi[$k], FILTER_VALIDATE_BOOLEAN);
            }
        }
        foreach (['versi', 'hp', 'android', 'sumber'] as $k) {
            if (isset($kondisi[$k]) && is_scalar($kondisi[$k])) {
                $bersih[$k] = mb_substr((string) $kondisi[$k], 0, 60);
            }
        }
        if ($bersih !== ($token->kondisi_hp ?? []) || ! $token->kondisi_hp_at || $token->kondisi_hp_at->lt(now()->subMinutes(5))) {
            $token->forceFill(['kondisi_hp' => $bersih, 'kondisi_hp_at' => now()])->save();
        }
    }

    public function lokasi(Request $request)
    {
        $data = $request->validate([
            'lat'     => ['required', 'numeric', 'between:-90,90'],
            'lng'     => ['required', 'numeric', 'between:-180,180'],
            'akurasi' => ['nullable', 'numeric', 'min:0'],
            'waktu'   => ['nullable', 'integer'],          // epoch millis dari HP
            'kondisi' => ['nullable', 'array'],            // kondisi HP (izin, baterai, GPS) dari aplikasi 4.3.13+
        ]);

        $this->simpanKondisiHp($request, $data['kondisi'] ?? null);

        $truck = $request->attributes->get('truck');
        $p = $this->pesananAktif($truck);
        $statusAwal = $p?->status;

        // Waktu dari HP dipakai kalau masuk akal (tidak di masa depan / terlalu lama)
        // Epoch dari HP selalu UTC → ubah ke zona waktu website (WITA) sebelum disimpan
        $waktu = isset($data['waktu'])
            ? Carbon::createFromTimestampMs($data['waktu'])->setTimezone(config('app.timezone'))
            : now();
        if ($waktu->isFuture() || $waktu->lt(now()->subDays(2))) {
            $waktu = now();
        }

        $interval = DB::transaction(function () use ($data, $truck, $p, $waktu) {
            // Notifikasi untuk aplikasi Checker: truk mendekati / tiba di / keluar dari pabrik
            // (dibandingkan dengan lokasi sebelumnya, jadi dipanggil sebelum lokasi baru disimpan)
            DeteksiPabrik::periksa($truck->loadMissing('supir'), (float) $data['lat'], (float) $data['lng'], $waktu, $p);

            LokasiTruk::create([
                'truck_id'      => $truck->id,
                'pengiriman_id' => $p?->id,
                'lat'           => $data['lat'],
                'lng'           => $data['lng'],
                'akurasi'       => $data['akurasi'] ?? null,
                'waktu'         => $waktu,
            ]);

            // Posisi truk di peta + status perjalanan maju otomatis
            // (menuju pabrik → muat → pengiriman → tiba)
            $interval = $p
                ? ProgresPengiriman::proses($p, (float) $data['lat'], (float) $data['lng'], $waktu)
                : ProgresPengiriman::INTERVAL_NORMAL;

            // Dekat pabrik (dengan atau tanpa pesanan) → pantau tiap 15 menit untuk checker
            return DeteksiPabrik::dekatPabrik((float) $data['lat'], (float) $data['lng'])
                ? min($interval, ProgresPengiriman::INTERVAL_DEKAT)
                : $interval;
        });

        $p?->refresh();

        // Dorong ke Peta Armada yang sedang terbuka (website & aplikasi Admin) lewat server realtime
        \App\Support\Realtime::lokasi($truck->id, (float) $data['lat'], (float) $data['lng'], $waktu, isset($data['akurasi']) ? (float) $data['akurasi'] : null);
        if ($p && $p->status !== $statusAwal) {
            \App\Support\Realtime::segarkan('status pesanan');
        }

        return response()->json([
            'message'       => 'Lokasi tersimpan.',
            'pengiriman_id' => $p?->id,
            'status'        => $p?->status,
            'status_label'  => $p?->status_label,
            // Aplikasi mengirim lokasi berikutnya setelah sekian menit
            // (15 menit saat dekat pabrik/tujuan, selain itu 30 menit)
            'interval_menit' => $interval,
            // Pengaturan pelacakan terbaru (diatur admin di website, tanpa perlu update aplikasi)
            'pelacakan'      => Pelacakan::untukAplikasi($truck->id),
        ]);
    }

    public function selesai(Request $request, int $id)
    {
        $truck = $request->attributes->get('truck');

        $p = Pengiriman::where('id', $id)
            ->where('truck_id', $truck->id)
            ->whereIn('status', Pengiriman::STATUS_AKTIF)
            ->first();

        if (! $p) {
            return response()->json(['message' => 'Pesanan tidak ditemukan atau sudah selesai.'], 404);
        }

        DB::transaction(function () use ($p, $truck) {
            ProgresPengiriman::selesai($p);
            $truck->update(['status' => 'tersedia']);
        });

        return response()->json(['message' => 'Pesanan '.$p->no_resi.' selesai.']);
    }

    /** Pesanan truk ini yang masih boleh diberi foto: aktif, atau selesai ≤ 2 hari lalu. */
    private function pesananUntukFoto(Request $request, int $id): ?Pengiriman
    {
        return Pengiriman::where('id', $id)
            ->where('truck_id', $request->attributes->get('truck')->id)
            ->where(fn ($q) => $q->whereIn('status', Pengiriman::STATUS_AKTIF)
                ->orWhere('updated_at', '>=', now()->subDays(2)))
            ->first();
    }

    /** Supir mengirim foto bukti pengiriman (barang sampai / surat jalan diterima). */
    public function kirimFoto(Request $request, int $id)
    {
        $p = $this->pesananUntukFoto($request, $id);
        if (! $p) {
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $request->validate([
            'foto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'lat'  => ['nullable', 'numeric', 'between:-90,90'],
            'lng'  => ['nullable', 'numeric', 'between:-180,180'],
            'waktu' => ['nullable', 'integer'],     // epoch millis saat foto diambil (dari HP)
        ], [
            'foto.required' => 'Foto belum dipilih.',
            'foto.image'    => 'File harus berupa foto.',
            'foto.mimes'    => 'Format foto harus JPG, PNG, atau WebP.',
            'foto.max'      => 'Ukuran foto maksimal 10 MB.',
        ]);

        if ($p->buktiFoto()->count() >= FotoBukti::MAKS) {
            return response()->json(['message' => 'Maksimal '.FotoBukti::MAKS.' foto per pesanan. Hapus foto lama dulu.'], 422);
        }

        try {
            $lat = $request->filled(['lat', 'lng']) ? $request->float('lat') : null;
            $lng = $lat !== null ? $request->float('lng') : null;
            $waktu = $request->filled('waktu') ? Carbon::createFromTimestampMs((int) $request->input('waktu')) : null;
            if ($waktu && ($waktu->gt(now()->addMinutes(5)) || $waktu->lt(now()->subDays(3)))) {
                $waktu = null;   // jam HP salah → pakai waktu server
            }
            $foto = FotoBukti::simpan($p, $request->file('foto'), $lat, $lng, $waktu);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Foto tidak bisa diproses, coba ambil ulang.'], 422);
        }

        if ($p->buktiFoto()->count() === 1) {
            rescue(fn () => \App\Models\AdminNotifikasi::create([
                'jenis' => 'status', 'judul' => 'Foto bukti pengiriman',
                'isi' => collect([$p->truck?->plat, $p->no_resi, $p->pelanggan?->nama])->filter()->implode(' · '),
                'pengiriman_id' => $p->id, 'truck_id' => $p->truck_id,
            ]));
        }

        return response()->json([
            'message'    => 'Foto bukti terkirim.',
            'foto'       => $foto->keArray(),
            'foto_bukti' => $p->buktiFoto()->get()->map->keArray()->values(),
        ], 201);
    }

    public function hapusFoto(Request $request, int $id, int $foto)
    {
        $p = $this->pesananUntukFoto($request, $id);
        $f = $p?->buktiFoto()->whereKey($foto)->first();
        if (! $f) {
            return response()->json(['message' => 'Foto tidak ditemukan.'], 404);
        }
        $f->delete();

        return response()->json(['message' => 'Foto dihapus.', 'foto_bukti' => $p->buktiFoto()->get()->map->keArray()->values()]);
    }

    /**
     * Simpan token Firebase HP ini, supaya HP bisa "dibangunkan" saat admin membuka peta
     * walau aplikasi tertutup / HP sedang tidur.
     */
    public function fcm(Request $request)
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255']]);
        $token = $request->attributes->get('supir_token');

        // Satu HP = satu token Firebase; lepaskan dari sesi login lama di HP yang sama
        \App\Models\SupirToken::where('fcm_token', $data['token'])->whereKeyNot($token->id)
            ->update(['fcm_token' => null, 'fcm_dibangunkan_at' => null]);
        $token->forceFill(['fcm_token' => $data['token']])->save();

        return response()->json(['message' => 'OK']);
    }

    public function logout(Request $request)
    {
        $request->attributes->get('supir_token')->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    /* ------------------------------------------------------------------ */

    private function pesananAktif(Truck $truck): ?Pengiriman
    {
        return Pengiriman::with(['pelanggan', 'truck.supir'])
            ->where('truck_id', $truck->id)
            ->whereIn('status', Pengiriman::STATUS_AKTIF)
            // Yang sedang berjalan didahulukan, lalu yang baru dibuat
            ->orderByRaw("CASE status WHEN 'muat' THEN 0 WHEN 'dalam_perjalanan' THEN 0 WHEN 'menuju_pabrik' THEN 0 WHEN 'tiba' THEN 0 WHEN 'menunggu' THEN 1 ELSE 2 END")
            ->orderByDesc('tanggal_kirim')
            ->orderByDesc('id')
            ->first();
    }

    private function formatPesanan(Pengiriman $p): array
    {
        $pabrik = \App\Support\Pabrik::data()['nama'];
        $keterangan = [
            'menunggu'         => $p->lewat_pabrik
                ? 'Pesanan baru. Muat dulu di '.$pabrik.'. Status berubah otomatis saat truk mulai jalan.'
                : 'Pesanan dalam kota, langsung ke tujuan. Status berubah otomatis saat truk mulai jalan.',
            'menuju_pabrik'    => 'Truk sedang menuju '.$pabrik.' untuk muat barang.',
            'muat'             => 'Truk sedang muat di '.$pabrik.'.',
            'dalam_perjalanan' => 'Pesanan sedang dalam perjalanan menuju tujuan.',
            'tiba'             => 'Truk sudah tiba di tujuan. Tekan "Selesaikan Pesanan" setelah bongkar muat.',
            'tertunda'         => 'Pengiriman tertunda. Hubungi admin bila perlu.',
        ];

        return [
            'id'                => $p->id,
            'no_resi'           => $p->no_resi,
            'asal'              => $p->asal,
            'tujuan'            => $p->tujuan,
            'status'            => $p->status,
            'status_label'      => $p->status_label,
            'status_keterangan' => $keterangan[$p->status] ?? '',
            'nama_supir'        => $p->truck?->supir?->nama,
            'plat'              => $p->truck?->plat,
            'perusahaan_tujuan' => $p->pelanggan?->nama,
            'muatan'            => \App\Support\SuratJalan::ringkasMuatan($p),
            // Foto bukti pengiriman yang sudah dikirim supir
            'foto_bukti'        => $p->buktiFoto()->get()->map->keArray()->values(),
            'maks_foto'         => FotoBukti::MAKS,
            'tanggal_kirim'     => $p->tanggal_kirim?->format('Y-m-d'),
            'estimasi_tiba'     => $p->estimasi_tiba?->format('Y-m-d'),
            'sudah_tiba'        => $p->status === 'tiba',
            'lewat_pabrik'      => $p->lewat_pabrik,
            'rute'              => $p->lewat_pabrik ? 'Lewat pabrik' : 'Dalam kota',
            'peta'              => PetaPengiriman::untuk($p),
        ];
    }

    /** 0812-3456 / +62 812 3456 / 62812... -> 08123456 */
    private static function normalTelepon(string $telepon): string
    {
        $angka = preg_replace('/\D/', '', $telepon);

        if (str_starts_with($angka, '62')) {
            $angka = '0'.substr($angka, 2);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '0'.$angka;
        }

        return $angka;
    }

    /** "b 9876 kz" -> "B9876KZ" */
    private static function normalPlat(string $plat): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $plat));
    }
}
