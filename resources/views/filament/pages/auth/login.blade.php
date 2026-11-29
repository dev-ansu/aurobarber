@php
    use Filament\Support\Facades\FilamentView;
    use Filament\View\PanelsRenderHook;

    $renderHookScopes = $this->getRenderHookScopes();
    $isSaas = $this->isSaasPanel();
    $isMfa = $this->isMultiFactorStep();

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

<div class="auro-login-shell min-h-screen flex flex-col lg:flex-row bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased">
    {{ FilamentView::renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, scopes: $renderHookScopes) }}
    {{ FilamentView::renderHook(PanelsRenderHook::SIMPLE_PAGE_START, scopes: $renderHookScopes) }}

    {{-- Coluna Esquerda: Identidade & Proposta de Valor (Desktop) --}}
    <aside class="relative hidden lg:flex lg:w-[48%] xl:w-[50%] flex-col justify-between overflow-hidden bg-slate-950 text-white p-10 xl:p-14 border-r border-slate-800/80">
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
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3.5 group focus:outline-none">
                <div class="h-11 w-11 rounded-2xl bg-gradient-to-tr from-amber-600 via-amber-500 to-amber-300 flex items-center justify-center shadow-lg shadow-amber-500/25 ring-1 ring-amber-300/40 group-hover:scale-105 transition-transform">
                    <svg class="h-6 w-6 text-slate-950" viewBox="0 0 128 128" fill="currentColor" aria-hidden="true">
                        <path d="M 64 20 L 98 104 L 80 104 L 73 85 L 55 85 L 48 104 L 30 104 Z M 64 44 L 58 70 L 70 70 Z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-lg font-black tracking-tight text-white group-hover:text-amber-300 transition-colors">
                            Auro<span class="text-amber-400">Barber</span>
                        </span>
                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-mono font-bold uppercase tracking-wider {{ $isSaas ? 'bg-sky-500/15 text-sky-300 border border-sky-400/30' : 'bg-amber-500/15 text-amber-300 border border-amber-400/30' }}">
                            {{ $isSaas ? 'SAAS MASTER' : 'PRO' }}
                        </span>
                    </div>
                    <span class="block text-xs text-slate-400 font-medium">
                        by Aurosoft Tecnologia
                    </span>
                </div>
            </a>

            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-800 bg-slate-900/80 px-3 py-1 text-[11px] font-medium text-slate-300 backdrop-blur-sm">
                <span class="h-1.5 w-1.5 rounded-full {{ $isSaas ? 'bg-sky-400' : 'bg-emerald-400' }}"></span>
                {{ $isSaas ? 'Console Global' : 'Plataforma de Gestão' }}
            </span>
        </div>

        {{-- Centro: Headline + Destaques --}}
        <div class="relative z-10 my-auto py-10 max-w-xl">
            <div class="inline-flex items-center gap-2 rounded-full border {{ $isSaas ? 'border-sky-500/30 bg-sky-500/10 text-sky-300' : 'border-amber-500/30 bg-amber-500/10 text-amber-300' }} px-3.5 py-1 text-xs font-semibold mb-6">
                <x-filament::icon
                    :icon="$isSaas ? 'heroicon-m-command-line' : 'heroicon-m-sparkles'"
                    class="h-3.5 w-3.5"
                />
                <span>{{ $isSaas ? 'Governança & Infraestrutura Multi-Tenant' : 'Gestão inteligente para barbearias' }}</span>
            </div>

            <h2 class="text-3xl xl:text-4xl font-bold tracking-tight text-white leading-[1.15]">
                @if ($isSaas)
                    Operação global da plataforma em um só lugar.
                @else
                    Sua barbearia no controle, do agendamento ao caixa.
                @endif
            </h2>

            <p class="mt-4 text-sm xl:text-base text-slate-400 leading-relaxed">
                @if ($isSaas)
                    Monitore licenças, backups em nuvem, saúde dos tenants e regras de segurança com acesso restrito à equipe master.
                @else
                    Organize horários, acompanhe comissões, registre vendas no PDV e fidelize clientes com agilidade no computador ou celular.
                @endif
            </p>

            <div class="mt-8 space-y-3.5">
                @foreach ($highlights as $item)
                    <div class="flex items-start gap-3.5 rounded-xl border border-slate-800/90 bg-slate-900/55 p-4 backdrop-blur-sm">
                        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $isSaas ? 'bg-sky-500/15 text-sky-300 ring-1 ring-sky-400/25' : 'bg-amber-500/15 text-amber-400 ring-1 ring-amber-400/25' }}">
                            <x-filament::icon :icon="$item['icon']" class="h-5 w-5" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-white">{{ $item['title'] }}</h3>
                            <p class="mt-0.5 text-xs text-slate-400 leading-relaxed">{{ $item['description'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Rodapé Institucional da Coluna Esquerda --}}
        <div class="relative z-10 flex items-center justify-between gap-4 border-t border-slate-800/80 pt-6 text-xs text-slate-500">
            <span>Desenvolvido por <strong class="font-semibold text-slate-300">Aurosoft Tecnologia</strong></span>
            <span>&copy; {{ date('Y') }} AuroBarber</span>
        </div>
    </aside>

    {{-- Coluna Direita: Formulário de Autenticação --}}
    <div class="relative flex flex-1 flex-col justify-between min-h-screen px-5 py-6 sm:px-8 lg:px-12 xl:px-16">
        {{-- Topo: Marca (Mobile) + Voltar ao site --}}
        <header class="flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="inline-flex lg:hidden items-center gap-2.5 group focus:outline-none">
                <div class="h-9 w-9 rounded-xl bg-gradient-to-tr from-amber-600 via-amber-500 to-amber-300 flex items-center justify-center shadow-md shadow-amber-500/20">
                    <svg class="h-5 w-5 text-slate-950" viewBox="0 0 128 128" fill="currentColor" aria-hidden="true">
                        <path d="M 64 20 L 98 104 L 80 104 L 73 85 L 55 85 L 48 104 L 30 104 Z M 64 44 L 58 70 L 70 70 Z" />
                    </svg>
                </div>
                <div class="leading-tight">
                    <span class="text-sm font-black tracking-tight text-slate-900 dark:text-white">
                        Auro<span class="text-amber-500 dark:text-amber-400">Barber</span>
                    </span>
                    @if ($isSaas)
                        <span class="ml-1 rounded px-1.5 py-0.5 text-[9px] font-mono font-bold uppercase bg-sky-500/15 text-sky-600 dark:text-sky-300 border border-sky-500/25">
                            MASTER
                        </span>
                    @endif
                </div>
            </a>

            <div class="hidden lg:block"></div>

            <a
                href="{{ route('home') }}"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 dark:text-slate-400 hover:text-amber-600 dark:hover:text-amber-400 hover:bg-slate-200/60 dark:hover:bg-slate-900 transition-colors"
            >
                <x-filament::icon icon="heroicon-m-arrow-left" class="h-3.5 w-3.5" />
                <span>Voltar ao site</span>
            </a>
        </header>

        {{-- Centro: Card do Formulário --}}
        <main id="fi-main-content" tabindex="-1" class="my-auto py-8 w-full max-w-[430px] mx-auto">
            <div class="auro-login-card rounded-2xl bg-white dark:bg-slate-900/90 border border-slate-200/90 dark:border-slate-800/90 shadow-xl shadow-slate-950/5 dark:shadow-black/40 p-6 sm:p-8">
                {{-- Cabeçalho do Card --}}
                <div class="mb-7">
                    <div class="mb-3 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $isMfa ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-1 ring-emerald-500/25' : ($isSaas ? 'bg-sky-500/10 text-sky-700 dark:text-sky-300 ring-1 ring-sky-500/25' : 'bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-1 ring-amber-500/25') }}">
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
                        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ $heading }}
                        </h1>
                    @endif

                    @if (filled($subheading = $this->getSubheading()))
                        <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                            {{ $subheading }}
                        </p>
                    @endif
                </div>

                {{-- Conteúdo nativo Filament (Formulário, 2FA e Turnstile) --}}
                <div class="auro-login-form">
                    {{ $this->content }}
                </div>

                @if (! $isSaas && ! $isMfa)
                    <div class="mt-5 border-t border-slate-200/80 dark:border-slate-800 pt-4 text-center text-xs text-slate-600 dark:text-slate-400 space-y-2.5">
                        <div>
                            Ainda não tem conta?
                            <a href="{{ route('trial.signup.show') }}" class="font-semibold text-amber-600 dark:text-amber-400 hover:underline">
                                Começar teste grátis por {{ config('services.saas_master.trial_days', 14) }} dias &rarr;
                            </a>
                        </div>

                        @if (config('demo.enabled', true) && config('demo.show_login_hints', true))
                            <div>
                                <a href="{{ route('demo.enter') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-1.5 text-xs font-semibold text-amber-600 dark:text-amber-300 hover:bg-amber-500/20 transition">
                                    Testar painel em 1 clique (Demonstração) &rarr;
                                </a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Selo discreto de ambiente seguro --}}
            <div class="mt-5 flex items-center justify-center gap-2 text-xs text-slate-500 dark:text-slate-500">
                <x-filament::icon icon="heroicon-m-lock-closed" class="h-3.5 w-3.5 text-amber-500/80" />
                <span>Conexão criptografada e protegida por Aurosoft</span>
            </div>
        </main>

        {{-- Rodapé Institucional --}}
        <footer class="flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-slate-200/80 dark:border-slate-800/70 pt-5 text-xs text-slate-500 dark:text-slate-500">
            <span class="lg:hidden">&copy; {{ date('Y') }} AuroBarber • Aurosoft Tecnologia</span>
            <span class="hidden lg:inline">AuroBarber • Sistema de Gestão para Barbearias</span>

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
