<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Carbon;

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
        // Set locale Carbon ke Indonesia agar nama hari/bulan tampil dalam bahasa Indonesia
        Carbon::setLocale('id');

        // Paksa HTTPS saat APP_ENV bukan local (production, staging, ngrok, dll.)
        if (config('app.env') !== 'local') {
            URL::forceScheme('https');
        }
    }
}
