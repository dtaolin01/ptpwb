<?php

/*
|--------------------------------------------------------------------------
| Login admin — Laravel Breeze (disesuaikan PWB)
|--------------------------------------------------------------------------
| Alamat tetap seperti sebelumnya (tidak ada link dari halaman publik):
|   domain/admin                      → Masuk
|   domain/admin/register             → Daftar (menunggu persetujuan pemilik)
|   domain/admin/lupa-password        → Minta link password baru (email)
|   domain/admin/reset-password/{t}   → Buat password baru
|   domain/profil                     → Profil & ganti password (setelah login)
*/

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->middleware('guest')->group(function () {
    Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:20,1,web-login');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1,web-daftar');

    Route::get('/lupa-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1,web-lupa')->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:10,1,web-reset')->name('password.store');
});

Route::middleware(['auth', 'auth.session', 'disetujui'])->group(function () {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    // Alamat lama
    Route::redirect('/admin/dashboard', '/dashboard');
});
