<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        // Di balik tunnel/reverse proxy (Cloudflare, Nginx): pakai IP dan skema HTTPS asli pengguna.
        // Dibaca di sini karena .env belum dimuat saat bootstrap/app.php dijalankan.
        if (env('TRUST_PROXIES')) {
            \Illuminate\Http\Middleware\TrustProxies::at('*');
        }

        config(['session.lifetime' => config('sarpras.session_lifetime_minutes')]);

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(config('sarpras.rate_limits.login_per_minute'))
            ->by(Str::lower((string) $request->input('login')) . '|' . $request->ip()));

        RateLimiter::for('booking', fn (Request $request) => Limit::perMinute(config('sarpras.rate_limits.booking_per_minute'))
            ->by(($request->user()?->id ?? 'guest') . '|' . $request->ip()));
    }
}
