<?php

namespace App\Providers;

use App\Http\Middleware\EnsureRoleHasPermission;
use App\Models\Pengguna;
use App\Models\PermintaanPersetujuan;
use App\Models\Transaksi;
use App\Policies\PenggunaPolicy;
use App\Policies\PersetujuanPolicy;
use App\Policies\TransaksiPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->app->make('router')->aliasMiddleware('permission', EnsureRoleHasPermission::class);
        $this->registerPoliciesAndGates();
        $this->registerRateLimiters();
    }

    private function registerPoliciesAndGates(): void
    {
        Gate::policy(Pengguna::class, PenggunaPolicy::class);
        Gate::policy(Transaksi::class, TransaksiPolicy::class);
        Gate::policy(PermintaanPersetujuan::class, PersetujuanPolicy::class);

        Gate::define('access-customer-dashboard', fn (Pengguna $user): bool => $user->hasRole(Pengguna::PERAN_PELANGGAN));
        Gate::define('access-kasir-dashboard', fn (Pengguna $user): bool => $user->hasRole(Pengguna::PERAN_KASIR));
        Gate::define('access-admin-dashboard', fn (Pengguna $user): bool => $user->hasRole(Pengguna::PERAN_ADMIN));
        Gate::define('access-finance-dashboard', fn (Pengguna $user): bool => $user->hasRole(Pengguna::PERAN_FINANCE));
        Gate::define('access-owner-dashboard', fn (Pengguna $user): bool => $user->hasRole(Pengguna::PERAN_OWNER));
        Gate::define('access-superadmin-dashboard', fn (Pengguna $user): bool => $user->hasRole(Pengguna::PERAN_SUPERADMIN));

        Gate::define('view-audit-logs', fn (Pengguna $user): bool => $user->hasRole([
            Pengguna::PERAN_OWNER,
            Pengguna::PERAN_FINANCE,
            Pengguna::PERAN_SUPERADMIN,
        ]));

        Gate::define('export-financial-reports', fn (Pengguna $user): bool => $user->hasRole([
            Pengguna::PERAN_OWNER,
            Pengguna::PERAN_FINANCE,
        ]));
    }

    private function registerRateLimiters(): void
    {
        // Register pelanggan: maks 5 permintaan per jam per IP
        RateLimiter::for('register', function (Request $request) {
            return Limit::perHour(5)->by('register|'.$request->ip());
        });

        // Login: maks 5 permintaan per menit per kombinasi email + IP
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));

            return Limit::perMinute(5)->by('login|'.$email.'|'.$request->ip());
        });

        // Permintaan OTP lupa password: cooldown 60 detik (1/menit) & maks 5/jam per kombinasi email + IP
        RateLimiter::for('otp-request', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));
            $key = $email.'|'.$request->ip();

            return [
                Limit::perMinute(1)->by('otp-cooldown|'.$key),
                Limit::perHour(5)->by('otp-hourly|'.$key),
            ];
        });

        // Verifikasi OTP: cegah spam request brute-force pada form OTP
        RateLimiter::for('otp-verify', function (Request $request) {
            $email = Str::lower(trim((string) ($request->input('email') ?? $request->session()->get('password_reset_email', ''))));

            return Limit::perMinute(15)->by('otp-verify|'.$email.'|'.$request->ip());
        });

        // Booking online: maks 20 permintaan per menit per akun/IP
        RateLimiter::for('booking', function (Request $request) {
            $actorKey = $request->user()?->id_pengguna ?? $request->ip();

            return Limit::perMinute(20)->by('booking|'.$actorKey);
        });

        // Pencarian member & cek ketersediaan Kasir: maks 30 permintaan per menit per kasir/IP
        RateLimiter::for('kasir-search', function (Request $request) {
            $actorKey = $request->user()?->id_pengguna ?? $request->ip();

            return Limit::perMinute(30)->by('kasir-search|'.$actorKey);
        });

        // Transaksi & perubahan status POS Kasir: maks 30 permintaan per menit per kasir/IP
        RateLimiter::for('kasir-pos', function (Request $request) {
            $actorKey = $request->user()?->id_pengguna ?? $request->ip();

            return Limit::perMinute(30)->by('kasir-pos|'.$actorKey);
        });

        // Ekspor PDF & Excel (Finance & Owner): maks 15 permintaan per menit per akun/IP
        RateLimiter::for('report-export', function (Request $request) {
            $actorKey = $request->user()?->id_pengguna ?? $request->ip();

            return Limit::perMinute(15)->by('report-export|'.$actorKey);
        });

        // Form kontak FAQ: maks 5 pesan per jam per IP untuk mencegah spam email
        RateLimiter::for('faq-contact', function (Request $request) {
            return Limit::perHour(5)->by('faq-contact|'.$request->ip());
        });
    }
}
