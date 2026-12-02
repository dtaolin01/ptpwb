<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * Lupa password (Laravel Breeze): link reset dikirim ke email akun.
 * Hanya untuk akun yang punya email dan bila pengiriman email (SMTP) sudah diatur.
 */
class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            // SMTP salah / server email tidak terjangkau → jangan tampilkan error 500
            report($e);
            $status = 'gagal-kirim';
        }

        // Jawaban sama untuk email terdaftar / tidak, supaya daftar akun tidak bisa ditebak
        if (in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER], true)) {
            return back()->with('status', 'Bila email itu terdaftar, link untuk membuat password baru sudah dikirim. Periksa kotak masuk (dan folder spam).');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => $status === Password::RESET_THROTTLED
                ? 'Tunggu sebentar sebelum meminta link lagi.'
                : 'Link belum bisa dikirim. Coba lagi nanti.']);
    }
}
