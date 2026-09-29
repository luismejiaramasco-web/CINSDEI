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
        // Forzar HTTPS en producción para evitar Mixed Content
        if (config('app.env') === 'production') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
            
            // SOLUCIÓN RADICAL STORAGE: Re-mapear el disco público a una carpeta real en la web root
            // Esto evita el uso de Symlinks que fallan en Hostinger.
            config(['filesystems.disks.public.root' => public_path('storage')]);
        }

        // Mantener compatibilidad con Ngrok local
        if (request()->server('HTTP_X_FORWARDED_PROTO') == 'https') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}