@php
    use App\Services\PwaManifestService;

    $isAuthRoute = request()->routeIs(
        'filament.*.auth.*',
        'filament.admin.tenant.registration',
    ) || request()->is('*/login', 'login', '*/password-reset*', 'password-reset*', '*/force-password-change', 'force-password-change');

    $tenant = function_exists('filament') ? filament()->getTenant() : null;
    $appName = $tenant?->name ?? (string) config('brand.product_name', 'AuroBarber');
    $appIcon = PwaManifestService::resolveBarbershopFavicon($tenant);
@endphp

@if (auth()->check() && ! $isAuthRoute)
    {{-- Splash Screen rápida ao abrir o PWA instalado em modo standalone (1x por sessão) --}}
    <div id="auro-splash-screen" class="auro-splash-screen" aria-hidden="true">
        <div class="auro-splash-card">
            <img src="{{ $appIcon }}" alt="{{ $appName }}" class="auro-splash-logo" />
            <div class="auro-splash-title">{{ $appName }}</div>
            <div class="auro-splash-spinner"></div>
        </div>
    </div>

    {{-- Barra fina de progresso de navegação no topo (resposta imediata ao toque) --}}
    <div id="auro-nav-progress" class="auro-nav-progress lg:hidden" aria-hidden="true"></div>

    {{-- Indicador Pull-to-Refresh Nativo (Mobile) --}}
    <div id="auro-ptr-indicator" class="auro-ptr-indicator lg:hidden" aria-hidden="true">
        <div class="auro-ptr-pill">
            <svg id="auro-ptr-spinner" class="h-4 w-4 text-amber-500 transition-transform duration-150" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12a9 9 0 1 1-2.64-6.36" />
                <polyline points="21 3 21 9 15 9" />
            </svg>
            <span id="auro-ptr-label">Puxe para atualizar</span>
        </div>
    </div>

    {{-- Toast discreto de status de conexão (Offline / Online) --}}
    <div id="auro-network-toast" class="auro-network-toast lg:hidden" role="status" aria-live="polite"></div>

    {{-- Toast de nova versão disponível do PWA --}}
    <div id="auro-sw-update-toast" class="auro-sw-update-toast" role="status" aria-live="polite">
        <span>Nova versão disponível</span>
        <button type="button" id="auro-sw-update-btn">Atualizar</button>
    </div>

    {{-- Banner discreto de instalação do App no celular (oculta se já instalado ou dispensado por 7 dias) --}}
    <div
        x-data="{
            visible: false,
            guideOpen: false,
            isIos: /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream,
            canPrompt: !!window.deferredPwaPrompt,
            init() {
                const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
                if (isStandalone) {
                    return;
                }
                const dismissedUntil = Number(localStorage.getItem('auro_pwa_banner_dismissed_until') || 0);
                if (Date.now() < dismissedUntil) {
                    return;
                }
                this.visible = true;

                window.addEventListener('pwa-ready', () => {
                    this.canPrompt = true;
                });
                window.addEventListener('appinstalled', () => {
                    this.visible = false;
                    this.guideOpen = false;
                });
            },
            dismiss() {
                window.auroHaptic && window.auroHaptic(8);
                localStorage.setItem('auro_pwa_banner_dismissed_until', String(Date.now() + 7 * 24 * 60 * 60 * 1000));
                this.visible = false;
            },
            async install() {
                window.auroHaptic && window.auroHaptic(12);
                if (window.deferredPwaPrompt) {
                    window.deferredPwaPrompt.prompt();
                    const { outcome } = await window.deferredPwaPrompt.userChoice;
                    if (outcome === 'accepted') {
                        window.deferredPwaPrompt = null;
                        this.visible = false;
                        this.guideOpen = false;
                    }
                    return;
                }
                this.guideOpen = true;
            }
        }"
        class="lg:hidden"
    >
        <div
            x-show="visible"
            x-cloak
            x-transition:enter="transition ease-out duration-250"
            x-transition:enter-start="opacity-0 translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-4"
            class="auro-install-floating-banner fixed left-3 right-3 z-40 rounded-2xl border border-amber-500/30 bg-slate-950/95 p-3 text-white shadow-2xl shadow-black/60 backdrop-blur-xl"
            style="bottom: calc(4.75rem + env(safe-area-inset-bottom, 0px));"
        >
            <div class="flex items-center gap-3">
                <img src="{{ $appIcon }}" alt="{{ $appName }}" class="h-9 w-9 shrink-0 rounded-xl object-cover ring-1 ring-white/15" />
                <div class="min-w-0 flex-1">
                    <div class="truncate text-xs font-bold leading-tight text-white">Instalar App {{ $appName }}</div>
                    <div class="mt-0.5 truncate text-[11px] text-slate-400">Abra em tela cheia direto da tela inicial</div>
                </div>
                <button
                    type="button"
                    @click="install()"
                    class="shrink-0 rounded-xl bg-amber-500 px-3 py-2 text-xs font-bold text-slate-950 shadow-sm active:scale-95 transition"
                >
                    Instalar
                </button>
                <button
                    type="button"
                    @click="dismiss()"
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-400 hover:text-white active:scale-95"
                    aria-label="Fechar aviso de instalação"
                >
                    &times;
                </button>
            </div>
        </div>

        {{-- Bottom Sheet de guia rápido (iPhone / navegadores sem prompt automático) --}}
        <div
            x-show="guideOpen"
            x-cloak
            @click.self="guideOpen = false"
            class="fixed inset-0 z-50 flex items-end justify-center bg-black/65 backdrop-blur-sm"
        >
            <div class="w-full max-w-md rounded-t-3xl border-t border-slate-800 bg-slate-950 p-5 text-white shadow-2xl auro-safe-pb">
                <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-slate-700"></div>
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <img src="{{ $appIcon }}" alt="{{ $appName }}" class="h-10 w-10 rounded-2xl object-cover ring-1 ring-white/15" />
                        <div>
                            <h3 class="text-base font-bold text-white">Instalar no seu celular</h3>
                            <p class="mt-0.5 text-xs text-slate-400">Fica igual a um app nativo, sem barra do navegador.</p>
                        </div>
                    </div>
                    <button type="button" @click="guideOpen = false" class="text-2xl leading-none text-slate-400">&times;</button>
                </div>

                <div class="mt-4 space-y-2.5 text-xs text-slate-200">
                    <div x-show="isIos" class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3.5">
                        <div class="mb-1.5 font-bold text-amber-300">No iPhone (Safari)</div>
                        <ol class="list-decimal space-y-1 pl-4 leading-relaxed">
                            <li>Toque no ícone <strong>Compartilhar</strong> (quadrado com seta ↑) na barra inferior.</li>
                            <li>Role para baixo e toque em <strong>Adicionar à Tela de Início</strong>.</li>
                        </ol>
                    </div>
                    <div x-show="!isIos" class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3.5">
                        <div class="mb-1.5 font-bold text-amber-300">No Android (Chrome / Edge / Samsung)</div>
                        <ol class="list-decimal space-y-1 pl-4 leading-relaxed">
                            <li>Toque nos <strong>3 pontinhos (⋮)</strong> no canto superior do navegador.</li>
                            <li>Toque em <strong>Instalar aplicativo</strong> ou <strong>Adicionar à tela inicial</strong>.</li>
                        </ol>
                    </div>
                </div>

                <button
                    type="button"
                    @click="guideOpen = false"
                    class="mt-4 w-full rounded-xl bg-amber-500 py-3 text-sm font-bold text-slate-950 active:scale-[0.99] transition"
                >
                    Entendi
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            // 0. Splash Screen rápida em modo standalone (apenas na abertura inicial da sessão)
            (function initStandaloneSplash() {
                var splash = document.getElementById('auro-splash-screen');
                if (!splash) {
                    return;
                }
                var isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
                if (!isStandalone || sessionStorage.getItem('auro_splash_shown') === '1') {
                    splash.remove();
                    return;
                }
                sessionStorage.setItem('auro_splash_shown', '1');
                splash.classList.add('is-visible');
                setTimeout(function () {
                    splash.classList.add('is-hiding');
                    setTimeout(function () {
                        splash.remove();
                    }, 260);
                }, 320);
            })();

            if (window.__auroMobileEnhancementsBound) {
                return;
            }
            window.__auroMobileEnhancementsBound = true;

            // 1. Retorno tátil (Haptic Feedback) global
            window.auroHaptic = function (pattern) {
                try {
                    if (typeof navigator !== 'undefined' && typeof navigator.vibrate === 'function') {
                        navigator.vibrate(pattern || 10);
                    }
                } catch (e) {}
            };

            // Vibração leve em toques de botões/abas/ações no mobile
            document.addEventListener('pointerdown', function (event) {
                if (window.innerWidth >= 1024) {
                    return;
                }
                var target = event.target && event.target.closest
                    ? event.target.closest('.auro-bottom-nav-item, .fi-btn, .fi-ac-btn-action, .fi-icon-btn, .auro-quick-tile, [data-haptic]')
                    : null;
                if (target && !target.disabled) {
                    window.auroHaptic(8);
                }
            }, { passive: true });

            // 2. Ocultação automática da barra inferior quando o teclado virtual estiver aberto
            var initialViewportHeight = window.visualViewport ? window.visualViewport.height : window.innerHeight;
            function updateKeyboardState() {
                if (window.innerWidth >= 1024) {
                    document.documentElement.classList.remove('auro-keyboard-open');
                    return;
                }
                if (window.visualViewport) {
                    var diff = initialViewportHeight - window.visualViewport.height;
                    document.documentElement.classList.toggle('auro-keyboard-open', diff > 140);
                }
            }
            if (window.visualViewport) {
                window.visualViewport.addEventListener('resize', updateKeyboardState);
            }
            document.addEventListener('focusin', function (e) {
                if (window.innerWidth >= 1024) {
                    return;
                }
                var tag = e.target && e.target.tagName ? e.target.tagName.toLowerCase() : '';
                if (tag === 'input' || tag === 'textarea' || tag === 'select') {
                    var type = (e.target.type || '').toLowerCase();
                    if (type !== 'checkbox' && type !== 'radio' && type !== 'button' && type !== 'submit') {
                        document.documentElement.classList.add('auro-keyboard-open');
                    }
                }
            });
            document.addEventListener('focusout', function () {
                setTimeout(function () {
                    var active = document.activeElement;
                    var tag = active && active.tagName ? active.tagName.toLowerCase() : '';
                    if (tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
                        document.documentElement.classList.remove('auro-keyboard-open');
                    }
                }, 120);
            });

            // 3. Barra fina de progresso em navegações Livewire (wire:navigate)
            var progressTimer = null;
            document.addEventListener('livewire:navigating', function () {
                var bar = document.getElementById('auro-nav-progress');
                if (!bar) {
                    return;
                }
                clearTimeout(progressTimer);
                bar.classList.remove('is-done');
                bar.classList.add('is-active');
            });

            document.addEventListener('livewire:navigated', function () {
                var bar = document.getElementById('auro-nav-progress');
                if (!bar) {
                    return;
                }
                bar.classList.add('is-done');
                progressTimer = setTimeout(function () {
                    bar.classList.remove('is-active', 'is-done');
                }, 260);
            });

            // 4. Pull-to-Refresh nativo no topo da página
            var startY = 0;
            var startX = 0;
            var pulling = false;
            var readyToRefresh = false;
            var refreshing = false;
            var THRESHOLD = 68;
            var MAX_PULL = 96;

            function canStartPull() {
                if (window.innerWidth >= 1024 || refreshing) {
                    return false;
                }
                if ((window.scrollY || document.documentElement.scrollTop || 0) > 2) {
                    return false;
                }
                if (document.querySelector('.fi-modal-window, .fi-sidebar-open')) {
                    return false;
                }
                if (window.Alpine && window.Alpine.store && window.Alpine.store('sidebar') && window.Alpine.store('sidebar').isOpen) {
                    return false;
                }
                return true;
            }

            function resetPullUI() {
                var indicator = document.getElementById('auro-ptr-indicator');
                var spinner = document.getElementById('auro-ptr-spinner');
                var label = document.getElementById('auro-ptr-label');
                if (indicator) {
                    indicator.style.transform = '';
                    indicator.classList.remove('is-visible', 'is-ready', 'is-refreshing');
                }
                if (spinner) {
                    spinner.style.transform = '';
                    spinner.classList.remove('animate-spin');
                }
                if (label) {
                    label.textContent = 'Puxe para atualizar';
                }
            }

            document.addEventListener('touchstart', function (e) {
                if (!e.touches || e.touches.length !== 1 || !canStartPull()) {
                    pulling = false;
                    return;
                }
                startY = e.touches[0].clientY;
                startX = e.touches[0].clientX;
                pulling = true;
                readyToRefresh = false;
            }, { passive: true });

            document.addEventListener('touchmove', function (e) {
                if (!pulling || !e.touches || e.touches.length !== 1) {
                    return;
                }
                var dy = e.touches[0].clientY - startY;
                var dx = Math.abs(e.touches[0].clientX - startX);

                if (dy <= 6 || dx > dy) {
                    if (dy <= 0) {
                        resetPullUI();
                    }
                    return;
                }

                if ((window.scrollY || document.documentElement.scrollTop || 0) > 2) {
                    pulling = false;
                    resetPullUI();
                    return;
                }

                var pullDistance = Math.min(dy * 0.45, MAX_PULL);
                var indicator = document.getElementById('auro-ptr-indicator');
                var spinner = document.getElementById('auro-ptr-spinner');
                var label = document.getElementById('auro-ptr-label');

                if (indicator) {
                    indicator.classList.add('is-visible');
                    indicator.style.transform = 'translate3d(-50%, ' + Math.round(pullDistance) + 'px, 0)';
                }
                if (spinner) {
                    spinner.style.transform = 'rotate(' + Math.round((pullDistance / THRESHOLD) * 240) + 'deg)';
                }

                var isNowReady = pullDistance >= THRESHOLD;
                if (isNowReady && !readyToRefresh) {
                    readyToRefresh = true;
                    window.auroHaptic(14);
                    if (indicator) {
                        indicator.classList.add('is-ready');
                    }
                    if (label) {
                        label.textContent = 'Solte para atualizar';
                    }
                } else if (!isNowReady && readyToRefresh) {
                    readyToRefresh = false;
                    if (indicator) {
                        indicator.classList.remove('is-ready');
                    }
                    if (label) {
                        label.textContent = 'Puxe para atualizar';
                    }
                }
            }, { passive: true });

            document.addEventListener('touchend', function () {
                if (!pulling) {
                    return;
                }
                pulling = false;

                if (!readyToRefresh) {
                    resetPullUI();
                    return;
                }

                refreshing = true;
                readyToRefresh = false;
                window.auroHaptic([12, 35, 12]);

                var indicator = document.getElementById('auro-ptr-indicator');
                var spinner = document.getElementById('auro-ptr-spinner');
                var label = document.getElementById('auro-ptr-label');

                if (indicator) {
                    indicator.classList.add('is-visible', 'is-refreshing');
                    indicator.style.transform = 'translate3d(-50%, 52px, 0)';
                }
                if (spinner) {
                    spinner.style.transform = '';
                    spinner.classList.add('animate-spin');
                }
                if (label) {
                    label.textContent = 'Atualizando...';
                }

                setTimeout(function () {
                    window.location.reload();
                }, 180);
            }, { passive: true });

            // 5. Indicador de status de rede (Offline / Reconectado)
            var netTimer = null;
            function showNetworkToast(message, type) {
                var el = document.getElementById('auro-network-toast');
                if (!el) {
                    return;
                }
                clearTimeout(netTimer);
                el.textContent = message;
                el.classList.remove('is-offline', 'is-online', 'is-visible');
                el.classList.add(type === 'offline' ? 'is-offline' : 'is-online', 'is-visible');

                if (type === 'online') {
                    netTimer = setTimeout(function () {
                        el.classList.remove('is-visible');
                    }, 2600);
                }
            }

            window.addEventListener('offline', function () {
                window.auroHaptic([20, 40, 20]);
                showNetworkToast('Sem conexão com a internet', 'offline');
            });

            window.addEventListener('online', function () {
                window.auroHaptic(12);
                showNetworkToast('Conexão restabelecida', 'online');
            });

            // 6. Aviso controlado de nova versão do Service Worker
            if ('serviceWorker' in navigator) {
                var reloading = false;
                navigator.serviceWorker.addEventListener('controllerchange', function () {
                    if (reloading) {
                        return;
                    }
                    reloading = true;
                    window.location.reload();
                });

                navigator.serviceWorker.getRegistration().then(function (reg) {
                    if (!reg) {
                        return;
                    }
                    function showUpdateToast(worker) {
                        var toast = document.getElementById('auro-sw-update-toast');
                        var btn = document.getElementById('auro-sw-update-btn');
                        if (!toast || !btn || !worker) {
                            return;
                        }
                        toast.classList.add('is-visible');
                        btn.onclick = function () {
                            window.auroHaptic(14);
                            worker.postMessage({ type: 'SKIP_WAITING' });
                        };
                    }

                    if (reg.waiting && navigator.serviceWorker.controller) {
                        showUpdateToast(reg.waiting);
                    }

                    // Verifica atualizações ao voltar para o app (throttled a cada 5 min)
                    var lastCheck = Date.now();
                    document.addEventListener('visibilitychange', function () {
                        if (document.visibilityState === 'visible' && Date.now() - lastCheck > 5 * 60 * 1000) {
                            lastCheck = Date.now();
                            reg.update().catch(function () {});
                        }
                    });

                    reg.addEventListener('updatefound', function () {
                        var newWorker = reg.installing;
                        if (!newWorker) {
                            return;
                        }
                        newWorker.addEventListener('statechange', function () {
                            if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                showUpdateToast(newWorker);
                            }
                        });
                    });
                }).catch(function () {});
            }
        })();
    </script>
@endif
