<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <meta name="description" content="Интернет-магазин верхней одежды «ЧЕРНЫЙ БРИЛЛИАНТ»: куртки, пальто, шубы и дублёнки. Новинки, акции и бесплатная доставка от 20 000 ₽.">
        <meta name="robots" content="index, follow">
        <meta property="og:site_name" content="ЧЕРНЫЙ БРИЛЛИАНТ">
        <meta property="og:type" content="website">
        <meta property="og:image" content="{{ url('/app/logo.png') }}">
        <meta name="twitter:card" content="summary">

        <link rel="icon" type="image/png" href="/favicon.png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        <div id="site-loading-screen" class="site-loading-screen" role="status" aria-live="polite">
            <div class="site-loading-content">
                <div class="site-loading-brandmark">
                    <img class="site-loading-symbol" src="/app/logo_diamond.png" alt="" fetchpriority="high">
                    <img class="site-loading-logo" src="/app/logo.png" alt="Чёрный бриллиант" fetchpriority="high">
                </div>
                <span class="site-loading-indicator" aria-hidden="true"></span>
                <span class="site-loading-caption">Загружаем страницу</span>
            </div>
        </div>
        @inertia
    </body>
</html>
