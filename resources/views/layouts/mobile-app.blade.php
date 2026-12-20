<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
    @include('components.google-tag')
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'AuroBarber • App')</title>
    <meta name="description" content="@yield('description', 'Agende horários na sua barbearia favorita ou gerencie sua agenda diária em segundos.')" />

    {{-- PWA & iOS Native Web App Meta Tags --}}
    <link rel="manifest" href="{{ $manifestUrl ?? route('app.manifest') }}" />
    @if (! empty($appIconUrl))
        <link rel="icon" href="{{ $appIconUrl }}" />
        <link rel="apple-touch-icon" sizes="180x180" href="{{ $appIconUrl }}" />
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset(config('brand.assets.icon_svg', 'brand/icon.svg')).'?v='.config('brand.asset_version', '1') }}" />
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset(config('brand.assets.pwa_192', 'icons/icon-192.png')).'?v='.config('brand.asset_version', '1') }}" />
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset(config('brand.assets.apple_touch_icon', 'apple-touch-icon.png')).'?v='.config('brand.asset_version', '1') }}" />
    @endif
    <meta name="theme-color" content="{{ $themeColor ?? '#020617' }}" />
    <meta name="mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
    <meta name="apple-mobile-web-app-title" content="@yield('app_title', 'AuroBarber')" />
    <meta name="format-detection" content="telephone=no" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @stack('head')

    <style>
        :root {
            --app-brand: {{ $brandColor ?? '#d97706' }};
        }

        [x-cloak] { display: none !important; }

        html, body {
            overscroll-behavior-y: contain;
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .pt-safe {
            padding-top: max(0.75rem, env(safe-area-inset-top));
        }

        .pb-safe {
            padding-bottom: max(0.65rem, env(safe-area-inset-bottom));
        }

        .pb-nav-safe {
            padding-bottom: calc(5.25rem + env(safe-area-inset-bottom));
        }

        .app-tap {
            -webkit-user-select: none;
            user-select: none;
            transition: transform 120ms ease, opacity 120ms ease, background-color 150ms ease;
        }
        .app-tap:active {
            transform: scale(0.96);
        }
    </style>

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
            });
        }

        window.__auroDeferredPrompt = null;
        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            window.__auroDeferredPrompt = event;
            window.dispatchEvent(new CustomEvent('auro-pwa-ready'));
        });
    </script>
</head>
<body class="bg-slate-950 text-slate-100 antialiased min-h-[100dvh] selection:bg-amber-500/30">
    {{-- Fundo ambiente sutil para visualização no Desktop --}}
    <div class="fixed inset-0 -z-10 hidden sm:block bg-[radial-gradient(circle_at_top,_rgba(217,119,6,0.12),_transparent_45%),linear-gradient(to_bottom,_#020617,_#090f1f)]"></div>

    {{-- Container principal em proporção de App Mobile (100% tela no celular, frame elegante no desktop) --}}
    <div class="mx-auto w-full sm:max-w-[460px] min-h-[100dvh] bg-slate-950 sm:border-x sm:border-slate-800/80 sm:shadow-[0_0_80px_rgba(0,0,0,0.75)] relative flex flex-col">
        @yield('content')
    </div>

    {{-- Bottom Sheet Global de Instalação (Android 1-toque + Guia iPhone Safari + Desktop) --}}
    <div
        x-data="auroInstallSheet()"
        x-on:open-install-sheet.window="open()"
        x-show="isOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 backdrop-blur-sm"
        @click.self="close()"
    >
        <div
            x-show="isOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-full sm:translate-y-6 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-y-0 opacity-100"
            x-transition:leave-end="translate-y-full sm:translate-y-6 opacity-0"
            class="w-full sm:max-w-[440px] rounded-t-3xl sm:rounded-3xl bg-slate-900 border-t sm:border border-slate-800 p-5 pb-safe shadow-2xl"
        >
            {{-- Alça nativa de Bottom Sheet --}}
            <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-slate-700 sm:hidden"></div>

            <div class="flex items-start justify-between gap-3 mb-4">
                <div class="flex items-center gap-3">
                    @if (! empty($appIconUrl))
                        <img src="{{ $appIconUrl }}" alt="@yield('app_title', 'AuroBarber')" class="h-11 w-11 rounded-2xl object-cover ring-1 ring-white/10" />
                    @else
                        <x-brand-logo variant="icon" size="lg" />
                    @endif
                    <div>
                        <h3 class="text-base font-black text-white leading-tight">Instalar @yield('app_title', 'AuroBarber')</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Tela cheia, sem barra do navegador • R$ 0</p>
                    </div>
                </div>
                <button type="button" @click="close()" class="app-tap h-8 w-8 rounded-full bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Já instalado --}}
            <template x-if="isStandalone">
                <div class="rounded-2xl border border-emerald-500/30 bg-emerald-500/10 p-4 text-center">
                    <p class="text-sm font-bold text-emerald-300">App já instalado neste aparelho!</p>
                    <p class="text-xs text-slate-300 mt-1">Você já está usando o modo aplicativo em tela cheia.</p>
                </div>
            </template>

            {{-- Android / Chrome com prompt nativo pronto --}}
            <template x-if="!isStandalone && hasNativePrompt">
                <div class="space-y-3">
                    <div class="rounded-2xl border border-amber-500/25 bg-amber-500/10 p-3.5 text-xs text-amber-100 leading-relaxed">
                        Seu aparelho suporta instalação direta em <strong>1 toque</strong>. O ícone vai para sua tela inicial e abre como aplicativo nativo.
                    </div>
                    <button
                        type="button"
                        @click="triggerNativeInstall()"
                        class="app-tap w-full rounded-2xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-sm py-3.5 shadow-lg shadow-amber-500/20"
                    >
                        Instalar Aplicativo Agora
                    </button>
                </div>
            </template>

            {{-- iPhone / iPad (Safari) --}}
            <template x-if="!isStandalone && !hasNativePrompt && isIos">
                <div class="space-y-3">
                    <div class="rounded-2xl border border-slate-800 bg-slate-950/70 p-4 space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-300 text-[11px] font-bold">iPhone • Safari</span>
                            <span class="text-xs text-slate-400">Instale em 2 toques</span>
                        </div>

                        <div class="flex items-start gap-3">
                            <span class="h-6 w-6 shrink-0 rounded-full bg-amber-500 text-slate-950 text-xs font-black flex items-center justify-center">1</span>
                            <p class="text-xs text-slate-200 leading-relaxed">
                                Toque no ícone <strong>Compartilhar</strong>
                                <span class="inline-flex items-center justify-center align-middle mx-0.5 px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 text-sky-400">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                </span>
                                na barra inferior do Safari.
                            </p>
                        </div>

                        <div class="flex items-start gap-3">
                            <span class="h-6 w-6 shrink-0 rounded-full bg-amber-500 text-slate-950 text-xs font-black flex items-center justify-center">2</span>
                            <p class="text-xs text-slate-200 leading-relaxed">
                                Role e toque em <strong>"Adicionar à Tela de Início"</strong> e depois em <strong>Adicionar</strong>.
                            </p>
                        </div>
                    </div>

                    <p class="text-[11px] text-slate-400 text-center">
                        Dica: se abriu pelo WhatsApp ou Instagram, toque em <strong>"Abrir no Safari"</strong> primeiro.
                    </p>
                </div>
            </template>

            {{-- Android sem prompt automático ou Desktop --}}
            <template x-if="!isStandalone && !hasNativePrompt && !isIos">
                <div class="space-y-3">
                    <div class="rounded-2xl border border-slate-800 bg-slate-950/70 p-4 space-y-2.5 text-xs text-slate-200">
                        <p class="font-bold text-amber-400">Como instalar pelo navegador:</p>
                        <ol class="list-decimal pl-4 space-y-1.5 text-slate-300">
                            <li>Toque no menu <strong>⋮</strong> (3 pontinhos) no topo do Chrome ou Edge.</li>
                            <li>Escolha <strong>"Instalar aplicativo"</strong> ou <strong>"Adicionar à tela inicial"</strong>.</li>
                            <li>Confirme em <strong>Instalar</strong> para abrir em tela cheia.</li>
                        </ol>
                    </div>

                    <button
                        type="button"
                        @click="copyLink()"
                        class="app-tap w-full rounded-2xl border border-slate-700 bg-slate-800/80 hover:bg-slate-800 text-white font-bold text-xs py-3"
                    >
                        <span x-text="copied ? 'Link copiado! Abra no celular' : 'Copiar link para abrir no celular'"></span>
                    </button>
                </div>
            </template>
        </div>
    </div>

    <script>
        function auroInstallSheet() {
            return {
                isOpen: false,
                hasNativePrompt: Boolean(window.__auroDeferredPrompt),
                isStandalone: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
                isIos: /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream,
                copied: false,
                init() {
                    window.addEventListener('auro-pwa-ready', () => {
                        this.hasNativePrompt = Boolean(window.__auroDeferredPrompt);
                    });
                    window.addEventListener('appinstalled', () => {
                        this.isStandalone = true;
                        this.hasNativePrompt = false;
                        this.isOpen = false;
                    });
                },
                open() {
                    this.hasNativePrompt = Boolean(window.__auroDeferredPrompt);
                    this.isOpen = true;
                },
                close() {
                    this.isOpen = false;
                },
                async triggerNativeInstall() {
                    if (!window.__auroDeferredPrompt) {
                        return;
                    }
                    window.__auroDeferredPrompt.prompt();
                    const choice = await window.__auroDeferredPrompt.userChoice;
                    if (choice && choice.outcome === 'accepted') {
                        this.isStandalone = true;
                        this.isOpen = false;
                    }
                    window.__auroDeferredPrompt = null;
                    this.hasNativePrompt = false;
                },
                copyLink() {
                    navigator.clipboard.writeText(window.location.href).then(() => {
                        this.copied = true;
                        setTimeout(() => { this.copied = false; }, 2500);
                    });
                }
            };
        }
    </script>

    @stack('scripts')
</body>
</html>
