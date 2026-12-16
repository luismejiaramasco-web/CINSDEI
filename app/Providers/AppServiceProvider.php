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
        if ($this->app->runningInConsole()) {
            return;
        }

        $request = request();
        $isLocalHost = self::isLocalHost($request->getHost());
        $isHttps = self::isHttpsRequest($request);

        // Forzar HTTPS en dominio público o detrás de proxy SSL (Nginx/Cloudflare), nunca en HTTP local/LAN
        if ($isHttps || (! $isLocalHost && str_starts_with((string) config('app.url'), 'https://'))) {
            URL::forceScheme('https');
        }

        if ($isLocalHost) {
            config(['session.domain' => null]);
            if (! $isHttps) {
                config(['session.secure' => false]);
            }
        }
    }

    public static function isLocalHost(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.local')) {
            return true;
        }

        return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    public static function isHttpsRequest(\Illuminate\Http\Request $request): bool
    {
        return $request->isSecure()
            || $request->header('X-Forwarded-Proto') === 'https'
            || $request->server('HTTP_X_FORWARDED_PROTO') === 'https'
            || str_contains((string) $request->header('CF-Visitor', ''), '"https"');
    }
}