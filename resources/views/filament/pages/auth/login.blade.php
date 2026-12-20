@php
    use Filament\Support\Facades\FilamentView;
    use Filament\View\PanelsRenderHook;

    $renderHookScopes = $this->getRenderHookScopes();
    $isSaas = $this->isSaasPanel();
    $isMfa = $this->isMultiFactorStep();
    $hostTenant = (app()->bound('tenant_resolved_from_host') && app('tenant_resolved_from_host') === true && app()->bound('current_tenant_barbershop'))
        ? app('current_tenant_barbershop')
        : null;
    $isRealTenantSubdomain = $hostTenant instanceof \App\Models\Barbershop && ! $hostTenant->isDemo();

    $highlights = $isSaas
        ? [
            [
                'icon' => 'heroicon-o-building-storefront',
                'title' => 'Governança Multi-Tenant',
                'description' => 'Licenciamento, planos e provisionamento isolado por barbearia em tempo real.',
            ],
            [
                'icon' => 'heroicon-o-cloud-arrow-up',
                'title' => 'Backups & Restore Sandbox',
                'description' => 'Snapshots automatizados em nuvem com testes de restauração auditados.',
            ],
            [
                'icon' => 'heroicon-o-shield-check',
                'title' => 'Auditoria & Blindagem',
                'description' => 'Regras de acesso, autenticação 2FA e rastreabilidade completa de eventos.',
            ],
        ]
        : [
            [
                'icon' => 'heroicon-o-calendar-days',
                'title' => 'Agenda & Equipe em Tempo Real',
                'description' => 'Controle de horários, bloqueios e fila diária otimizados para desktop e celular.',
            ],
            [
                'icon' => 'heroicon-o-banknotes',
                'title' => 'Financeiro, PDV & Comissões',
                'description' => 'Fechamento de caixa, venda de produtos e repasses automáticos da equipe.',
            ],
            [
                'icon' => 'heroicon-o-shield-check',
                'title' => 'Segurança & Proteção LGPD',
                'description' => 'Acesso protegido com verificação em duas etapas e auditoria de dados.',
            ],
        ];
@endphp

<div class="auro-login-shell auro-no-scrollbar h-[100dvh] overflow-y-auto flex flex-col lg:flex-row lg:overflow-hidden bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased">
    {{ FilamentView::renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, scopes: $renderHookScopes) }}
    {{ FilamentView::renderHook(PanelsRenderHook::SIMPLE_PAGE_START, scopes: $renderHookScopes) }}

    {{-- Coluna Esquerda: Identidade & Proposta de Valor (Desktop) --}}
    <aside class="relative hidden lg:flex lg:w-[46%] xl:w-[48%] h-full flex-col justify-between overflow-hidden bg-slate-950 text-white p-7 xl:p-10 border-r border-slate-800/80">
        {{-- Camadas decorativas sutis --}}
        <div class="pointer-events-none absolute inset-0 auro-login-grid-bg opacity-40" aria-hidden="true"></div>
        <div
            class="pointer-events-none absolute -top-28 -left-24 h-96 w-96 rounded-full blur-3xl {{ $isSaas ? 'bg-amber-500/20' : 'bg-amber-500/18' }}"
            aria-hidden="true"
        ></div>
        <div
            class="pointer-events-none absolute -bottom-32 -right-24 h-[26rem] w-[26rem] rounded-full blur-3xl {{ $isSaas ? 'bg-sky-500/15' : 'bg-amber-600/12' }}"
            aria-hidden="true"
        ></div>

        {{-- Topo: Marca AuroBarber --}}
        <div class="relative z-10 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="inline-flex items-center group focus:outline-none">
                <x-brand-logo
                    variant="product"
                    size="md"
                    theme="dark"
                    :badge="$isSaas ? 'SAAS MASTER' : 'PRO'"
                    :badgeTone="$isSaas ? 'sky' : 'amber'"
                    :showSubtitle="true"
                />
            </a>

            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-800 bg-slate-900/80 px-3 py-1 text-[11px] font-medium text-slate-300 backdrop-blur-sm">
                <span class="h-1.5 w-1.5 rounded-full {{ $isSaas ? 'bg-sky-400' : 'bg-emerald-400' }}"></span>
                {{ $isSaas ? 'Console Global' : 'Plataforma de Gestão' }}
            </span>
        </div>

        {{-- Centro: Headline + Destaques --}}
        <div class="relative z-10 my-auto py-4 max-w-xl">
            <div class="inline-flex items-center gap-2 rounded-full border {{ $isSaas ? 'border-sky-500/30 bg-sky-500/10 text-sky-300' : 'border-amber-500/30 bg-amber-500/10 text-amber-300' }} px-3 py-1 text-xs font-semibold mb-4">
                <x-filament::icon
                    :icon="$isSaas ? 'heroicon-m-command-line' : 'heroicon-m-sparkles'"
                    class="h-3.5 w-3.5"
                />
                <span>{{ $isSaas ? 'Governança & Infraestrutura Multi-Tenant' : 'Gestão inteligente para barbearias' }}</span>
            </div>

            <h2 class="text-2xl xl:text-3xl font-bold tracking-tight text-white leading-[1.15]">
                @if ($isSaas)
                    Operação global da plataforma em um só lugar.
                @else
                    Sua barbearia no controle, do agendamento ao caixa.
                @endif
            </h2>

            <p class="mt-3 text-xs xl:text-sm text-slate-400 leading-relaxed">
                @if ($isSaas)
                    Monitore licenças, backups em nuvem, saúde dos tenants e regras de segurança com acesso restrito à equipe master.
                @else
                    Organize horários, acompanhe comissões, registre vendas no PDV e fidelize clientes com agilidade no computador ou celular.
                @endif
            </p>

            <div class="mt-5 space-y-2.5">
                @foreach ($highlights as $item)
                    <div class="flex items-start gap-3 rounded-xl border border-slate-800/90 bg-slate-900/55 p-3 backdrop-blur-sm">
                        <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $isSaas ? 'bg-sky-500/15 text-sky-300 ring-1 ring-sky-400/25' : 'bg-amber-500/15 text-amber-400 ring-1 ring-amber-400/25' }}">
                            <x-filament::icon :icon="$item['icon']" class="h-4 w-4" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-xs xl:text-sm font-semibold text-white">{{ $item['title'] }}</h3>
                            <p class="mt-0.5 text-[11px] xl:text-xs text-slate-400 leading-snug">{{ $item['description'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Rodapé Institucional da Coluna Esquerda --}}
        <div class="relative z-10 flex items-center justify-between gap-4 border-t border-slate-800/80 pt-4 text-xs text-slate-500">
            <span>Desenvolvido por <strong class="font-semibold text-slate-300">Aurosoft Tecnologia</strong></span>
            <span>&copy; {{ date('Y') }} AuroBarber</span>
        </div>
    </aside>

    {{-- Coluna Direita: Formulário de Autenticação (Desktop Split + Mobile App Native Sheet) --}}
    <div
        x-data="{
            isStandalone: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
            pwaGuideOpen: false,
            isIos: /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream,
            async installFromLogin() {
                if (window.deferredPwaPrompt) {
                    window.deferredPwaPrompt.prompt();
                    const { outcome } = await window.deferredPwaPrompt.userChoice;
                    if (outcome === 'accepted') {
                        window.deferredPwaPrompt = null;
                        this.isStandalone = true;
                    }
                    return;
                }
                this.pwaGuideOpen = true;
            }
        }"
        class="auro-no-scrollbar relative flex flex-1 flex-col justify-between min-h-[100dvh] lg:h-full lg:overflow-y-auto bg-slate-950 lg:bg-transparent lg:px-10 xl:px-14 lg:py-4"
    >
        {{-- Topo Mobile Estilo App Nativo (< 1024px) --}}
        <div class="relative lg:hidden overflow-hidden bg-slate-950 text-white px-5 pb-4 auro-safe-pt">
            <div class="pointer-events-none absolute inset-0 auro-login-grid-bg opacity-30" aria-hidden="true"></div>
            <div
                class="pointer-events-none absolute -top-20 left-1/2 -translate-x-1/2 h-48 w-48 rounded-full blur-3xl {{ $isSaas ? 'bg-sky-500/25' : 'bg-amber-500/25' }}"
                aria-hidden="true"
            ></div>

            <div class="relative z-10 flex items-center justify-between pt-2 min-h-[1.75rem]">
                <a
                    href="{{ route('home') }}"
                    x-show="!isStandalone"
                    class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-medium text-slate-300 active:scale-95 transition"
                >
                    <x-filament::icon icon="heroicon-m-arrow-left" class="h-3.5 w-3.5" />
                    <span>Site</span>
                </a>
                <span x-show="isStandalone" x-cloak class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/5 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-slate-300">
                    <span class="h-1.5 w-1.5 rounded-full {{ $isSaas ? 'bg-sky-400' : 'bg-emerald-400' }}"></span>
                    App Oficial
                </span>

                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-mono font-bold uppercase tracking-wider {{ $isSaas ? 'bg-sky-500/15 text-sky-300 border border-sky-400/30' : 'bg-amber-500/15 text-amber-300 border border-amber-400/30' }}">
                    {{ $isSaas ? 'SAAS MASTER' : 'GESTÃO' }}
                </span>
            </div>

            <div class="relative z-10 mt-3 flex flex-col items-center text-center">
                <x-brand-logo variant="icon" size="lg" class="drop-shadow-[0_10px_20px_rgba(245,158,11,0.35)]" />
                <div class="mt-2 text-lg font-black tracking-tight text-white">
                    {{ config('brand.product_prefix', 'Auro') }}<span class="text-amber-400">{{ config('brand.product_suffix', 'Barber') }}</span>
                </div>
                <p class="mt-0.5 text-[11px] text-slate-400 max-w-[260px]">
                    {{ $isSaas ? 'Console Global da Plataforma' : 'Agenda, Caixa e Equipe no seu bolso' }}
                </p>
            </div>
        </div>

        {{-- Topo Desktop (>= 1024px) --}}
        <header class="hidden lg:flex items-center justify-between gap-4">
            <div></div>

            <a
                href="{{ route('home') }}"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-amber-600 dark:hover:text-amber-400 hover:bg-slate-200/60 dark:hover:bg-slate-900 transition-colors"
            >
                <x-filament::icon icon="heroicon-m-arrow-left" class="h-3.5 w-3.5" />
                <span>Voltar ao site</span>
            </a>
        </header>

        {{-- Centro: App Sheet no Mobile / Card Centralizado no Desktop --}}
        <main id="fi-main-content" tabindex="-1" class="flex-1 lg:flex-none lg:my-auto flex flex-col lg:block w-full lg:max-w-[420px] mx-auto lg:py-2">
            <div class="auro-login-card flex-1 lg:flex-none rounded-t-[28px] lg:rounded-2xl bg-white dark:bg-slate-900 border-t lg:border border-slate-200/90 dark:border-slate-800/90 shadow-2xl shadow-black/25 lg:shadow-xl lg:shadow-slate-950/5 dark:lg:shadow-black/40 px-5 pt-4 pb-5 sm:px-7 sm:py-6 auro-safe-pb">
                {{-- Indicador sutil de sheet no mobile --}}
                <div class="mx-auto mb-3.5 h-1 w-10 rounded-full bg-slate-300 dark:bg-slate-700 lg:hidden" aria-hidden="true"></div>

                {{-- Cabeçalho do Card --}}
                <div class="mb-4 lg:mb-5">
                    <div class="mb-2 inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $isMfa ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-1 ring-emerald-500/25' : ($isSaas ? 'bg-sky-500/10 text-sky-700 dark:text-sky-300 ring-1 ring-sky-500/25' : 'bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-1 ring-amber-500/25') }}">
                        <x-filament::icon
                            :icon="$isMfa ? 'heroicon-m-shield-check' : ($isSaas ? 'heroicon-m-lock-closed' : 'heroicon-m-key')"
                            class="h-3.5 w-3.5"
                        />
                        <span>
                            @if ($isMfa)
                                Proteção em Duas Etapas
                            @elseif ($isSaas)
                                Acesso Restrito • SaaS Master
                            @else
                                Painel Administrativo
                            @endif
                        </span>
                    </div>

                    @if (filled($heading = $this->getHeading()))
                        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $heading }}
                        </h1>
                    @endif

                    @if (filled($subheading = $this->getSubheading()))
                        <p class="mt-1 text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                            {{ $subheading }}
                        </p>
                    @endif
                </div>

                {{-- Conteúdo nativo Filament (Formulário, 2FA e Turnstile) --}}
                <div class="auro-login-form">
                    {{ $this->content }}
                </div>

                @if (! $isSaas && ! $isMfa && ! $isRealTenantSubdomain)
                    <div class="mt-4 border-t border-slate-200/80 dark:border-slate-800 pt-3.5 text-center text-xs text-slate-600 dark:text-slate-400 space-y-2">
                        <div>
                            Ainda não tem conta?
                            <a href="{{ route('trial.signup.show') }}" class="font-semibold text-amber-600 dark:text-amber-400 hover:underline">
                                Teste grátis por {{ config('services.saas_master.trial_days', 14) }} dias &rarr;
                            </a>
                        </div>

                        @if (config('demo.enabled', true) && config('demo.show_login_hints', true))
                            <div>
                                <a href="{{ route('demo.enter') }}" class="inline-flex w-full sm:w-auto items-center justify-center gap-1.5 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-2.5 text-xs font-semibold text-amber-600 dark:text-amber-300 hover:bg-amber-500/20 active:scale-[0.99] transition">
                                    Testar painel em 1 clique (Demonstração) &rarr;
                                </a>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Chamada discreta de instalação do App no celular (visível apenas no navegador mobile) --}}
                <div x-show="!isStandalone" x-cloak class="mt-3.5 lg:hidden">
                    <button
                        type="button"
                        @click="installFromLogin()"
                        class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/60 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 active:scale-[0.98] transition"
                    >
                        <x-filament::icon icon="heroicon-m-device-phone-mobile" class="h-4 w-4 text-amber-500" />
                        <span>Instalar App AuroBarber no celular</span>
                    </button>
                </div>

                {{-- Selo de ambiente seguro dentro do sheet no mobile --}}
                <div class="mt-3.5 flex lg:hidden items-center justify-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-500">
                    <x-filament::icon icon="heroicon-m-lock-closed" class="h-3.5 w-3.5 text-amber-500/80" />
                    <span>Conexão criptografada • Aurosoft</span>
                </div>
            </div>

            {{-- Guia rápido de instalação a partir da tela de login mobile --}}
            <div
                x-show="pwaGuideOpen"
                x-cloak
                @click.self="pwaGuideOpen = false"
                class="fixed inset-0 z-50 flex items-end justify-center bg-black/65 backdrop-blur-sm lg:hidden"
            >
                <div class="w-full max-w-md rounded-t-3xl border-t border-slate-800 bg-slate-950 p-5 text-white shadow-2xl auro-safe-pb">
                    <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-slate-700"></div>
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-bold text-white">Instalar AuroBarber no celular</h3>
                            <p class="mt-0.5 text-xs text-slate-400">Use como aplicativo nativo em tela cheia.</p>
                        </div>
                        <button type="button" @click="pwaGuideOpen = false" class="text-2xl leading-none text-slate-400">&times;</button>
                    </div>
                    <div class="mt-4 text-xs text-slate-200">
                        <div x-show="isIos" class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3.5">
                            <div class="mb-1.5 font-bold text-amber-300">No iPhone (Safari)</div>
                            <ol class="list-decimal space-y-1 pl-4 leading-relaxed">
                                <li>Toque em <strong>Compartilhar</strong> (quadrado com seta ↑) na barra inferior.</li>
                                <li>Toque em <strong>Adicionar à Tela de Início</strong>.</li>
                            </ol>
                        </div>
                        <div x-show="!isIos" class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3.5">
                            <div class="mb-1.5 font-bold text-amber-300">No Android (Chrome / Samsung)</div>
                            <ol class="list-decimal space-y-1 pl-4 leading-relaxed">
                                <li>Toque nos <strong>3 pontinhos (⋮)</strong> no canto superior.</li>
                                <li>Toque em <strong>Instalar aplicativo</strong> ou <strong>Adicionar à tela inicial</strong>.</li>
                            </ol>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="pwaGuideOpen = false"
                        class="mt-4 w-full rounded-xl bg-amber-500 py-3 text-sm font-bold text-slate-950 active:scale-[0.99] transition"
                    >
                        Entendi
                    </button>
                </div>
            </div>

            {{-- Selo discreto de ambiente seguro (Desktop) --}}
            <div class="hidden lg:flex mt-3 items-center justify-center gap-2 text-xs text-slate-500 dark:text-slate-500">
                <x-filament::icon icon="heroicon-m-lock-closed" class="h-3.5 w-3.5 text-amber-500/80" />
                <span>Conexão criptografada e protegida por Aurosoft</span>
            </div>
        </main>

        {{-- Rodapé Institucional (Desktop ou Mobile no navegador; oculto em modo App instalado) --}}
        <footer
            x-show="!isStandalone"
            class="hidden lg:flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-slate-200/80 dark:border-slate-800/70 pt-3 text-xs text-slate-500 dark:text-slate-500"
        >
            <span>AuroBarber • Sistema de Gestão para Barbearias</span>

            <div class="flex items-center gap-4">
                <a href="{{ route('terms') }}" class="hover:text-amber-600 dark:hover:text-amber-400 transition-colors">
                    Termos de Uso
                </a>
                <span aria-hidden="true" class="text-slate-300 dark:text-slate-700">•</span>
                <a href="{{ route('privacy') }}" class="hover:text-amber-600 dark:hover:text-amber-400 transition-colors">
                    Privacidade
                </a>
            </div>
        </footer>
    </div>

    <x-filament-actions::modals />

    {{ FilamentView::renderHook(PanelsRenderHook::SIMPLE_PAGE_END, scopes: $renderHookScopes) }}
    {{ FilamentView::renderHook(PanelsRenderHook::FOOTER, scopes: $renderHookScopes) }}
    {{ FilamentView::renderHook(PanelsRenderHook::SIMPLE_LAYOUT_END, scopes: $renderHookScopes) }}
</div>
