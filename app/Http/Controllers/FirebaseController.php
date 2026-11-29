<?php

namespace App\Http\Controllers;

use App\Models\SupirToken;
use App\Support\Fcm;
use App\Support\Live;
use Illuminate\Http\Request;

/**
 * Halaman admin "Bangunkan HP Supir": unggah 2 berkas Firebase supaya HP supir
 * langsung mengirim lokasi saat peta dibuka, walau aplikasinya tertutup / HP tidur.
 */
class FirebaseController extends Controller
{
    public function edit()
    {
        $hp = SupirToken::with(['truck', 'supir'])->whereNotNull('fcm_token')
            ->orderByDesc('terakhir_dipakai')->get()
            ->filter(fn ($t) => $t->truck && (int) $t->truck->supir_id === (int) $t->supir_id)
            ->unique('truck_id');

        return view('firebase', [
            'akun'  => Fcm::akunLayanan(),
            'klien' => Fcm::opsiAplikasi(),
            'aktif' => Fcm::aktif(),
            'hp'    => $hp,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'akun_layanan'    => ['nullable', 'file', 'max:20'],
            'google_services' => ['nullable', 'file', 'max:50'],
        ], [], ['akun_layanan' => 'berkas service account', 'google_services' => 'google-services.json']);

        if (! $request->hasFile('akun_layanan') && ! $request->hasFile('google_services')) {
            return back()->with('error', 'Pilih minimal satu berkas untuk diunggah.');
        }

        // google-services.json dulu, supaya pengecekan "project sama" bisa langsung jalan
        if ($request->hasFile('google_services')) {
            if ($galat = Fcm::simpanKlien((string) $request->file('google_services')->get())) {
                return back()->with('error', $galat);
            }
        }
        if ($request->hasFile('akun_layanan')) {
            if ($galat = Fcm::simpanAkunLayanan((string) $request->file('akun_layanan')->get())) {
                return back()->with('error', $galat);
            }
            try {
                Fcm::tokenAkses();
            } catch (\Throwable $e) {
                return back()->with('error', 'Berkas tersimpan, tetapi Google menolaknya: '.$e->getMessage());
            }
        }

        return back()->with('success', Fcm::aktif()
            ? 'Firebase aktif. HP supir terdaftar otomatis dalam beberapa menit (aplikasi PWB Supir harus versi terbaru).'
            : 'Berkas disimpan. Unggah juga berkas yang satunya supaya aktif.');
    }

    /** Uji coba: bangunkan semua HP sekarang (abaikan jeda). */
    public function tes()
    {
        if (! Fcm::aktif()) {
            return back()->with('error', 'Firebase belum aktif.');
        }
        Live::tandaiSemua();
        $n = Live::bangunkan(null, paksa: true);

        return back()->with($n > 0 ? 'success' : 'error', $n > 0
            ? "Sinyal terkirim ke {$n} HP. Lokasi truk di Peta Armada akan diperbarui dalam ±10–30 detik."
            : 'Tidak ada HP yang menerima sinyal. Pastikan supir sudah memperbarui aplikasi lalu membukanya sekali.');
    }

    public function hapus()
    {
        Fcm::hapus();

        return back()->with('success', 'Pengaturan Firebase dihapus.');
    }
}
