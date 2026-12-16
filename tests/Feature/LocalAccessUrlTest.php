<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

class LocalAccessUrlTest extends TestCase
{
    public function test_detects_local_and_lan_hosts_accurately(): void
    {
        $this->assertTrue(AppServiceProvider::isLocalHost('localhost'));
        $this->assertTrue(AppServiceProvider::isLocalHost('127.0.0.1'));
        $this->assertTrue(AppServiceProvider::isLocalHost('::1'));
        $this->assertTrue(AppServiceProvider::isLocalHost('192.168.20.2'));
        $this->assertTrue(AppServiceProvider::isLocalHost('10.0.0.15'));
        $this->assertTrue(AppServiceProvider::isLocalHost('cinsdei-server.local'));

        $this->assertFalse(AppServiceProvider::isLocalHost('admin.cinsdei.com'));
        $this->assertFalse(AppServiceProvider::isLocalHost('facturacion.cinsdei.com'));
        $this->assertFalse(AppServiceProvider::isLocalHost('8.8.8.8'));
        $this->assertFalse(AppServiceProvider::isLocalHost('evil-localhost.com'));
    }

    public function test_facturacion_url_uses_local_host_on_lan_and_domain_externally(): void
    {
        config([
            'services.facturacion.url' => 'https://facturacion.cinsdei.com',
            'services.facturacion.local_url' => null,
            'services.facturacion.local_port' => 8081,
        ]);

        $middleware = new HandleInertiaRequests();

        $localProps = $middleware->share(Request::create('http://localhost/dashboard', 'GET'));
        $this->assertSame('http://localhost:8081', $localProps['facturacion_url']);

        $lanProps = $middleware->share(Request::create('http://192.168.20.2/dashboard', 'GET'));
        $this->assertSame('http://192.168.20.2:8081', $lanProps['facturacion_url']);

        $domainProps = $middleware->share(Request::create('https://admin.cinsdei.com/dashboard', 'GET'));
        $this->assertSame('https://facturacion.cinsdei.com', $domainProps['facturacion_url']);
    }

    public function test_security_headers_do_not_upgrade_http_localhost(): void
    {
        config(['app.env' => 'production']);
        $middleware = new SecurityHeaders();

        $httpRes = $middleware->handle(
            Request::create('http://localhost/dashboard', 'GET'),
            fn () => new Response('ok')
        );
        $this->assertStringNotContainsString('upgrade-insecure-requests', (string) $httpRes->headers->get('Content-Security-Policy'));
        $this->assertNull($httpRes->headers->get('Strict-Transport-Security'));

        $httpsRes = $middleware->handle(
            Request::create('https://admin.cinsdei.com/dashboard', 'GET'),
            fn () => new Response('ok')
        );
        $this->assertStringContainsString('upgrade-insecure-requests', (string) $httpsRes->headers->get('Content-Security-Policy'));
        $this->assertNotNull($httpsRes->headers->get('Strict-Transport-Security'));
    }
}
