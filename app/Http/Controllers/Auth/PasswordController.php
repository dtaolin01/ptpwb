<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Ganti password sendiri dari halaman Profil (Laravel Breeze). */
class PasswordController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', Password::defaults(), 'confirmed'],
        ], [
            'current_password.current_password' => 'Password saat ini salah.',
            'password.min'                       => 'Password minimal 8 karakter.',
            'password.confirmed'                 => 'Konfirmasi password tidak sama.',
        ]);

        $request->user()->update(['password' => Hash::make($data['password'])]);

        // Keluarkan sesi di perangkat lain yang masih memakai password lama
        Auth::logoutOtherDevices($data['password']);

        return back()->with('status', 'password-updated');
    }
}
