@extends('layouts.app')

@section('title', 'Kebijakan Privasi | Putra Wijaya Berjaya')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pwb-privasi.css') }}?v={{ filemtime(public_path('css/pwb-privasi.css')) }}">
@endpush

@section('content')
{{--
    Kebijakan privasi website & aplikasi PWB Supir, PWB Admin, PWB Checker.
    Dipakai sebagai URL kebijakan privasi di Google Play Console.
    Bila cara aplikasi mengumpulkan / membagikan data berubah, perbarui halaman ini + tanggalnya.
--}}
<section class="privasi">
    <div class="privasi-inner">
        <div class="privasi-label"><span></span> Kebijakan Privasi</div>
        <h1>Kebijakan Privasi</h1>
        <p class="privasi-tanggal">Berlaku sejak 8 Desember 2026</p>

        <p>
            Kebijakan ini menjelaskan data apa yang dikumpulkan PT Putra Wijaya Berjaya ("PWB", "kami") melalui
            website <b>putrawijayaberjaya.com</b> dan aplikasi Android <b>PWB Supir</b>, <b>PWB Admin</b>, dan
            <b>PWB Checker</b>, untuk apa data itu dipakai, dan hak Anda atasnya.
        </p>
        <p>
            Aplikasi PWB adalah aplikasi kerja internal untuk supir, staf, dan petugas muat PWB. Akun hanya dibuat
            atau disetujui oleh PWB; aplikasi tidak ditujukan untuk umum maupun anak-anak.
        </p>

        <h2>1. Data yang kami kumpulkan</h2>

        <h3>Aplikasi PWB Supir</h3>
        <ul>
            <li><b>Identitas kerja:</b> nama, nomor telepon, dan truk (plat nomor) yang Anda kemudikan, untuk login.</li>
            <li>
                <b>Lokasi akurat (GPS), termasuk di latar belakang:</b> selama Anda login dan bertugas, aplikasi mengirim
                lokasi truk secara berkala, juga ketika aplikasi ditutup atau layar mati. Lokasi dipakai untuk
                pelacakan pengiriman, perkiraan waktu tiba, dan deteksi masuk/keluar pabrik. Aplikasi menampilkan
                notifikasi tetap selama pelacakan aktif. Pelacakan berhenti saat Anda keluar (logout) dari aplikasi.
            </li>
            <li>
                <b>Foto bukti pengiriman:</b> foto yang Anda ambil dengan kamera atau pilih dari galeri, beserta waktu
                dan lokasi pengambilannya. Foto diperkecil dan diberi keterangan tanggal, jam, alamat, dan logo PWB.
                Aplikasi tidak membaca foto lain di galeri Anda.
            </li>
            <li><b>Token notifikasi perangkat (Firebase):</b> agar sistem bisa meminta HP mengirim lokasi terbaru saat admin membuka peta armada.</li>
        </ul>

        <h3>Aplikasi PWB Admin dan PWB Checker</h3>
        <ul>
            <li><b>Akun:</b> username dan/atau email serta password (disimpan dalam bentuk terenkripsi/hash).</li>
            <li><b>Data operasional</b> yang Anda masukkan atau lihat: pengiriman, pelanggan, barang, armada, dan status muat.</li>
        </ul>

        <h3>Website</h3>
        <ul>
            <li><b>Formulir kontak:</b> nama, email/telepon, dan pesan yang Anda kirim.</li>
            <li><b>Pelacakan pengiriman &amp; surat jalan:</b> penerima dapat menandatangani surat jalan secara online; kami menyimpan nama penanda tangan, gambar tanda tangan, waktu, dan alamat IP sebagai bukti penerimaan.</li>
            <li><b>Data pelanggan</b> untuk pengiriman: nama, alamat, nomor WhatsApp, dan titik lokasi tujuan.</li>
            <li><b>Cookie sesi</b> yang diperlukan agar login dashboard berfungsi. Kami tidak memakai cookie iklan atau pelacak pihak ketiga.</li>
        </ul>

        <h2>2. Untuk apa data dipakai</h2>
        <ul>
            <li>Menjalankan dan memantau pengiriman, termasuk peta armada untuk admin PWB.</li>
            <li>Mengirim surat jalan dan informasi pengiriman ke pelanggan melalui WhatsApp.</li>
            <li>Bukti serah terima barang (foto dan tanda tangan penerima).</li>
            <li>Keamanan akun, misalnya membatasi percobaan login yang salah.</li>
        </ul>
        <p>Kami <b>tidak menjual</b> data pribadi dan <b>tidak memakainya untuk iklan</b>.</p>

        <h2>3. Pihak lain yang memproses data</h2>
        <p>Untuk menjalankan layanan, sebagian data diproses oleh penyedia berikut, hanya sebatas yang dibutuhkan:</p>
        <ul>
            <li><b>Google Firebase Cloud Messaging</b>: mengirim sinyal ke HP supir (token perangkat).</li>
            <li><b>Fonnte</b> (layanan WhatsApp): mengirim pesan surat jalan ke nomor WhatsApp pelanggan.</li>
            <li><b>OpenStreetMap / Nominatim</b>: menampilkan peta dan mengubah koordinat menjadi alamat (koordinat dikirim tanpa nama orang).</li>
            <li><b>Penyedia server (VPS)</b> tempat website dan database PWB berjalan.</li>
        </ul>
        <p>Data juga dapat dibuka bila diwajibkan oleh hukum atau permintaan resmi aparat yang berwenang.</p>

        <h2>4. Penyimpanan dan keamanan</h2>
        <ul>
            <li>Data dikirim melalui koneksi terenkripsi (HTTPS) dan disimpan di server PWB.</li>
            <li>Foto bukti pengiriman dihapus otomatis setelah <b>12 bulan</b>.</li>
            <li>Riwayat lokasi, data pengiriman, dan tanda tangan disimpan selama diperlukan untuk catatan operasional dan administrasi perusahaan.</li>
            <li>Akses dashboard hanya untuk akun yang disetujui pemilik, dengan password ter-hash dan pembatasan percobaan login.</li>
        </ul>

        <h2>5. Hak Anda</h2>
        <p>
            Sesuai Undang-Undang No. 27 Tahun 2022 tentang Pelindungan Data Pribadi, Anda dapat meminta untuk melihat,
            memperbaiki, atau menghapus data pribadi Anda, termasuk menghapus akun aplikasi. Hubungi kami melalui
            kontak di bawah; permintaan akan diproses paling lambat 30 hari. Sebagian data dapat tetap kami simpan bila
            diwajibkan hukum atau untuk catatan transaksi pengiriman.
        </p>
        <p>
            Anda juga dapat menghentikan pengumpulan lokasi kapan saja dengan keluar (logout) dari aplikasi PWB Supir
            atau mencabut izin lokasi di pengaturan HP. Tanpa izin lokasi, fitur pelacakan pengiriman tidak dapat berjalan.
        </p>

        <h2>6. Perubahan kebijakan</h2>
        <p>Kebijakan ini dapat diperbarui. Versi terbaru selalu ada di halaman ini beserta tanggal berlakunya.</p>

        <h2>7. Hubungi kami</h2>
        <div class="privasi-kontak">
            <p><b>PT Putra Wijaya Berjaya</b><br>Jl. Raya Simpang Pasir RT 29, Samarinda, Kalimantan Timur</p>
            <p>
                Email: <a href="mailto:putrawijaya.berjaya@gmail.com">putrawijaya.berjaya@gmail.com</a><br>
                Telepon / WhatsApp: <a href="https://wa.me/6285218815858">+62 852-1881-5858</a>
            </p>
        </div>
    </div>
</section>
@endsection
