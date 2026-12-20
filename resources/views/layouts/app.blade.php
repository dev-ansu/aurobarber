<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $htmlClass ?? 'scroll-smooth' }}">
    <head>
        @include('components.google-tag')
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="google-site-verification" content="vbZ9-lSoGwVqWsRfwMPaqdmskj59idLC4izT1T0UD6c" />

        <title>{{ $title ?? config('app.name', 'AuroBarber') }}</title>

        @include('components.pwa-head')

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles

        {{ $head ?? '' }}
        @yield('head')

        @if(filled(config('services.turnstile.site_key')))
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endif
    </head>
    <body class="{{ $bodyClass ?? 'antialiased selection:bg-amber-500/30 selection:text-amber-200 min-h-screen' }}">
        @if(isset($slot))
            {{ $slot }}
        @else
            @yield('content')
        @endif

        @unless($hidePwaInstall ?? false)
            @include('components.pwa-install-button')
        @endunless
        @include('components.global-error-notifier')
        @livewireScripts

        {{ $scripts ?? '' }}
        @yield('scripts')
    </body>
</html>
