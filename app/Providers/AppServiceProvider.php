<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Batas kiriman aplikasi supir dihitung PER HP (token), bukan per IP:
        // banyak HP di operator yang sama bisa berbagi satu IP (CGNAT) dan saling menghabiskan jatah.
        RateLimiter::for('supir-api', function (Request $request) {
            $kunci = $request->bearerToken() ? 'supir:'.sha1($request->bearerToken()) : 'supir-ip:'.$request->ip();

            return Limit::perMinute(120)->by($kunci);   // mode live 5 detik = 12/menit, longgar untuk antrean
        });
    }
}
