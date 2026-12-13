<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
        <meta name="theme-color" content="#14704D">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192x192.png">
        <link rel="icon" type="image/png" sizes="512x512" href="/icons/icon-512x512.png">
        <link rel="apple-touch-icon" href="/icons/icon-192x192.png">
        <link rel="manifest" href="/manifest.webmanifest">

        <title inertia>{{ config('app.name', 'YuKurban') }}</title>

        <!-- Scripts -->
        @routes
        <script>
            // Force HTTPS on Vercel/production where TLS may terminate upstream,
            // while preserving the active HTTP scheme/host for local development.
            Ziggy.url = @json((! app()->environment(['local', 'testing']) || env('VERCEL') || request()->isSecure()) ? secure_url('/') : request()->getSchemeAndHttpHost());
        </script>
        @viteReactRefresh
        @vite(['resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-surface text-text">
        @inertia
    </body>
</html>