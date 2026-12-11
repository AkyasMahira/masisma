<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Laravel 8+ default pagination = Tailwind; aplikasi ini memakai Bootstrap (seperti Laravel 7)
        Paginator::useBootstrapFour();
        // Satu tampilan pagination seragam untuk semua halaman (info jumlah data + tombol halaman bergaya Sindikat)
        Paginator::defaultView('pagination.sindikat');
        Paginator::defaultSimpleView('pagination.sindikat');

        // Semua URL (termasuk link reset password di email) selalu memakai alamat resmi dari APP_URL,
        // bukan Host/X-Forwarded-Host kiriman klien yang bisa dipalsukan.
        if ($root = rtrim((string) config('app.url'), '/')) {
            \Illuminate\Support\Facades\URL::forceRootUrl($root);
            if (str_starts_with($root, 'https://')) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }

        // Akun Gmail pengirim yang diatur admin (menu Pengaturan Email) menimpa MAIL_* di .env
        try { \App\Support\PengaturanEmail::terapkan(); } catch (\Throwable $e) { /* pakai .env */ }
    }
}
