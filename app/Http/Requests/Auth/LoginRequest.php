<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Login (Laravel Breeze), disesuaikan PWB:
 * - masuk dengan email ATAU username (kolom "identifier")
 * - akun harus sudah disetujui pemilik (menu Persetujuan Akun)
 * - dikunci sementara setelah 5 kali salah per akun + IP
 */
class LoginRequest extends FormRequest
{
    public const MAKS_PERCOBAAN = 5;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:255'],
            'password'   => ['required', 'string'],
        ];
    }

    public function attributes(): array
    {
        return ['identifier' => 'email / username'];
    }

    /** @throws ValidationException */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $identifier = (string) $this->string('identifier')->trim();
        $kolom = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        if ($kolom === 'email') {
            $identifier = Str::lower($identifier);   // email disimpan huruf kecil
        }

        if (! Auth::attempt([$kolom => $identifier, 'password' => $this->string('password')], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'identifier' => 'Email/username atau password salah.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        // Password benar, tetapi akun baru harus disetujui pemilik dulu
        if (! Auth::user()->disetujui) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages([
                'identifier' => 'Akun Anda belum disetujui. Hubungi pemilik website untuk persetujuan.',
            ]);
        }
    }

    /** @throws ValidationException */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAKS_PERCOBAAN)) {
            return;
        }

        event(new Lockout($this));
        $detik = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'identifier' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.max(1, (int) ceil($detik / 60)).' menit.',
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('identifier')->trim()).'|'.$this->ip());
    }
}
