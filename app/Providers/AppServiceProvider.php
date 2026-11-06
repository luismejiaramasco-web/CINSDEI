<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL; // <--- 1. IMPORTANTE: Agrega esta línea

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
        // Forzar HTTPS en producción, detrás de Cloudflare o proxy SSL
        if (
            config('app.env') === 'production' ||
            str_starts_with((string) config('app.url'), 'https://') ||
            request()->header('X-Forwarded-Proto') === 'https' ||
            request()->server('HTTP_X_FORWARDED_PROTO') === 'https' ||
            request()->header('CF-Visitor') !== null
        ) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Re-mapear el disco público en producción si es necesario
        if (config('app.env') === 'production') {
            config(['filesystems.disks.public.root' => public_path('storage')]);
        }
    }
}