@php
    $activeBarbershops = collect();
    try {
        $activeBarbershops = \App\Models\Barbershop::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->whereNotNull('slug')
            ->with(['branches' => fn ($q) => $q->where('is_active', true)->whereNotNull('slug')->orderBy('name')])
            ->orderBy('name')
            ->get();
    } catch (\Throwable $e) {
        $activeBarbershops = collect();
    }
    $demoShop = $activeBarbershops->first();
    $demoUrl = $demoShop ? url('/' . $demoShop->slug) : url('/admin');
    $masterPhone = null;
    try {
        $rawPhone = \App\Models\User::where('role', 'master_admin')->whereNotNull('phone')->value('phone');
        if ($rawPhone) {
            $digits = preg_replace('/\D/', '', $rawPhone);
            if (strlen($digits) >= 10) {
                $masterPhone = str_starts_with($digits, '55') ? $digits : '55' . $digits;
            }
        }
    } catch (\Throwable $e) {
    }
    $commercialWhatsapp = $masterPhone ?: env('AUROSOFT_COMMERCIAL_WHATSAPP', '5585999999999');
@endphp
<x-layouts.app
    :title="'AuroBarber | Sistema para Barbearia e Agendamento Online'"
    bodyClass="bg-slate-950 text-slate-100 font-sans antialiased selection:bg-amber-500 selection:text-slate-950 min-h-screen flex flex-col justify-between"
>
    <x-slot:head>
        <meta name="description" content="Organize a agenda, comissões de barbeiros e fluxo de caixa da sua barbearia em um só sistema. Conheça o AuroBarber online.">
        <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
        <meta name="keywords" content="sistema para barbearia, agendamento online barbearia, cálculo automático de comissões barbeiro, controle financeiro barbearia, caixa diário barbearia, software gestão barbearia, aurobarber">
        <meta name="author" content="Aurosoft Tecnologia">
        <link rel="canonical" href="{{ url('/') }}">

        <!-- Open Graph / WhatsApp -->
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url('/') }}">
        <meta property="og:title" content="AuroBarber | Sistema para Barbearia e Agendamento Online">
        <meta property="og:description" content="Organize a agenda, comissões de barbeiros e fluxo de caixa da sua barbearia em um só sistema. Conheça o AuroBarber online.">
        <meta property="og:image" content="{{ asset(config('brand.assets.og_image', 'brand/google-brand-logo.png')) }}">
        <meta property="og:locale" content="pt_BR">
        <meta property="og:site_name" content="AuroBarber">

        <!-- Twitter Card -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="AuroBarber | Sistema para Barbearia e Agendamento Online">
        <meta name="twitter:description" content="Organize a agenda, comissões de barbeiros e fluxo de caixa da sua barbearia em um só sistema. Conheça o AuroBarber online.">
        <meta name="twitter:image" content="{{ asset(config('brand.assets.og_image', 'brand/google-brand-logo.png')) }}">

        <!-- Dados Estruturados (JSON-LD) -->
        <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "SoftwareApplication",
            "name": "AuroBarber",
            "applicationCategory": "BusinessApplication",
            "operatingSystem": "Web",
            "url": "{{ url('/') }}",
            "description": "Sistema para barbearia com agendamento online, comissões de barbeiros, PDV e controle financeiro.",
            "publisher": {
                "@@type": "Organization",
                "name": "Aurosoft Tecnologia",
                "url": "{{ url('/') }}",
                "logo": "{{ asset(config('brand.assets.og_image', 'brand/google-brand-logo.png')) }}"
            },
            "offers": {
                "@@type": "Offer",
                "price": "0",
                "priceCurrency": "BRL",
                "description": "Teste grátis disponível"
            }
        }
        </script>
    </x-slot:head>

    <div x-data="{
        leadModalOpen: false,
        tenantModalOpen: false,
        activeShowcaseTab: 'agenda',
        calcCutsPerDay: 18,
        calcAvgTicket: 45,
        faqOpen: 1,
        selectedPlanName: '',
        selectedPlanId: null
    }">
        {{-- Top Announcement Bar --}}
        <div class="bg-gradient-to-r from-amber-600 via-amber-500 to-amber-600 text-slate-950 text-xs font-black py-2 px-4 text-center shadow-md select-none flex items-center justify-center gap-2">
            <span class="inline-flex items-center justify-center h-4 w-4 rounded-full bg-slate-950 text-amber-400 text-[10px] font-black shrink-0">★</span>
            <span class="truncate">AuroBarber 2.0 Cloud &middot; <strong>Agendamento Online em 30s, Comanda de Bar, Cartão Fidelidade & Visão Restrita do Barbeiro</strong></span>
            <a href="#recursos" class="hidden md:inline-block underline ml-2 hover:opacity-80 transition font-black whitespace-nowrap">Ver tour interativo &rarr;</a>
        </div>

        {{-- Navbar Superior Reutilizável --}}
        <x-landing-navbar :activeBarbershops="$activeBarbershops" />
    <main id="main-content">
        {{-- HERO SECTION --}}
        <section class="relative pt-12 pb-16 sm:pt-20 sm:pb-24 overflow-hidden border-b border-slate-800/80 bg-slate-950">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center">
                    {{-- Coluna Esquerda: Headline + Copy + CTAs --}}
                    <div class="lg:col-span-6 text-left space-y-6">
                        <h1 class="text-3xl sm:text-5xl lg:text-[3.25rem] font-black text-white tracking-tight leading-[1.1]">
                            Sistema Completo para <span class="text-amber-400">Barbearia e Agendamento Online</span>
                        </h1>

                        <p class="text-base sm:text-lg text-slate-300 max-w-xl leading-relaxed">
                            Imagine seu cliente escolhendo o barbeiro preferido, vendo os horários livres e agendando em segundos — sem baixar nada. Enquanto isso, você acompanha comandas, comissões e caixa em tempo real.
                        </p>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3.5 pt-1">
                            <button
                                type="button"
                                @click="leadModalOpen = true"
                                class="px-7 py-3.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-sm tracking-wide transition shadow-lg shadow-amber-500/20 flex items-center justify-center gap-2 active:scale-95 cursor-pointer"
                            >
                                <span>Quero Implantar Agora</span>
                                <span aria-hidden="true">&rarr;</span>
                            </button>

                            <a
                                href="#recursos"
                                class="px-7 py-3.5 rounded-xl border border-slate-700 hover:border-amber-400/60 bg-slate-900/80 hover:bg-slate-800 text-slate-100 hover:text-amber-300 font-bold text-sm tracking-wide transition flex items-center justify-center active:scale-95"
                            >
                                Conhecer os recursos
                            </a>
                        </div>
                    </div>

                    {{-- Coluna Direita: Mockup Composto (Desktop + Mobile) --}}
                    <div class="lg:col-span-6 relative">
                        {{-- Desktop Frame --}}
                        <div class="rounded-2xl border border-slate-800 bg-slate-900 shadow-2xl overflow-hidden ml-6 sm:ml-12">
                            <div class="flex items-center justify-between px-4 py-2.5 bg-slate-950 border-b border-slate-800">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-slate-700"></span>
                                    <span class="w-2.5 h-2.5 rounded-full bg-slate-700"></span>
                                    <span class="w-2.5 h-2.5 rounded-full bg-slate-700"></span>
                                </div>
                                <span class="text-[11px] font-mono text-slate-500">aurobarber.com.br/sua-barbearia</span>
                                <span class="text-[10px] font-bold text-emerald-400">Online</span>
                            </div>
                            <div class="p-4 sm:p-5 space-y-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-[11px] text-slate-400">Agenda de Hoje</p>
                                        <p class="text-sm font-bold text-white">Barbearia Matriz &middot; 14 atendimentos</p>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-400 text-xs font-bold">Caixa: R$ 1.280,00</span>
                                </div>
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-950/80 border border-slate-800/80 text-xs">
                                        <div class="flex items-center gap-2.5">
                                            <span class="font-mono text-amber-400 font-bold">09:30</span>
                                            <span class="text-slate-200 font-semibold">Carlos Silva</span>
                                            <span class="text-slate-500 hidden sm:inline">&middot; Corte + Barba</span>
                                        </div>
                                        <span class="text-emerald-400 font-semibold">Confirmado</span>
                                    </div>
                                    <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-950/80 border border-slate-800/80 text-xs">
                                        <div class="flex items-center gap-2.5">
                                            <span class="font-mono text-amber-400 font-bold">10:30</span>
                                            <span class="text-slate-200 font-semibold">Rafael Costa</span>
                                            <span class="text-slate-500 hidden sm:inline">&middot; Degradê Navalhado</span>
                                        </div>
                                        <span class="text-amber-300 font-semibold">Em atendimento</span>
                                    </div>
                                    <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-950/80 border border-slate-800/80 text-xs">
                                        <div class="flex items-center gap-2.5">
                                            <span class="font-mono text-slate-400 font-bold">11:30</span>
                                            <span class="text-slate-300 font-semibold">Lucas Mendes</span>
                                            <span class="text-slate-500 hidden sm:inline">&middot; Corte Social</span>
                                        </div>
                                        <span class="text-slate-400 font-semibold">Aguardando</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Mobile Frame Sobreposto --}}
                        <div class="w-48 sm:w-56 rounded-2xl border-2 border-slate-700 bg-slate-950 shadow-2xl overflow-hidden -mt-28 sm:-mt-32 relative z-10">
                            <div class="px-3 py-2 bg-slate-900 border-b border-slate-800 flex items-center justify-between">
                                <span class="text-[10px] font-bold text-white">Agendar Horário</span>
                                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            </div>
                            <div class="p-3 space-y-2.5">
                                <div class="text-[11px] font-bold text-amber-400">1. Escolha o serviço</div>
                                <div class="p-2 rounded-lg bg-slate-900 border border-amber-500/40 flex items-center justify-between text-[11px]">
                                    <span class="text-white font-semibold">Corte + Barba</span>
                                    <span class="text-amber-400 font-bold">R$ 75</span>
                                </div>
                                <div class="text-[11px] font-bold text-slate-400">2. Horário disponível</div>
                                <div class="grid grid-cols-3 gap-1.5 text-[10px] font-mono">
                                    <span class="py-1 text-center rounded bg-slate-900 text-slate-400 border border-slate-800">14:00</span>
                                    <span class="py-1 text-center rounded bg-amber-500 text-slate-950 font-bold">14:30</span>
                                    <span class="py-1 text-center rounded bg-slate-900 text-slate-400 border border-slate-800">15:00</span>
                                </div>
                                <div class="pt-1">
                                    <div class="w-full py-1.5 rounded-lg bg-amber-500 text-slate-950 text-[11px] font-black text-center">
                                        Confirmar em 30s
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Prova Social: 3 Cards Limpos --}}
                <div class="mt-14 sm:mt-16 grid grid-cols-1 md:grid-cols-3 gap-5 relative">
                    <div class="p-5 rounded-xl bg-slate-900/90 border border-slate-800 shadow-lg flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-0.5 text-amber-400 text-xs mb-2.5" aria-label="5 de 5 estrelas">
                                <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span>
                            </div>
                            <p class="text-sm text-slate-300 leading-relaxed">
                                "Antes eu perdia tempo respondendo WhatsApp o dia inteiro. Hoje o cliente agenda sozinho e a comissão fecha sem erro."
                            </p>
                        </div>
                        <div class="text-xs font-bold text-white border-t border-slate-800/80 pt-3">
                            Barbearia Dom Pedro &middot; <span class="text-slate-400 font-normal">Fortaleza, CE</span>
                        </div>
                    </div>

                    <div class="p-5 rounded-xl bg-slate-900/90 border border-slate-800 shadow-lg flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-0.5 text-amber-400 text-xs mb-2.5" aria-label="5 de 5 estrelas">
                                <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span>
                            </div>
                            <p class="text-sm text-slate-300 leading-relaxed">
                                "A comanda com cerveja e pomada integrada no caixa mudou o jogo. Sei exatamente quanto entrou no Pix e no cartão."
                            </p>
                        </div>
                        <div class="text-xs font-bold text-white border-t border-slate-800/80 pt-3">
                            Navalha &amp; Estilo &middot; <span class="text-slate-400 font-normal">São Paulo, SP</span>
                        </div>
                    </div>

                    <div class="p-5 rounded-xl bg-slate-900/90 border border-slate-800 shadow-lg flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-0.5 text-amber-400 text-xs mb-2.5" aria-label="5 de 5 estrelas">
                                <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span>
                            </div>
                            <p class="text-sm text-slate-300 leading-relaxed">
                                "Cada barbeiro acompanha só a própria agenda no celular. Prático, rápido e com a cara da nossa barbearia."
                            </p>
                        </div>
                        <div class="text-xs font-bold text-white border-t border-slate-800/80 pt-3">
                            Studio Barber Club &middot; <span class="text-slate-400 font-normal">Belo Horizonte, MG</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- INTERACTIVE PRODUCT SHOWCASE (Abas Interativas do Sistema) --}}
        <section id="recursos" class="py-20 sm:py-28 bg-slate-950 border-b border-slate-800/80 relative">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-3xl mx-auto mb-12 sm:mb-16">
                    <span class="text-xs font-bold text-amber-400 uppercase tracking-widest">Tecnologia Desenhada para a Bancada</span>
                    <h2 class="text-2xl sm:text-4xl font-black text-white mt-1.5 tracking-tight">
                        Agendamento online 24h pelo celular
                    </h2>
                    <p class="text-sm sm:text-base text-slate-400 mt-3 leading-relaxed">
                        Navegue pelas abas abaixo e veja como o AuroBarber resolve desde o agendamento no Instagram até o fechamento das comissões no sábado à noite.
                    </p>
                </div>

                {{-- Seletor de Abas do Tour Visual --}}
                <div class="flex flex-wrap items-center justify-center gap-2 mb-8">
                    <button
                        type="button"
                        @click="activeShowcaseTab = 'agenda'"
                        :class="activeShowcaseTab === 'agenda' ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/20' : 'bg-slate-900 text-slate-300 hover:bg-slate-800'"
                        class="px-4 py-2.5 rounded-xl font-bold text-xs transition cursor-pointer flex items-center gap-2"
                    >
                        <span>📅</span>
                        <span>Agenda Diária & Encaixes</span>
                    </button>

                    <button
                        type="button"
                        @click="activeShowcaseTab = 'vitrine'"
                        :class="activeShowcaseTab === 'vitrine' ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/20' : 'bg-slate-900 text-slate-300 hover:bg-slate-800'"
                        class="px-4 py-2.5 rounded-xl font-bold text-xs transition cursor-pointer flex items-center gap-2"
                    >
                        <span>📱</span>
                        <span>Site White-Label & App PWA</span>
                    </button>

                    <button
                        type="button"
                        @click="activeShowcaseTab = 'comissoes'"
                        :class="activeShowcaseTab === 'comissoes' ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/20' : 'bg-slate-900 text-slate-300 hover:bg-slate-800'"
                        class="px-4 py-2.5 rounded-xl font-bold text-xs transition cursor-pointer flex items-center gap-2"
                    >
                        <span>💰</span>
                        <span>Comissões & Recibo Jurídico</span>
                    </button>

                    <button
                        type="button"
                        @click="activeShowcaseTab = 'comanda'"
                        :class="activeShowcaseTab === 'comanda' ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/20' : 'bg-slate-900 text-slate-300 hover:bg-slate-800'"
                        class="px-4 py-2.5 rounded-xl font-bold text-xs transition cursor-pointer flex items-center gap-2"
                    >
                        <span>🍺</span>
                        <span>Comanda de Bar & Caixa</span>
                    </button>

                    <button
                        type="button"
                        @click="activeShowcaseTab = 'fidelidade'"
                        :class="activeShowcaseTab === 'fidelidade' ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/20' : 'bg-slate-900 text-slate-300 hover:bg-slate-800'"
                        class="px-4 py-2.5 rounded-xl font-bold text-xs transition cursor-pointer flex items-center gap-2"
                    >
                        <span>🎁</span>
                        <span>Fidelidade & Clientes Sumidos</span>
                    </button>

                    <button
                        type="button"
                        @click="activeShowcaseTab = 'barbeiro'"
                        :class="activeShowcaseTab === 'barbeiro' ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/20' : 'bg-slate-900 text-slate-300 hover:bg-slate-800'"
                        class="px-4 py-2.5 rounded-xl font-bold text-xs transition cursor-pointer flex items-center gap-2"
                    >
                        <span>💈</span>
                        <span>Visão Restrita do Barbeiro</span>
                    </button>
                </div>

                {{-- Painel Visual das Abas --}}
                <div class="rounded-3xl border border-slate-800 bg-slate-900/90 shadow-2xl p-6 sm:p-10 relative overflow-hidden">
                    {{-- Mockup Topbar (Janela de Navegador) --}}
                    <div class="flex items-center justify-between pb-6 mb-8 border-b border-slate-800/80">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-rose-500/80 inline-block"></span>
                            <span class="w-3 h-3 rounded-full bg-amber-500/80 inline-block"></span>
                            <span class="w-3 h-3 rounded-full bg-emerald-500/80 inline-block"></span>
                            <span class="text-xs text-slate-400 font-mono ml-2 hidden sm:inline" x-show="activeShowcaseTab === 'agenda'">https://aurobarber.com.br/admin/sua-barbearia/daily-schedule</span>
                            <span class="text-xs text-slate-400 font-mono ml-2 hidden sm:inline" x-show="activeShowcaseTab === 'vitrine'">https://suabarbearia.aurobarber.com.br</span>
                            <span class="text-xs text-slate-400 font-mono ml-2 hidden sm:inline" x-show="activeShowcaseTab === 'comissoes'">https://aurobarber.com.br/admin/sua-barbearia/commissions-page</span>
                            <span class="text-xs text-slate-400 font-mono ml-2 hidden sm:inline" x-show="activeShowcaseTab === 'comanda'">https://aurobarber.com.br/admin/sua-barbearia/cash-register-page</span>
                            <span class="text-xs text-slate-400 font-mono ml-2 hidden sm:inline" x-show="activeShowcaseTab === 'fidelidade'">https://aurobarber.com.br/admin/sua-barbearia/barbershop-clients</span>
                            <span class="text-xs text-slate-400 font-mono ml-2 hidden sm:inline" x-show="activeShowcaseTab === 'barbeiro'">https://aurobarber.com.br/admin/sua-barbearia (Perfil Colaborador)</span>
                        </div>
                        <span class="text-xs font-mono font-bold text-amber-400 bg-amber-500/10 px-3 py-1 rounded-full border border-amber-500/25">
                            AuroBarber Cloud Engine &middot; Online 24/7
                        </span>
                    </div>

                    {{-- ABA 1: AGENDA DIÁRIA & ENCAIXES --}}
                    <div x-show="activeShowcaseTab === 'agenda'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-5 space-y-4">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 text-amber-300 text-xs font-bold">
                                <span>📅</span>
                                <span>Visão por Cadeira em Tempo Real</span>
                            </div>
                            <h3 class="text-2xl sm:text-3xl font-black text-white leading-tight">
                                Agenda Diária Visual com Bloqueio de Almoço e Encaixe em 5 Segundos
                            </h3>
                            <p class="text-sm text-slate-300 leading-relaxed">
                                Visualize todas as cadeiras da sua barbearia lado a lado. Saiba quem está na cadeira, quem já confirmou e lance encaixes de clientes de balcão com apenas 2 cliques.
                            </p>
                            <ul class="space-y-2.5 text-xs text-slate-300 pt-2">
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Intervalo de Almoço Individual:</strong> Bloqueia automaticamente a pausa de cada barbeiro</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Confirmação via WhatsApp:</strong> Envie lembrete pronto com horário e serviço em 1 clique</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Múltiplos Serviços no Mesmo Horário:</strong> Soma automática do tempo de Corte + Barba + Sobrancelha</span>
                                </li>
                            </ul>
                        </div>
                        <div class="lg:col-span-7">
                            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4 sm:p-6 shadow-2xl space-y-4">
                                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                                    <div>
                                        <span class="text-xs font-black text-white">Agenda Diária da Equipe • Sábado</span>
                                        <span class="block text-[11px] text-slate-400">18 cortes agendados • R$ 940,00 previsto hoje</span>
                                    </div>
                                    <span class="px-3 py-1.5 rounded-xl bg-amber-500 text-slate-950 font-black text-xs">+ Novo Encaixe</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    {{-- Coluna Barbeiro 1 --}}
                                    <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3 space-y-2.5">
                                        <div class="flex items-center justify-between pb-2 border-b border-slate-800">
                                            <div class="flex items-center gap-2">
                                                <div class="w-7 h-7 rounded-full bg-amber-500 text-slate-950 font-black text-xs flex items-center justify-center">M</div>
                                                <div>
                                                    <div class="text-xs font-bold text-white">Marinho (Master)</div>
                                                    <div class="text-[10px] text-slate-400">08:00 às 19:00 • Almoço 12h-13h</div>
                                                </div>
                                            </div>
                                            <span class="text-[10px] font-mono text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full">9 cortes</span>
                                        </div>
                                        <div class="p-2.5 rounded-lg bg-slate-950 border-l-4 border-emerald-500 flex items-center justify-between">
                                            <div>
                                                <div class="text-xs font-bold text-white">09:00 • Rafael Costa</div>
                                                <div class="text-[10px] text-slate-400">Corte Degradê + Barboterapia (60 min)</div>
                                            </div>
                                            <span class="text-[10px] font-bold bg-emerald-500/20 text-emerald-300 px-2 py-0.5 rounded">✓ Concluído</span>
                                        </div>
                                        <div class="p-2.5 rounded-lg bg-slate-950 border-l-4 border-amber-500 flex items-center justify-between">
                                            <div>
                                                <div class="text-xs font-bold text-white">10:00 • Lucas Mendes</div>
                                                <div class="text-[10px] text-slate-400">Corte Social + Sobrancelha (45 min)</div>
                                            </div>
                                            <span class="text-[10px] font-bold bg-amber-500/20 text-amber-300 px-2 py-0.5 rounded">✂️ Na Cadeira</span>
                                        </div>
                                    </div>
                                    {{-- Coluna Barbeiro 2 --}}
                                    <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3 space-y-2.5">
                                        <div class="flex items-center justify-between pb-2 border-b border-slate-800">
                                            <div class="flex items-center gap-2">
                                                <div class="w-7 h-7 rounded-full bg-sky-500 text-slate-950 font-black text-xs flex items-center justify-center">G</div>
                                                <div>
                                                    <div class="text-xs font-bold text-white">Gabriel Barber</div>
                                                    <div class="text-[10px] text-slate-400">09:00 às 20:00 • Comissão 50%</div>
                                                </div>
                                            </div>
                                            <span class="text-[10px] font-mono text-sky-400 bg-sky-500/10 px-2 py-0.5 rounded-full">9 cortes</span>
                                        </div>
                                        <div class="p-2.5 rounded-lg bg-slate-950 border-l-4 border-sky-500 flex items-center justify-between">
                                            <div>
                                                <div class="text-xs font-bold text-white">09:30 • Bruno Oliveira</div>
                                                <div class="text-[10px] text-slate-400">Combo VIP Corte + Barba (60 min)</div>
                                            </div>
                                            <span class="text-[10px] font-bold bg-sky-500/20 text-sky-300 px-2 py-0.5 rounded">Confirmado</span>
                                        </div>
                                        <div class="p-2.5 rounded-lg bg-slate-950 border-l-4 border-purple-500 flex items-center justify-between">
                                            <div>
                                                <div class="text-xs font-bold text-white">10:30 • Thiago Rocha</div>
                                                <div class="text-[10px] text-slate-400">Corte Navalhado + Pomada (30 min)</div>
                                            </div>
                                            <span class="text-[10px] font-bold bg-purple-500/20 text-purple-300 px-2 py-0.5 rounded">Agendado</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ABA 2: PÁGINA PÚBLICA WHITE-LABEL & PWA --}}
                    <div x-show="activeShowcaseTab === 'vitrine'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-5 space-y-4">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-300 text-xs font-bold">
                                <span>🌐</span>
                                <span>White-Label + App Instalável (PWA)</span>
                            </div>
                            <h3 class="text-2xl sm:text-3xl font-black text-white leading-tight">
                                Seu cliente agenda em 30 segundos pelo link da Bio ou instala o App da sua Barbearia
                            </h3>
                            <p class="text-sm text-slate-300 leading-relaxed">
                                Esqueça aplicativos que obrigam o cliente a lembrar senha ou baixar 80MB na loja. Sua barbearia ganha um endereço exclusivo com a <strong>sua logomarca, foto de capa e cor personalizada</strong>, que também instala como aplicativo direto na tela inicial do celular.
                            </p>
                            <ul class="space-y-2.5 text-xs text-slate-300 pt-2">
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Identidade Visual Própria:</strong> Escolha a cor da sua marca, logotipo e banner pelo painel</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Atalho de App Nativo (PWA):</strong> Ícone da sua barbearia na tela inicial do Android e iPhone</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Zero Conflito de Horários:</strong> Calcula automaticamente a duração somada dos serviços escolhidos</span>
                                </li>
                            </ul>
                        </div>
                        <div class="lg:col-span-7">
                            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-5 shadow-2xl space-y-4">
                                <div class="flex items-center justify-between bg-slate-900 p-3.5 rounded-2xl border border-slate-800">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center font-black text-lg">💈</div>
                                        <div>
                                            <div class="text-sm font-black text-white">Barbearia Imperial Club</div>
                                            <div class="text-[11px] text-slate-400">📍 Fortaleza / CE • Link Oficial de Agendamento</div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-amber-400 text-[11px] font-bold">📲 Instalar App</span>
                                        <span class="px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-bold">WhatsApp</span>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="p-3.5 rounded-xl bg-slate-900 border-2 border-amber-500 flex items-center justify-between">
                                        <div>
                                            <div class="text-xs font-bold text-white">✓ Corte Degradê Navalhado</div>
                                            <div class="text-[11px] text-slate-400">30 min • Toalha quente inclusa</div>
                                        </div>
                                        <span class="text-xs font-black text-amber-400">R$ 45,00</span>
                                    </div>
                                    <div class="p-3.5 rounded-xl bg-slate-900 border-2 border-amber-500 flex items-center justify-between">
                                        <div>
                                            <div class="text-xs font-bold text-white">✓ Barboterapia com Ozônio</div>
                                            <div class="text-[11px] text-slate-400">30 min • Hidratação completa</div>
                                        </div>
                                        <span class="text-xs font-black text-amber-400">R$ 35,00</span>
                                    </div>
                                </div>
                                <div class="p-3.5 rounded-xl bg-slate-900/80 border border-slate-800 flex items-center justify-between">
                                    <div class="text-xs text-slate-300">
                                        <strong>2 serviços selecionados</strong> (60 min) • Horário: <span class="text-amber-400 font-bold">Hoje às 16:00</span>
                                    </div>
                                    <span class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 font-black text-xs">Confirmar R$ 80,00 ➔</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ABA 3: COMISSÕES & RECIBO JURÍDICO --}}
                    <div x-show="activeShowcaseTab === 'comissoes'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-5 space-y-4">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 text-amber-300 text-xs font-bold">
                                <span>💰</span>
                                <span>Transparência & Segurança Trabalhista</span>
                            </div>
                            <h3 class="text-2xl sm:text-3xl font-black text-white leading-tight">
                                Fechamento de Comissões em 1 Clique com Recibo de Quitação Assinável
                            </h3>
                            <p class="text-sm text-slate-300 leading-relaxed">
                                Chega de somar comissões na calculadora no fim do expediente. O AuroBarber separa automaticamente a porcentagem de cada barbeiro e a retenção líquida da barbearia, gerando um <strong>Recibo com Canhoto Jurídico de Quitação</strong> pronto para impressão.
                            </p>
                            <ul class="space-y-2.5 text-xs text-slate-300 pt-2">
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Porcentagem Personalizada:</strong> Defina 40%, 50%, 60% individualmente por barbeiro</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Filtro por Período:</strong> Apure o dia, a semana ou o mês inteiro instantaneamente</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Recibo com Canhoto de Quitação:</strong> Comprovante formal com número de protocolo e assinatura</span>
                                </li>
                            </ul>
                        </div>
                        <div class="lg:col-span-7">
                            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-5 shadow-2xl space-y-4">
                                <div class="grid grid-cols-3 gap-3">
                                    <div class="p-3.5 rounded-xl bg-slate-900 border border-slate-800">
                                        <div class="text-[10px] uppercase font-bold text-slate-400">Produção da Semana</div>
                                        <div class="text-lg font-black text-white mt-0.5">R$ 2.840,00</div>
                                        <div class="text-[10px] text-slate-500">58 cortes concluídos</div>
                                    </div>
                                    <div class="p-3.5 rounded-xl bg-slate-900 border border-amber-500/30">
                                        <div class="text-[10px] uppercase font-bold text-amber-400">Comissão Barbeiro (50%)</div>
                                        <div class="text-lg font-black text-amber-400 mt-0.5">R$ 1.420,00</div>
                                        <div class="text-[10px] text-slate-500">Líquido a repassar</div>
                                    </div>
                                    <div class="p-3.5 rounded-xl bg-slate-900 border border-emerald-500/30">
                                        <div class="text-[10px] uppercase font-bold text-emerald-400">Lucro da Barbearia</div>
                                        <div class="text-lg font-black text-emerald-400 mt-0.5">R$ 1.420,00</div>
                                        <div class="text-[10px] text-slate-500">Retenção da casa</div>
                                    </div>
                                </div>
                                <div class="p-4 rounded-xl bg-slate-900/90 border border-slate-800 flex items-center justify-between">
                                    <div>
                                        <div class="text-xs font-bold text-white">Recibo #00142 • Liquidado via PIX</div>
                                        <div class="text-[11px] text-slate-400">Declaração de quitação pronta para impressão térmica ou PDF</div>
                                    </div>
                                    <span class="px-3.5 py-2 rounded-xl bg-emerald-500 text-slate-950 font-black text-xs">🖨️ Imprimir Recibo</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ABA 4: COMANDA DE BAR, PRODUTOS & CAIXA --}}
                    <div x-show="activeShowcaseTab === 'comanda'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-5 space-y-4">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 text-amber-300 text-xs font-bold">
                                <span>🍺</span>
                                <span>Aumente o Ticket Médio em cada Corte</span>
                            </div>
                            <h3 class="text-2xl sm:text-3xl font-black text-white leading-tight">
                                Comanda Integrada com Estoque de Bebidas, Pomadas e Fechamento de Caixa
                            </h3>
                            <p class="text-sm text-slate-300 leading-relaxed">
                                O cliente pediu uma cerveja gelada ou levou uma pomada modeladora durante o corte? Adicione tudo na mesma comanda ao concluir o atendimento. O sistema soma no total a receber, lança no caixa e dá baixa automática no estoque.
                            </p>
                            <ul class="space-y-2.5 text-xs text-slate-300 pt-2">
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Alerta de Estoque Mínimo:</strong> Avisa em vermelho quando a cerveja ou lâmina está acabando</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Venda Rápida de Balcão:</strong> Venda produtos avulsos mesmo sem agendamento</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Gaveta & Fluxo Diário:</strong> Separação exata de PIX, Cartão, Dinheiro, Sangrias e Suprimentos</span>
                                </li>
                            </ul>
                        </div>
                        <div class="lg:col-span-7">
                            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-5 shadow-2xl space-y-3">
                                <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Checkout da Comanda #418 • Cliente: Diego Martins</div>
                                <div class="p-3 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-between text-xs">
                                    <span class="text-white font-bold">✂️ Corte Degradê + Barba</span>
                                    <span class="text-slate-300 font-mono">R$ 65,00</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-between text-xs">
                                    <span class="text-amber-400 font-bold">🍺 2x Cerveja Heineken Long Neck (Estoque: 24 un.)</span>
                                    <span class="text-amber-400 font-mono">+ R$ 24,00</span>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-between text-xs">
                                    <span class="text-sky-400 font-bold">💈 1x Pomada Matte Efeito Seco 120g</span>
                                    <span class="text-sky-400 font-mono">+ R$ 35,00</span>
                                </div>
                                <div class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-between">
                                    <span class="text-xs font-black text-emerald-300">TOTAL RECEBIDO NO PIX</span>
                                    <span class="text-lg font-black text-emerald-400 font-mono">R$ 124,00</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ABA 5: CARTÃO FIDELIDADE & CLIENTES SUMIDOS --}}
                    <div x-show="activeShowcaseTab === 'fidelidade'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-5 space-y-4">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-pink-500/15 text-pink-300 text-xs font-bold">
                                <span>🎁</span>
                                <span>Retenção & Recuperação Automática</span>
                            </div>
                            <h3 class="text-2xl sm:text-3xl font-black text-white leading-tight">
                                Cartão Fidelidade Digital e Alerta de "Clientes Sumidos" com WhatsApp em 1 Clique
                            </h3>
                            <p class="text-sm text-slate-300 leading-relaxed">
                                A cada atendimento concluído, o sistema soma automaticamente <strong>+1 selo no Cartão Fidelidade</strong> do cliente. E quando um cliente passa mais de 20 dias sem cortar, ele entra na fila de recuperação para você chamá-lo no WhatsApp com mensagem pronta!
                            </p>
                            <ul class="space-y-2.5 text-xs text-slate-300 pt-2">
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Fim do Cartãozinho de Papel:</strong> O sistema controla quantos selos cada cliente tem</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Alerta de Retorno (+20 dias):</strong> Recupere clientes antes que eles cortem no concorrente</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Aniversariantes do Mês:</strong> Envie parabéns e convite especial pelo WhatsApp</span>
                                </li>
                            </ul>
                        </div>
                        <div class="lg:col-span-7">
                            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-5 shadow-2xl space-y-3">
                                <div class="p-3.5 rounded-xl bg-slate-900 border border-slate-800 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div class="text-xs font-black text-white">Henrique Soares • (85) 99812-4400</div>
                                        <div class="text-[11px] text-slate-400">Preferência: Degradê na zero alta, gosta de café expresso</div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-black">🎁 PRÊMIO LIBERADO (10/10 selos)</span>
                                        <span class="px-3 py-1 rounded-lg bg-amber-500 text-slate-950 text-[11px] font-black">Resgatar Corte</span>
                                    </div>
                                </div>
                                <div class="p-3.5 rounded-xl bg-slate-900 border border-slate-800 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div class="text-xs font-black text-white">Matheus Lima • (85) 98744-1122</div>
                                        <div class="text-[11px] text-rose-400 font-semibold">⏰ Último corte há 26 dias • Hora de chamar!</div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-1 rounded-full bg-amber-500/20 text-amber-300 text-[10px] font-bold">⭐ 7 / 10 selos</span>
                                        <span class="px-3 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-bold">💬 Chamar WhatsApp</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ABA 6: VISÃO RESTRITA DO BARBEIRO --}}
                    <div x-show="activeShowcaseTab === 'barbeiro'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-5 space-y-4">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-purple-500/15 text-purple-300 text-xs font-bold">
                                <span>💈</span>
                                <span>Privacidade Financeira Absoluta</span>
                            </div>
                            <h3 class="text-2xl sm:text-3xl font-black text-white leading-tight">
                                Acesso Individual para cada Barbeiro ver apenas a Própria Agenda e Comissão
                            </h3>
                            <p class="text-sm text-slate-300 leading-relaxed">
                                Crie um login para cada profissional da sua equipe. Quando o barbeiro entra pelo celular dele, o AuroBarber ativa automaticamente a <strong>Visão Restrita</strong>: ele acompanha os próprios agendamentos do dia e quanto já ganhou de comissão, sem ver o faturamento da barbearia nem a agenda dos colegas.
                            </p>
                            <ul class="space-y-2.5 text-xs text-slate-300 pt-2">
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Sigilo do Caixa Geral:</strong> O barbeiro não vê o lucro da casa nem relatórios estratégicos</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Segurança na Liquidação:</strong> Apenas o dono/gerente pode dar baixa como pago nas comissões</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="text-emerald-400 font-bold">✓</span>
                                    <span><strong>Avaliação 5 Estrelas Pós-Corte:</strong> O cliente avalia o atendimento pelo link enviado no WhatsApp</span>
                                </li>
                            </ul>
                        </div>
                        <div class="lg:col-span-7">
                            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-5 shadow-2xl space-y-4">
                                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                                    <span class="text-xs font-bold text-purple-400">🔒 Visão Restrita do Colaborador • Logado como: Gabriel Barber</span>
                                    <span class="text-[10px] bg-purple-500/20 text-purple-300 px-2.5 py-0.5 rounded-full font-bold">Apenas Meus Dados</span>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                    <div class="p-3 rounded-xl bg-slate-900 border border-slate-800">
                                        <div class="text-[10px] text-slate-400">Minha Comissão Hoje</div>
                                        <div class="text-sm font-black text-emerald-400 mt-0.5">R$ 185,00</div>
                                    </div>
                                    <div class="p-3 rounded-xl bg-slate-900 border border-slate-800">
                                        <div class="text-[10px] text-slate-400">Meus Cortes Hoje</div>
                                        <div class="text-sm font-black text-white mt-0.5">8 clientes</div>
                                    </div>
                                    <div class="p-3 rounded-xl bg-slate-900 border border-slate-800">
                                        <div class="text-[10px] text-slate-400">Comissão no Mês</div>
                                        <div class="text-sm font-black text-sky-400 mt-0.5">R$ 3.420,00</div>
                                    </div>
                                    <div class="p-3 rounded-xl bg-slate-900 border border-slate-800">
                                        <div class="text-[10px] text-slate-400">Pendente a Receber</div>
                                        <div class="text-sm font-black text-amber-400 mt-0.5">R$ 640,00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- MÓDULOS INTEGRADOS DO ECOSSISTEMA --}}
        <section id="modulos" class="py-20 sm:py-28 bg-slate-950 border-b border-slate-800/80 relative">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-3xl mx-auto mb-14">
                    <span class="text-xs font-bold text-amber-400 uppercase tracking-widest">Ecossistema Completo</span>
                    <h2 class="text-2xl sm:text-4xl font-black text-white mt-1.5 tracking-tight">
                        Cálculo automático de comissões por barbeiro
                    </h2>
                    <p class="text-sm sm:text-base text-slate-400 mt-3 leading-relaxed">
                        Sem cobrança extra por módulo e sem taxas escondidas sobre os seus cortes.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="rounded-2xl border border-slate-800/90 bg-slate-900/60 p-6 hover:border-amber-500/40 hover:bg-slate-900 transition-all duration-300 group">
                        <div class="h-12 w-12 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition-transform">📱</div>
                        <h3 class="text-base font-bold text-white group-hover:text-amber-400 transition">Página Pública & App PWA</h3>
                        <p class="text-xs text-slate-400 mt-2 leading-relaxed">Link próprio White-Label com suas cores e logotipo, instalável na tela inicial do celular dos seus clientes.</p>
                    </div>

                    <div class="rounded-2xl border border-slate-800/90 bg-slate-900/60 p-6 hover:border-emerald-500/40 hover:bg-slate-900 transition-all duration-300 group">
                        <div class="h-12 w-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition-transform">💰</div>
                        <h3 class="text-base font-bold text-white group-hover:text-emerald-400 transition">Comissões & Recibos</h3>
                        <p class="text-xs text-slate-400 mt-2 leading-relaxed">Cálculo automático de comissões por barbeiro e emissão de recibo jurídico assinado para segurança trabalhista.</p>
                    </div>

                    <div class="rounded-2xl border border-slate-800/90 bg-slate-900/60 p-6 hover:border-sky-500/40 hover:bg-slate-900 transition-all duration-300 group">
                        <div class="h-12 w-12 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-400 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition-transform">🍺</div>
                        <h3 class="text-base font-bold text-white group-hover:text-sky-400 transition">Bar, Produtos & Estoque</h3>
                        <p class="text-xs text-slate-400 mt-2 leading-relaxed">Controle de bebidas, pomadas e insumos com alerta de estoque baixo e lançamento direto na comanda do corte.</p>
                    </div>

                    <div class="rounded-2xl border border-slate-800/90 bg-slate-900/60 p-6 hover:border-pink-500/40 hover:bg-slate-900 transition-all duration-300 group">
                        <div class="h-12 w-12 rounded-xl bg-pink-500/10 border border-pink-500/20 text-pink-400 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition-transform">🎁</div>
                        <h3 class="text-base font-bold text-white group-hover:text-pink-400 transition">Cartão Fidelidade & CRM</h3>
                        <p class="text-xs text-slate-400 mt-2 leading-relaxed">Selos automáticos a cada visita, alerta de clientes sumidos há +20 dias e lista de aniversariantes do mês.</p>
                    </div>

                    <div class="rounded-2xl border border-slate-800/90 bg-slate-900/60 p-6 hover:border-purple-500/40 hover:bg-slate-900 transition-all duration-300 group">
                        <div class="h-12 w-12 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-400 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition-transform">💈</div>
                        <h3 class="text-base font-bold text-white group-hover:text-purple-400 transition">Acesso Restrito do Barbeiro</h3>
                        <p class="text-xs text-slate-400 mt-2 leading-relaxed">Cada colaborador acessa pelo próprio celular apenas sua agenda e extrato de comissões, sem ver o caixa da casa.</p>
                    </div>

                    <div class="rounded-2xl border border-slate-800/90 bg-slate-900/60 p-6 hover:border-cyan-500/40 hover:bg-slate-900 transition-all duration-300 group">
                        <div class="h-12 w-12 rounded-xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-400 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition-transform">🏦</div>
                        <h3 class="text-base font-bold text-white group-hover:text-cyan-400 transition">Fechamento de Caixa Diário</h3>
                        <p class="text-xs text-slate-400 mt-2 leading-relaxed">Controle de abertura de gaveta, sangrias, suprimentos e conferência por PIX, Dinheiro, Crédito e Débito.</p>
                    </div>

                    <div class="rounded-2xl border border-slate-800/90 bg-slate-900/60 p-6 hover:border-orange-500/40 hover:bg-slate-900 transition-all duration-300 group">
                        <div class="h-12 w-12 rounded-xl bg-orange-500/10 border border-orange-500/20 text-orange-400 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition-transform">⭐</div>
                        <h3 class="text-base font-bold text-white group-hover:text-orange-400 transition">Pesquisa 5 Estrelas & Ranking</h3>
                        <p class="text-xs text-slate-400 mt-2 leading-relaxed">Link pós-atendimento para o cliente avaliar de 1 a 5 estrelas e relatórios de desempenho da equipe.</p>
                    </div>

                    <div class="rounded-2xl border border-slate-800/90 bg-slate-900/60 p-6 hover:border-indigo-500/40 hover:bg-slate-900 transition-all duration-300 group">
                        <div class="h-12 w-12 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition-transform">🛡️</div>
                        <h3 class="text-base font-bold text-white group-hover:text-indigo-400 transition">Segurança 2FA + 30 Dias</h3>
                        <p class="text-xs text-slate-400 mt-2 leading-relaxed">Autenticação em 2 fatores (App ou E-mail) com opção de lembrar seu dispositivo confiável por 30 dias.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- COMPARATIVO BRUTAL --}}
        <section id="comparativo" class="py-20 sm:py-28 bg-slate-900/60 border-b border-slate-800/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-3xl mx-auto mb-16">
                    <span class="text-xs font-bold text-amber-400 uppercase tracking-widest">A Evolução da Sua Barbearia</span>
                    <h2 class="text-2xl sm:text-4xl font-black text-white mt-1.5 tracking-tight">
                        Controle financeiro e caixa diário
                    </h2>
                    <p class="text-sm sm:text-base text-slate-400 mt-3 leading-relaxed">
                        Compare a rotina de quem ainda depende de caderno ou aplicativos engessados versus a liberdade do AuroBarber Cloud.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-5xl mx-auto">
                    {{-- Coluna 1: O Jeito Antigo --}}
                    <div class="rounded-3xl border border-rose-500/30 bg-slate-950/80 p-8 space-y-6">
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-2xl bg-rose-500/15 text-rose-400 font-black text-xl flex items-center justify-center">✕</div>
                            <div>
                                <h3 class="text-lg font-black text-white">WhatsApp Manual, Caderno ou Apps Caros</h3>
                                <span class="text-xs text-rose-400 font-semibold">Tempo perdido, furos na agenda e taxas ocultas</span>
                            </div>
                        </div>

                        <ul class="space-y-4 text-xs sm:text-sm text-slate-300">
                            <li class="flex items-start gap-3">
                                <span class="text-rose-400 font-black mt-0.5">✕</span>
                                <span>Parar o corte a cada 10 minutos para responder "Tem vaga hoje às 17h?" no WhatsApp.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="text-rose-400 font-black mt-0.5">✕</span>
                                <span>Clientes que desistem de agendar porque o aplicativo pede cadastro longo, e-mail e senha.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="text-rose-400 font-black mt-0.5">✕</span>
                                <span>Confusão no sábado à noite para somar os cortes e descontar vales de cada barbeiro.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="text-rose-400 font-black mt-0.5">✕</span>
                                <span>Cervejas e pomadas que somem da geladeira/prateleira sem serem anotadas na comanda.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="text-rose-400 font-black mt-0.5">✕</span>
                                <span>Clientes fiéis que passam 40 dias sem voltar porque ninguém mandou um lembrete.</span>
                            </li>
                        </ul>
                    </div>

                    {{-- Coluna 2: Com AuroBarber --}}
                    <div class="rounded-3xl border-2 border-amber-500/50 bg-slate-950 p-8 space-y-6 shadow-2xl shadow-amber-500/10 relative">
                        <div class="absolute -top-3.5 right-6 px-3 py-1 rounded-full bg-gradient-to-r from-amber-500 to-amber-400 text-slate-950 font-black text-[10px] uppercase tracking-wider shadow">
                            Padrão Ouro Aurosoft
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-2xl bg-amber-500/15 text-amber-400 font-black text-xl flex items-center justify-center">✓</div>
                            <div>
                                <h3 class="text-lg font-black text-white">Com AuroBarber Cloud</h3>
                                <span class="text-xs text-amber-400 font-semibold">Agenda 24h, controle absoluto e fidelização</span>
                            </div>
                        </div>

                        <ul class="space-y-4 text-xs sm:text-sm text-slate-200">
                            <li class="flex items-start gap-3">
                                <span class="text-emerald-400 font-black mt-0.5">✓</span>
                                <span><strong>Agendamento 24h em 30 segundos:</strong> o cliente escolhe serviço e horário sozinho, até de madrugada.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="text-emerald-400 font-black mt-0.5">✓</span>
                                <span><strong>App Instalável (PWA) sem Senha:</strong> atalho direto na tela inicial do celular com a marca da sua barbearia.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="text-emerald-400 font-black mt-0.5">✓</span>
                                <span><strong>Comissões Automáticas & Visão Restrita:</strong> cada barbeiro acompanha sua comissão e assina o recibo formal.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="text-emerald-400 font-black mt-0.5">✓</span>
                                <span><strong>Comanda de Bar & Estoque Integrado:</strong> bebidas e cosméticos somados no corte com baixa automática.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="text-emerald-400 font-black mt-0.5">✓</span>
                                <span><strong>Máquina de Retorno:</strong> cartão fidelidade digital e alerta automático para chamar clientes sumidos no WhatsApp.</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        {{-- CALCULADORA INTERATIVA DE LUCRO & RETORNO --}}
        <section id="calculadora" class="py-20 sm:py-28 bg-slate-950 border-b border-slate-800/80">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rounded-3xl border border-slate-800 bg-gradient-to-br from-slate-900 via-slate-900/90 to-amber-950/20 p-8 sm:p-12 shadow-2xl space-y-10">
                    <div class="text-center max-w-2xl mx-auto space-y-2">
                        <span class="text-xs font-bold text-amber-400 uppercase tracking-widest">Simulador de Impacto Financeiro</span>
                        <h2 class="text-2xl sm:text-4xl font-black text-white">Quanto sua barbearia pode faturar a mais por ano?</h2>
                        <p class="text-xs sm:text-sm text-slate-400">
                            Ajuste abaixo a média de atendimentos diários da sua barbearia e veja o ganho estimado com redução de faltas, retorno de clientes e comanda de produtos:
                        </p>
                    </div>

                    {{-- Sliders Interativos --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 max-w-3xl mx-auto">
                        <div class="space-y-3 bg-slate-950/60 p-5 rounded-2xl border border-slate-800">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span class="text-slate-400">Cortes realizados por dia:</span>
                                <span class="text-xl font-black text-amber-400 font-mono" x-text="calcCutsPerDay + ' cortes/dia'"></span>
                            </div>
                            <input
                                type="range"
                                min="5"
                                max="80"
                                step="1"
                                x-model="calcCutsPerDay"
                                class="w-full h-3 bg-slate-800 rounded-lg appearance-none cursor-pointer accent-amber-500"
                            />
                            <div class="flex justify-between text-[10px] text-slate-500 font-mono">
                                <span>5/dia</span>
                                <span>25/dia</span>
                                <span>50/dia</span>
                                <span>80/dia</span>
                            </div>
                        </div>

                        <div class="space-y-3 bg-slate-950/60 p-5 rounded-2xl border border-slate-800">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span class="text-slate-400">Ticket Médio atual:</span>
                                <span class="text-xl font-black text-emerald-400 font-mono" x-text="'R$ ' + calcAvgTicket"></span>
                            </div>
                            <input
                                type="range"
                                min="25"
                                max="120"
                                step="5"
                                x-model="calcAvgTicket"
                                class="w-full h-3 bg-slate-800 rounded-lg appearance-none cursor-pointer accent-emerald-500"
                            />
                            <div class="flex justify-between text-[10px] text-slate-500 font-mono">
                                <span>R$ 25</span>
                                <span>R$ 50</span>
                                <span>R$ 85</span>
                                <span>R$ 120</span>
                            </div>
                        </div>
                    </div>

                    {{-- Resultados da Calculadora --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                        <div class="p-5 rounded-2xl bg-slate-950/80 border border-slate-800 text-center">
                            <span class="text-xs text-slate-400 font-medium block">Tempo Poupado no WhatsApp</span>
                            <div class="text-2xl sm:text-3xl font-black text-amber-400 font-mono mt-1" x-text="Math.round(calcCutsPerDay * 2.2) + 'h / mês'"></div>
                            <span class="text-[11px] text-slate-500 mt-1 block">Com agendamento online automático</span>
                        </div>

                        <div class="p-5 rounded-2xl bg-slate-950/80 border border-slate-800 text-center">
                            <span class="text-xs text-slate-400 font-medium block">Receita Extra (Retorno + Bar)</span>
                            <div class="text-2xl sm:text-3xl font-black text-emerald-400 font-mono mt-1" x-text="'+ R$ ' + (Math.round(calcCutsPerDay * 26 * calcAvgTicket * 0.16)).toLocaleString('pt-BR') + ' / mês'"></div>
                            <span class="text-[11px] text-slate-500 mt-1 block">Clientes recuperados + produtos na comanda</span>
                        </div>

                        <div class="p-5 rounded-2xl bg-slate-950/80 border border-slate-800 text-center">
                            <span class="text-xs text-slate-400 font-medium block">Crescimento Anual Estimado</span>
                            <div class="text-2xl sm:text-3xl font-black text-sky-400 font-mono mt-1" x-text="'+ R$ ' + (Math.round(calcCutsPerDay * 26 * calcAvgTicket * 0.16 * 12)).toLocaleString('pt-BR') + ' / ano'"></div>
                            <span class="text-[11px] text-slate-500 mt-1 block">Lucro retido sem taxas por agendamento</span>
                        </div>
                    </div>

                    <div class="text-center pt-2">
                        <button
                            type="button"
                            @click="leadModalOpen = true"
                            class="inline-flex items-center gap-2 px-8 py-3.5 rounded-xl bg-emerald-500 bg-gradient-to-r from-emerald-500 to-emerald-400 hover:from-emerald-400 hover:to-emerald-300 text-slate-950 font-black text-xs transition shadow-lg shadow-emerald-500/25 active:scale-95 cursor-pointer"
                        >
                            <span>🚀</span>
                            <span>Quero Alcançar Esses Números na Minha Barbearia</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- PLANOS DINÂMICOS DO BANCO / CMS --}}
        <x-blocks.pricing-plans :plans="$activeSaasPlans" />

        {{-- FAQ EM 2 COLUNAS --}}
        <section id="faq" class="py-16 sm:py-24 bg-slate-950 border-b border-slate-800/80">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <h2 class="text-2xl sm:text-3xl font-black text-white tracking-tight">Perguntas Frequentes</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-8">
                    <div class="space-y-2">
                        <h3 class="font-bold text-sm sm:text-base text-white">
                            O cliente precisa baixar aplicativo ou criar senha para agendar?
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
                            Não. O cliente acessa seu link exclusivo pelo Instagram ou WhatsApp, escolhe o serviço, o barbeiro e o horário livre e confirma em 30 segundos. Se quiser, pode instalar como app na tela inicial do celular.
                        </p>
                    </div>

                    <div class="space-y-2">
                        <h3 class="font-bold text-sm sm:text-base text-white">
                            Meus barbeiros conseguem ver o faturamento total da barbearia?
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
                            Não. Cada colaborador acessa apenas a própria agenda e o próprio extrato de comissões, sem acesso ao caixa geral, lucro da casa, estoque ou configurações.
                        </p>
                    </div>

                    <div class="space-y-2">
                        <h3 class="font-bold text-sm sm:text-base text-white">
                            O sistema cobra porcentagem sobre agendamentos ou Pix?
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
                            Zero taxa. 100% do valor pago pelos seus clientes (Pix, cartão ou dinheiro) fica com você. Você paga apenas a assinatura fixa mensal do plano escolhido.
                        </p>
                    </div>

                    <div class="space-y-2">
                        <h3 class="font-bold text-sm sm:text-base text-white">
                            Consigo personalizar logo, cores, serviços e horários?
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
                            Sim. Pelo painel de configurações você altera a qualquer momento o nome, link, cor da marca, logotipo, foto de capa, horários de funcionamento e regras do Cartão Fidelidade.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- CTA FINAL DE ALTO CONTRASTE --}}
        <section class="py-16 sm:py-24 bg-slate-950 border-b border-slate-800/80">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rounded-2xl bg-amber-500 text-slate-950 px-6 py-12 sm:px-12 sm:py-16 text-center space-y-5 shadow-2xl">
                    <h2 class="text-2xl sm:text-4xl font-black tracking-tight">
                        Garanta sua vantagem competitiva hoje mesmo
                    </h2>
                    <p class="text-sm sm:text-base text-slate-900/90 max-w-xl mx-auto font-medium leading-relaxed">
                        Cadastre seus barbeiros, compartilhe seu link exclusivo no Instagram e veja os agendamentos entrarem no automático.
                    </p>
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                        <button
                            type="button"
                            @click="leadModalOpen = true"
                            class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-slate-950 hover:bg-slate-900 text-white font-black text-sm transition shadow-lg active:scale-95 cursor-pointer"
                        >
                            Solicitar Liberação Agora
                        </button>

                        <button
                            type="button"
                            @click="tenantModalOpen = true"
                            class="w-full sm:w-auto px-8 py-3.5 rounded-xl border border-slate-950/30 hover:border-slate-950 bg-transparent hover:bg-slate-950/10 text-slate-950 font-bold text-sm transition active:scale-95 cursor-pointer"
                        >
                            Já Sou Cliente &middot; Acessar Painel
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <x-blocks.testimonials :testimonials="$publishedTestimonials ?? collect()" />
    </main>

        {{-- Footer Reutilizável com Links Legais e SSL --}}
        <x-landing-footer />

        {{-- Modais Reutilizáveis com Turnstile e Proteção Anti-Bot --}}
        <x-landing-lead-modal
            :activeSaasPlans="$activeSaasPlans ?? collect()"
            :commercialWhatsapp="$commercialWhatsapp"
        />

        <x-landing-barbershop-modal
            :activeBarbershops="$activeBarbershops"
        />
    </div>
</x-layouts.app>
