<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // 1. Content Security Policy (CSP)
        // Incluimos Google Fonts, Cloudflare Analytics y servicios de IA comunes
        $scriptSrc = "'self' 'unsafe-inline' 'unsafe-eval' https://fonts.googleapis.com https://static.cloudflareinsights.com";
        $connectSrc = "'self' https://api.openai.com https://generativelanguage.googleapis.com https://fonts.googleapis.com https://fonts.gstatic.com https://cloudflareinsights.com";
        $frameSrc = "'self' https://www.google.com https://maps.google.com";

        // Permitir el origen configurado de ONLYOFFICE Docs para el editor Word embebido
        $onlyOfficeUrl = (string) config('services.onlyoffice.url', '');
        if ($onlyOfficeUrl !== '' && ($parts = parse_url($onlyOfficeUrl)) && !empty($parts['scheme']) && !empty($parts['host'])) {
            $port = isset($parts['port']) ? ':' . $parts['port'] : '';
            $origin = "{$parts['scheme']}://{$parts['host']}{$port}";
            $wsScheme = $parts['scheme'] === 'https' ? 'wss' : 'ws';
            $wsOrigin = "{$wsScheme}://{$parts['host']}{$port}";
            $scriptSrc .= " {$origin}";
            $connectSrc .= " {$origin} {$wsOrigin}";
            $frameSrc .= " {$origin}";
        }

        // SOPORTE PARA VITE EN DESARROLLO LOCAL
        if (config('app.env') === 'local') {
            $scriptSrc .= " http://*:5173";
            $connectSrc .= " ws://*:5173 http://*:5173";
        }

        $isHttps = \App\Providers\AppServiceProvider::isHttpsRequest($request);

        $csp = "default-src 'self'; ";
        if (config('app.env') !== 'local' && $isHttps) {
            $csp .= "upgrade-insecure-requests; ";
        }
        $csp .= "script-src $scriptSrc; ";
        $csp .= "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://www.gstatic.com; ";
        $csp .= "font-src 'self' https://fonts.gstatic.com data:; ";
        $csp .= "img-src 'self' data: https: blob:; ";
        $csp .= "media-src 'self' blob:; ";
        $csp .= "connect-src $connectSrc; ";
        $csp .= "frame-src $frameSrc; ";
        $csp .= "frame-ancestors 'self'; ";
        $csp .= "form-action 'self'; ";

        $response->headers->set('Content-Security-Policy', $csp);

        // 2. Otros Encabezados de Seguridad
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        if ($isHttps) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        // Permitir cámara únicamente en el modo kiosco del reloj checador (/checador)
        $cameraPolicy = $request->is('checador', 'checador/*') ? 'camera=(self)' : 'camera=()';
        $response->headers->set('Permissions-Policy', "{$cameraPolicy}, microphone=(), geolocation=()");

        return $response;
    }
}
