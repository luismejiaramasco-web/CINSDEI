<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
                'permissions' => $request->user()?->resolvedPermissions() ?? [],
                'push_subscriptions_count' => $request->user() ? $request->user()->pushSubscriptions()->count() : 0,
            ],
            'vapid_public_key' => (string) (config('webpush.vapid.public_key') ?: env('VAPID_PUBLIC_KEY', '')),
            'onlyoffice_enabled' => !empty(config('services.onlyoffice.url')) && !empty(config('services.onlyoffice.jwt_secret')),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'facturacion_url' => $this->resolveFacturacionUrl($request),
        ];
    }

    private function resolveFacturacionUrl(Request $request): string
    {
        if (! \App\Providers\AppServiceProvider::isLocalHost($request->getHost())) {
            return (string) config('services.facturacion.url', 'https://facturacion.cinsdei.com');
        }

        $explicitLocal = config('services.facturacion.local_url');
        if (is_string($explicitLocal) && $explicitLocal !== '') {
            return $explicitLocal;
        }

        $scheme = \App\Providers\AppServiceProvider::isHttpsRequest($request) ? 'https' : 'http';
        $host = $request->getHost();
        if (str_contains($host, ':')) {
            $host = "[{$host}]";
        }
        $port = (int) config('services.facturacion.local_port', 8081);

        return "{$scheme}://{$host}:{$port}";
    }
}
