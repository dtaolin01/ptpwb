<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Cari titik lokasi pelanggan lama yang belum punya koordinat (dari alamatnya).
|   php artisan pelanggan:lokasi
*/
Artisan::command('pelanggan:lokasi {--semua : Cari ulang semua pelanggan}', function () {
    $q = \App\Models\Pelanggan::query();
    if (! $this->option('semua')) {
        $q->whereNull('lat');
    }

    $daftar = $q->get();
    $this->info("Mencari lokasi {$daftar->count()} pelanggan...");

    foreach ($daftar as $pl) {
        $ok = \App\Http\Controllers\PelangganController::isiLokasi($pl);
        $this->line(($ok ? '  ✓ ' : '  ✗ ').$pl->nama.($ok ? " ({$pl->lat}, {$pl->lng})" : ' — tidak ditemukan, atur manual di peta'));
        sleep(1);   // aturan Nominatim: maks. 1 permintaan/detik
    }
})->purpose('Isi titik lokasi pelanggan dari alamat');

/*
| Kosongkan data operasional: Supir, Truck, Pelanggan, Tracking (beserta langkah,
| riwayat lokasi, dan login aplikasi supir). Akun admin, isi halaman website
| (layanan, kontak, pesan masuk), dan Lokasi Pabrik TIDAK dihapus.
|   php artisan data:kosongkan
*/
Artisan::command('data:kosongkan {--force : Tanpa konfirmasi}', function () {
    $tabel = [
        'tracking_events' => 'Langkah perjalanan',
        'lokasi_truk'     => 'Riwayat lokasi truk',
        'notifikasi_pabrik' => 'Notifikasi checker',
        'supir_tokens'    => 'Login aplikasi supir',
        'pengiriman'      => 'Tracking / pengiriman',
        'trucks'          => 'Truck',
        'supir'           => 'Supir',
        'pelanggan'       => 'Pelanggan',
    ];

    $this->warn('Data berikut akan DIHAPUS PERMANEN:');
    foreach ($tabel as $t => $nama) {
        $jumlah = \Illuminate\Support\Facades\Schema::hasTable($t) ? \Illuminate\Support\Facades\DB::table($t)->count() : 0;
        $this->line(sprintf('  - %-24s %d baris', $nama, $jumlah));
    }
    $this->line('Tidak dihapus: akun admin, layanan, kontak, pesan masuk, Lokasi Pabrik.');

    if (! $this->option('force') && ! $this->confirm('Yakin hapus semua data di atas?', false)) {
        $this->info('Dibatalkan.');

        return;
    }

    // TRUNCATE: data kosong + nomor ID mulai dari 1 lagi
    \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
    foreach (array_keys($tabel) as $t) {
        if (\Illuminate\Support\Facades\Schema::hasTable($t)) {
            \Illuminate\Support\Facades\DB::table($t)->truncate();
        }
    }
    \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();

    $this->info('Selesai. Supir, Truck, Pelanggan, dan Tracking sekarang kosong.');
})->purpose('Hapus semua data Supir, Truck, Pelanggan, dan Tracking');

/*
| Cadangan darurat dari SSH: setujui akun (mis. kalau akun pemilik belum disetujui).
|   php artisan akun:setujui darrentaolin
*/
Artisan::command('akun:setujui {username}', function (string $username) {
    $user = \App\Models\User::where('username', $username)->orWhere('email', $username)->first();
    if (! $user) {
        $this->error("Akun '{$username}' tidak ditemukan.");

        return 1;
    }
    $user->update(['disetujui' => true, 'disetujui_at' => now()]);
    $this->info("Akun {$user->label} disetujui.");
})->purpose('Setujui akun admin dari terminal');

// Hapus foto bukti pengiriman lama supaya ruang hosting tidak penuh (berkas ikut dihapus).
Artisan::command('bukti:bersihkan {--bulan=12 : hapus foto yang lebih tua dari sekian bulan}', function () {
    $batas = now()->subMonths(max(1, (int) $this->option('bulan')));
    $n = 0;
    \App\Models\BuktiFoto::where('created_at', '<', $batas)->chunkById(200, function ($daftar) use (&$n) {
        foreach ($daftar as $f) {
            $f->delete();
            $n++;
        }
    });
    $this->info("$n foto bukti dihapus (lebih tua dari {$batas->format('d M Y')}).");
})->purpose('Hapus foto bukti pengiriman yang sudah lama');

\Illuminate\Support\Facades\Schedule::command('bukti:bersihkan --bulan=12')->monthly();

// Penjaga pelacakan: bangunkan HP supir yang sedang membawa pesanan tapi lokasinya >15 menit tidak masuk.
Artisan::command('pelacakan:penjaga', function () {
    $n = \App\Support\Live::penjaga();
    $this->info("$n HP supir dibangunkan.");
})->purpose('Bangunkan HP supir yang lokasinya lama tidak masuk (Firebase)');

\Illuminate\Support\Facades\Schedule::command('pelacakan:penjaga')->everyFiveMinutes()->withoutOverlapping();
