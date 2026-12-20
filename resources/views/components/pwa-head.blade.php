@php
    $saasPath = trim((string) env('SAAS_PANEL_PATH', 'saas'), '/');
    $host = strtolower(request()->getHost());
    $isSaas = (\Filament\Facades\Filament::getCurrentPanel()?->getId() === 'saas') 
        || str_starts_with($host, 'master.')
        || request()->is("{$saasPath}*") 
        || request()->is('saas*');
    $currentPanel = $isSaas ? 'saas' : 'admin';
    $manifestUrl = url('/pwa/manifest.webmanifest') . '?panel=' . $currentPanel;
    $brandVersion = config('brand.asset_version', '1');
@endphp
<!-- AuroBarber PWA metadata and service worker -->
<link rel="icon" type="image/svg+xml" href="{{ asset(config('brand.assets.icon_svg', 'brand/icon.svg')).'?v='.$brandVersion }}">
<link rel="alternate icon" href="{{ asset(config('brand.assets.favicon', 'favicon.ico')).'?v='.$brandVersion }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset(config('brand.assets.apple_touch_icon', 'apple-touch-icon.png')).'?v='.$brandVersion }}">
<link rel="manifest" href="{{ $manifestUrl }}">
<meta name="theme-color" content="#f59e0b">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="{{ $isSaas ? 'AuroBarber SaaS' : 'AuroBarber' }}">

<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('/sw.js').then(function(reg) {
                reg.update();
            }).catch(function(err) {
                console.warn('AuroBarber PWA service worker registration failed: ', err);
            });
        });
    }

    // Capture install prompt for PWA installation button
    window.deferredPWAInstallPrompt = null;
    window.addEventListener('beforeinstallprompt', function(e) {
        e.preventDefault();
        window.deferredPWAInstallPrompt = e;
        window.dispatchEvent(new CustomEvent('pwa-installable', { detail: { prompt: e } }));
    });
</script>
