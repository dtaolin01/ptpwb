@extends('layoutsAdmin.app')

@section('page_title', 'Bangunkan HP Supir')
@section('title', 'Bangunkan HP Supir')
@section('subtitle', 'Seperti Life360: saat Peta Armada dibuka, HP supir langsung mengirim lokasi walau aplikasinya tertutup atau HP sedang tidur.')

@section('content')
    @php
        $label = 'mb-1 block text-sm font-bold text-pwb-navy';
        $file  = 'block w-full rounded-lg border border-pwb-line bg-white text-sm file:mr-3 file:rounded-l-lg file:border-0 file:bg-pwb-blue file:px-4 file:py-3 file:font-bold file:text-white';
    @endphp

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
            <form method="POST" action="{{ route('firebase.update') }}" enctype="multipart/form-data" class="rounded-xl border border-pwb-line bg-white p-6">
                @csrf @method('PUT')
                <h2 class="mb-1 font-bold text-pwb-navy"><i class="fa-solid fa-fire mr-2 text-amber-500"></i>Berkas Firebase</h2>
                <p class="mb-5 text-xs text-slate-500">
                    Status:
                    @if ($aktif)
                        <span class="rounded-full bg-green-100 px-2 py-0.5 font-bold text-green-700">Aktif — project {{ $klien['project_id'] }}</span>
                    @elseif ($akun || $klien)
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 font-bold text-amber-700">Baru satu berkas — unggah yang satunya</span>
                    @else
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 font-bold text-slate-600">Belum diatur</span>
                    @endif
                </p>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="google_services" class="{{ $label }}">
                            1. google-services.json
                            @if ($klien) <i class="fa-solid fa-circle-check ml-1 text-green-600"></i> @endif
                        </label>
                        <input id="google_services" name="google_services" type="file" accept=".json,application/json" class="{{ $file }}">
                        <p class="mt-1 text-[11px] text-slate-500">Dari aplikasi Android <b>com.pwb.app</b> di Firebase.</p>
                    </div>
                    <div>
                        <label for="akun_layanan" class="{{ $label }}">
                            2. Service account (kunci privat)
                            @if ($akun) <i class="fa-solid fa-circle-check ml-1 text-green-600"></i> @endif
                        </label>
                        <input id="akun_layanan" name="akun_layanan" type="file" accept=".json,application/json" class="{{ $file }}">
                        <p class="mt-1 text-[11px] text-slate-500">Disimpan terenkripsi. {{ $akun ? 'Tersimpan: '.$akun['client_email'] : '' }}</p>
                    </div>
                </div>

                <button type="submit" class="mt-5 rounded-lg bg-pwb-blue px-6 py-3 text-sm font-bold text-white hover:bg-blue-700">Unggah &amp; Simpan</button>
            </form>

            <div class="rounded-xl border border-pwb-line bg-white p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-pwb-navy"><i class="fa-solid fa-mobile-screen mr-2"></i>HP Supir Terdaftar</h2>
                        <p class="text-xs text-slate-500">HP terdaftar sendiri setelah aplikasi PWB Supir versi terbaru dibuka sekali.</p>
                    </div>
                    <form method="POST" action="{{ route('firebase.tes') }}">
                        @csrf
                        <button type="submit" @disabled(! $aktif) class="rounded-lg bg-green-600 px-5 py-3 text-sm font-bold text-white hover:bg-green-700 disabled:opacity-50">
                            <i class="fa-solid fa-bell mr-1"></i> Bangunkan semua sekarang
                        </button>
                    </form>
                </div>

                @if ($hp->isEmpty())
                    <p class="rounded-lg bg-slate-50 p-4 text-sm text-slate-600">Belum ada HP terdaftar.</p>
                @else
                    <div class="divide-y divide-pwb-line text-sm">
                        @foreach ($hp as $t)
                            <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                                <div>
                                    <p class="font-bold text-pwb-navy">{{ $t->truck->plat }}</p>
                                    <p class="text-xs text-slate-500">{{ $t->supir->nama }}</p>
                                </div>
                                <p class="text-xs text-slate-500">
                                    {{ $t->fcm_dibangunkan_at ? 'Terakhir dibangunkan '.$t->fcm_dibangunkan_at->diffForHumans() : 'Belum pernah dibangunkan' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($akun || $klien)
                <form method="POST" action="{{ route('firebase.hapus') }}" onsubmit="return confirm('Hapus pengaturan Firebase? HP supir tidak bisa dibangunkan lagi sampai berkas diunggah ulang.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-xs font-bold text-red-600 hover:underline">Hapus pengaturan Firebase</button>
                </form>
            @endif
        </div>

        <div class="rounded-xl border border-pwb-line bg-white p-6 text-sm">
            <h2 class="mb-3 font-bold text-pwb-navy"><i class="fa-solid fa-circle-info mr-2"></i>Cara memasang (gratis, ±10 menit, di komputer)</h2>
            <ol class="list-decimal space-y-2 pl-5 text-slate-700">
                <li>Buka <b>console.firebase.google.com</b>, login dengan akun Google kantor, lalu <b>Create a project</b> (nama bebas, mis. "PWB"). Google Analytics boleh dimatikan.</li>
                <li>Di halaman project, klik ikon <b>Android</b> untuk menambah aplikasi. Isi <b>Android package name</b>: <code class="rounded bg-slate-100 px-1">com.pwb.app</code> → <b>Register app</b>.</li>
                <li>Klik <b>Download google-services.json</b>. Lewati langkah lainnya (Next → Continue to console).</li>
                <li>Klik ⚙️ <b>Project settings</b> → tab <b>Service accounts</b> → <b>Generate new private key</b> → <b>Generate key</b>. Satu berkas JSON lagi terunduh.</li>
                <li>Unggah kedua berkas di formulir kiri, lalu <b>Simpan</b>.</li>
                <li>Pastikan HP supir sudah memakai aplikasi PWB Supir terbaru dan membukanya sekali. HP akan muncul di daftar "HP Supir Terdaftar".</li>
            </ol>
            <div class="mt-4 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                Berkas service account itu rahasia. Jangan dikirim lewat WhatsApp atau dibagikan ke orang lain; cukup diunggah di sini lalu hapus dari folder Unduhan.
            </div>
            <p class="mt-4 text-xs text-slate-500">
                Cara kerja: setiap Peta Armada (website atau aplikasi PWB Admin) dibuka, HP yang lokasinya tidak masuk lebih dari 45 detik dikirimi sinyal.
                HP langsung mengirim lokasi lalu mengirim tiap 5 detik selama peta terbuka.
            </p>
        </div>
    </div>
@endsection
