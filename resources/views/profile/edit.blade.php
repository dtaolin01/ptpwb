@extends('layoutsAdmin.app')

@section('page_title', 'Profil Saya')
@section('title', 'Profil Saya')
@section('subtitle', 'Ubah username / email dan ganti password akun Anda.')

@section('content')
    @php
        $label = 'mb-1 block text-sm font-bold text-pwb-navy';
        $input = 'w-full rounded-lg border border-pwb-line px-4 py-3 text-sm outline-none focus:border-pwb-blue';
    @endphp

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
        {{-- Informasi akun --}}
        <form method="POST" action="{{ route('profile.update') }}" class="rounded-xl border border-pwb-line bg-white p-6">
            @csrf @method('PATCH')
            <h2 class="mb-1 font-bold text-pwb-navy"><i class="fa-solid fa-id-badge mr-2"></i>Informasi Akun</h2>
            <p class="mb-5 text-xs text-slate-500">Masuk ke dashboard bisa dengan username atau email ini.</p>

            @if (session('status') === 'profile-updated')
                <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-semibold text-green-700"><i class="fa-solid fa-circle-check mr-1"></i> Profil tersimpan.</div>
            @endif

            <div class="space-y-4">
                <div>
                    <label for="username" class="{{ $label }}">Username</label>
                    <input id="username" name="username" value="{{ old('username', $user->username) }}" autocomplete="username" class="{{ $input }}">
                    @error('username') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="{{ $label }}">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" class="{{ $input }}">
                    @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    <p class="mt-1 text-[11px] text-slate-500">Isi email supaya bisa memakai fitur Lupa Password.</p>
                </div>
            </div>

            <button type="submit" class="mt-5 rounded-lg bg-pwb-blue px-6 py-3 text-sm font-bold text-white hover:bg-blue-700">Simpan</button>
        </form>

        {{-- Ganti password --}}
        <form method="POST" action="{{ route('password.update') }}" class="rounded-xl border border-pwb-line bg-white p-6">
            @csrf @method('PUT')
            <h2 class="mb-1 font-bold text-pwb-navy"><i class="fa-solid fa-key mr-2"></i>Ganti Password</h2>
            <p class="mb-5 text-xs text-slate-500">Minimal 8 karakter. Perangkat lain yang masih masuk dengan password lama akan otomatis keluar.</p>

            @if (session('status') === 'password-updated')
                <div class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm font-semibold text-green-700"><i class="fa-solid fa-circle-check mr-1"></i> Password diganti.</div>
            @endif

            <div class="space-y-4">
                @foreach ([['current_password', 'Password saat ini', 'current-password'], ['password', 'Password baru', 'new-password'], ['password_confirmation', 'Ulangi password baru', 'new-password']] as [$nama, $teks, $auto])
                    <div>
                        <label for="{{ $nama }}" class="{{ $label }}">{{ $teks }}</label>
                        <input id="{{ $nama }}" name="{{ $nama }}" type="password" autocomplete="{{ $auto }}" class="{{ $input }}">
                        @error($nama, 'updatePassword') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>

            <button type="submit" class="mt-5 rounded-lg bg-pwb-blue px-6 py-3 text-sm font-bold text-white hover:bg-blue-700">Ganti Password</button>
        </form>
    </div>
@endsection
