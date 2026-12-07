<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light" style="background: #CCED00;">
<head>
    @if(app()->isProduction())
        <!-- Google tag (gtag.js) -->
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}

            // Consent Mode v2: deny storage in the EEA, UK and Switzerland until the visitor
            // accepts in Google's consent banner (AdSense > Privacy & messaging), which updates it.
            gtag('consent', 'default', {
                ad_storage: 'denied',
                ad_user_data: 'denied',
                ad_personalization: 'denied',
                analytics_storage: 'denied',
                wait_for_update: 500,
                region: ['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IS', 'IE', 'IT', 'LV', 'LI', 'LT', 'LU', 'MT', 'NL', 'NO', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'GB', 'CH'],
            });
        </script>
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-J172TRDJR6"></script>
        <script>
            gtag('js', new Date());

            gtag('config', 'G-J172TRDJR6');
        </script>
    @endif

    @if(config('services.adsense.client'))
        <meta name="google-adsense-account" content="{{ config('services.adsense.client') }}">
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ config('services.adsense.client') }}" crossorigin="anonymous"></script>
    @endif

    <meta charset="UTF-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>@stack('title', config('app.name'))</title>
    <meta name="description" content="@stack('meta-description', 'Discover Bucharest with POV: a curated guide to restaurants, cafés, bars, art galleries and local favourites, with fresh perspectives on life in the city.')" />
    <meta name="keywords" content="POV Bucharest, Bucharest city guide, things to do in Bucharest, Bucharest restaurants, Bucharest cafés, Bucharest bars, art galleries in Bucharest, Bucharest culture, local shops in Bucharest">
    @stack('metas')
    @stack('before_styles')

    <link rel="stylesheet" href="{{ asset('storefront/css/theme.min.css') }}" id="theme-styles">
    <link rel="stylesheet" href="{{ asset('storefront/css/colors.css') }}" id="theme-colors">

    <link rel="stylesheet" href="{{ asset('storefront/css/style.css?v='.app_version()) }}"/>
    <link rel="stylesheet" href="{{ asset('storefront/css/responsive.css?v='.app_version()) }}"/>
    <link rel="stylesheet" href="{{ asset('storefront/css/ribbons.css?v='.app_version()) }}"/>

    <!-- finder template starts -->
    <!-- Preloaded local web font (Inter) -->
    <link rel="preload" href="{{ asset('storefront/fonts/inter-variable-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

    <!-- Font icons -->
    <link rel="preload" href="{{ asset('storefront/webfonts/finder-icons.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('storefront/css/finder-icons.min.css?v='.app_version()) }}">

    <link rel="stylesheet" href="{{ asset('storefront/css/swiper-bundle.min.css?v='.app_version()) }}">
    <link rel="stylesheet" href="{{ asset('storefront/css/marketplace.css?v='.app_version()) }}"/>

    <link rel="manifest" href="{{ asset('favicon/site.webmanifest') }}">
    <link rel="shortcut icon" href="{{ asset('favicon/favicon.ico') }}" />
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon/favicon.svg') }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicon/apple-touch-icon.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicon/apple-touch-icon.png') }}" />
    <link rel="icon" type="image/png" href="{{ asset('favicon/android-chrome-192x192.png') }}" sizes="96x96" />
    <link rel="icon" type="image/png" href="{{ asset('favicon/android-chrome-512x512.png') }}" sizes="96x96" />
    <meta name="apple-mobile-web-app-title" content="POVCityGuide" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/line-awesome@2/dist/line-awesome/css/line-awesome.min.css" />

    @stack('styles')
    @stack('after_styles')
</head>
<body>

<main class="bg-primary d-flex flex-column min-vh-100">
    @yield('content')
    @include('inc.footer')

    @include('inc.modals.search')
    @include('inc.modals.newsletter')
</main>

@stack('before_scripts')

<!-- Critical JS for interactive components (accordion, modals, dropdowns, etc.) -->
<script src="{{ asset('storefront/js/light-dark-mode-switcher.js?v='.app_version()) }}"></script>
<script src="{{ asset('storefront/js/swiper-bundle.min.js?v='.app_version()) }}"></script>
<script src="{{ asset('storefront/js/theme.min.js?v='.app_version()) }}"></script>
<script src="{{ asset('storefront/js/scripts.js?v='.app_version()) }}"></script>

@stack('scripts')
@stack('after_scripts')

<!-- scripts end -->
</body>
</html>
