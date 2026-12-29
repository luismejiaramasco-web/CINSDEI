<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

        <title inertia>{{ config('app.name', 'CINSDEI') }}</title>

        <meta name="theme-color" content="#465FFF">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="CINSDEI">
        
        <!-- Favicons & PWA -->
        <link rel="icon" type="image/png" sizes="32x32" href="/images/icons/icon-72x72.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/images/icons/icon-72x72.png">
        <link rel="apple-touch-icon" href="/images/icons/icon-180x180.png">
        <link rel="manifest" href="/build/manifest.webmanifest">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

        <script>
            (function () {
                try {
                    var pref = localStorage.getItem('cinsdei_theme') || 'system';
                    var dark = pref === 'dark' || (pref === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    document.documentElement.classList.toggle('dark', dark);
                    var meta = document.querySelector('meta[name="theme-color"]');
                    if (meta) meta.setAttribute('content', dark ? '#121214' : '#465FFF');
                } catch (e) {}
            })();
        </script>

        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased animate-fade-in overflow-x-hidden">
        @inertia
    </body>
</html>