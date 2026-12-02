<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/**
 * Daftar akun admin (Laravel Breeze), disesuaikan PWB: email ATAU username,
 * dan akun baru TIDAK langsung masuk — menunggu persetujuan pemilik.
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $identifier = trim((string) $request->input('identifier'));
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        $kolom = $isEmail ? 'email' : 'username';
        $request->merge(['identifier' => $identifier]);

        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255', $isEmail ? 'email' : 'alpha_dash', Rule::unique(User::class, $kolom)],
            'password'   => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'identifier.unique'     => 'Email/username sudah terdaftar.',
            'identifier.alpha_dash' => 'Username hanya boleh huruf, angka, strip, dan underscore.',
            'password.min'          => 'Password minimal 8 karakter.',
            'password.confirmed'    => 'Konfirmasi password tidak sama.',
        ]);

        // Belum bisa login sampai disetujui pemilik (menu "Persetujuan Akun")
        User::create([
            $kolom      => $isEmail ? strtolower($data['identifier']) : $data['identifier'],
            'password'  => $data['password'],
            'disetujui' => false,
        ]);

        return redirect()->route('login')
            ->with('status', 'Pendaftaran berhasil. Akun Anda menunggu persetujuan pemilik sebelum bisa dipakai login.');
    }
}
