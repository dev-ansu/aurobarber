@extends('layouts.mobile-app')

@section('title', 'AuroBarber • App')
@section('app_title', 'AuroBarber')
@section('description', 'Agende seu corte na sua barbearia favorita ou gerencie sua agenda diária pelo App AuroBarber.')

@section('content')
<div
    x-data="auroHubApp({
        barbershops: {{ Js::from($barbershops) }},
        cities: {{ Js::from($cities) }},
        demoShop: {{ Js::from($demoShop) }},
        staffShops: {{ Js::from($staffShops) }},
        authUser: {{ Js::from($authUser) }},
        initialTab: {{ Js::from($initialTab) }}
    })"
    class="flex flex-col min-h-[100dvh]"
>
    {{-- TOP APP BAR (NATIVA TRANSLÚCIDA) --}}
    <header class="sticky top-0 z-30 pt-safe pb-3 px-4 bg-slate-950/85 backdrop-blur-xl border-b border-slate-800/70">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="h-9 w-9 shrink-0 rounded-2xl bg-gradient-to-br from-amber-400 to-amber-600 text-slate-950 flex items-center justify-center font-black text-base shadow-lg shadow-amber-500/20">
                    A
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-sm font-black tracking-tight text-white">Auro<span class="text-amber-400">Barber</span></span>
                        <span class="rounded-full bg-amber-500/15 border border-amber-500/30 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-amber-300">App</span>
                    </div>
                    <p class="text-[11px] text-slate-400 truncate" x-text="headerSubtitle()"></p>
                </div>
            </div>

            <button
                type="button"
                x-show="!isStandalone"
                @click="$dispatch('open-install-sheet')"
                class="app-tap shrink-0 inline-flex items-center gap-1.5 rounded-full bg-amber-500 hover:bg-amber-400 text-slate-950 px-3 py-1.5 text-xs font-black shadow-md shadow-amber-500/20"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3"/></svg>
                <span>Instalar</span>
            </button>
        </div>
    </header>

    {{-- CONTEÚDO PRINCIPAL (TROCA INSTANTÂNEA DE ABAS) --}}
    <main class="flex-1 px-4 pt-4 pb-nav-safe space-y-5">

        {{-- ==================== ABA 1: INÍCIO ==================== --}}
        <section x-show="tab === 'home'" x-transition.opacity.duration.150ms class="space-y-5">
            {{-- Saudação --}}
            <div>
                <p class="text-xs font-semibold text-amber-400" x-text="greeting()"></p>
                <h1 class="text-xl font-black text-white tracking-tight mt-0.5">O que vamos fazer hoje?</h1>
            </div>

            {{-- Card da Última Barbearia Visitada --}}
            <template x-if="lastShop">
                <a :href="lastShop.appUrl" class="app-tap block rounded-3xl border border-amber-500/30 bg-gradient-to-br from-slate-900 via-slate-900 to-amber-950/30 p-4 shadow-xl">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <template x-if="lastShop.logoUrl">
                                <img :src="lastShop.logoUrl" :alt="lastShop.name" class="h-12 w-12 rounded-2xl object-cover border border-slate-700 shrink-0" />
                            </template>
                            <template x-if="!lastShop.logoUrl">
                                <div class="h-12 w-12 rounded-2xl bg-amber-500/15 border border-amber-500/30 text-amber-400 flex items-center justify-center font-black text-lg shrink-0" x-text="lastShop.name.charAt(0).toUpperCase()"></div>
                            </template>
                            <div class="min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-400">Sua barbearia recente</span>
                                <h2 class="text-base font-black text-white truncate" x-text="lastShop.name"></h2>
                                <p class="text-xs text-slate-400 truncate" x-text="lastShop.city || 'Toque para agendar em segundos'"></p>
                            </div>
                        </div>
                        <span class="h-9 w-9 shrink-0 rounded-full bg-amber-500 text-slate-950 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </span>
                    </div>
                </a>
            </template>

            {{-- Grade de Ações Rápidas (2x2 estilo App Nativo) --}}
            <div class="grid grid-cols-2 gap-3">
                <button type="button" @click="tab = 'explore'" class="app-tap text-left rounded-3xl border border-slate-800 bg-slate-900/90 p-4 space-y-2.5">
                    <div class="h-10 w-10 rounded-2xl bg-amber-500/15 text-amber-400 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-black text-white">Buscar</p>
                        <p class="text-[11px] text-slate-400">Barbearias perto</p>
                    </div>
                </button>

                <button type="button" @click="tab = 'bookings'" class="app-tap text-left rounded-3xl border border-slate-800 bg-slate-900/90 p-4 space-y-2.5">
                    <div class="h-10 w-10 rounded-2xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center relative">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span x-show="savedBookings.length > 0" x-text="savedBookings.length" class="absolute -top-1 -right-1 h-5 min-w-5 px-1 rounded-full bg-emerald-500 text-slate-950 text-[10px] font-black flex items-center justify-center"></span>
                    </div>
                    <div>
                        <p class="text-sm font-black text-white">Horários</p>
                        <p class="text-[11px] text-slate-400">Meus cortes</p>
                    </div>
                </button>

                <button type="button" @click="tab = 'team'" class="app-tap text-left rounded-3xl border border-slate-800 bg-slate-900/90 p-4 space-y-2.5">
                    <div class="h-10 w-10 rounded-2xl bg-sky-500/15 text-sky-400 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-black text-white">Modo Equipe</p>
                        <p class="text-[11px] text-slate-400">Barbeiro e Dono</p>
                    </div>
                </button>

                <template x-if="demoShop">
                    <a :href="demoShop.appUrl" class="app-tap text-left rounded-3xl border border-slate-800 bg-slate-900/90 p-4 space-y-2.5 block">
                        <div class="h-10 w-10 rounded-2xl bg-violet-500/15 text-violet-400 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        </div>
                        <div>
                            <p class="text-sm font-black text-white">Testar Demo</p>
                            <p class="text-[11px] text-slate-400">Ver app ao vivo</p>
                        </div>
                    </a>
                </template>
                <template x-if="!demoShop">
                    <button type="button" @click="$dispatch('open-install-sheet')" class="app-tap text-left rounded-3xl border border-slate-800 bg-slate-900/90 p-4 space-y-2.5">
                        <div class="h-10 w-10 rounded-2xl bg-violet-500/15 text-violet-400 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <p class="text-sm font-black text-white">Instalar App</p>
                            <p class="text-[11px] text-slate-400">Android e iPhone</p>
                        </div>
                    </button>
                </template>
            </div>

            {{-- Lista de Barbearias Parceiras --}}
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-black text-white">Barbearias no AuroBarber</h2>
                    <button type="button" @click="tab = 'explore'" class="text-xs font-bold text-amber-400">Ver todas</button>
                </div>

                <template x-if="barbershops.length === 0">
                    <div class="rounded-3xl border border-slate-800 bg-slate-900/60 p-5 text-center space-y-2">
                        <p class="text-sm font-bold text-slate-200">Nenhuma barbearia pública listada ainda</p>
                        <p class="text-xs text-slate-400">Você pode testar o fluxo completo pela Barbearia Demo ou acessar o link direto da sua barbearia.</p>
                    </div>
                </template>

                <div class="space-y-2.5">
                    <template x-for="shop in barbershops.slice(0, 5)" :key="shop.id">
                        <a :href="shop.appUrl" class="app-tap flex items-center justify-between gap-3 rounded-3xl border border-slate-800/90 bg-slate-900/80 p-3.5">
                            <div class="flex items-center gap-3 min-w-0">
                                <template x-if="shop.logoUrl">
                                    <img :src="shop.logoUrl" :alt="shop.name" class="h-12 w-12 rounded-2xl object-cover border border-slate-800 shrink-0" />
                                </template>
                                <template x-if="!shop.logoUrl">
                                    <div class="h-12 w-12 rounded-2xl bg-slate-800 text-amber-400 flex items-center justify-center font-black text-lg shrink-0" x-text="shop.name.charAt(0).toUpperCase()"></div>
                                </template>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <p class="text-sm font-black text-white truncate" x-text="shop.name"></p>
                                    </div>
                                    <p class="text-xs text-slate-400 truncate" x-text="shop.city || shop.address || 'Agendamento online'"></p>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span
                                            class="inline-flex items-center gap-1 text-[10px] font-bold"
                                            :class="shop.isOpenNow ? 'text-emerald-400' : 'text-slate-500'"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full" :class="shop.isOpenNow ? 'bg-emerald-400' : 'bg-slate-600'"></span>
                                            <span x-text="shop.isOpenNow ? 'Aberto agora' : 'Fechado'"></span>
                                        </span>
                                        <template x-if="shop.ratingAvg">
                                            <span class="text-[10px] font-bold text-amber-400" x-text="'★ ' + shop.ratingAvg"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </template>
                </div>
            </div>

            {{-- Banner de Instalação para quem ainda está no navegador --}}
            <div x-show="!isStandalone" class="rounded-3xl border border-amber-500/25 bg-gradient-to-r from-amber-500/15 via-slate-900 to-slate-900 p-4 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-black text-white">Use em tela cheia no celular</p>
                    <p class="text-[11px] text-slate-300 mt-0.5">Instale grátis no Android ou iPhone sem precisar da loja.</p>
                </div>
                <button
                    type="button"
                    @click="$dispatch('open-install-sheet')"
                    class="app-tap shrink-0 rounded-2xl bg-amber-500 text-slate-950 font-black text-xs px-3.5 py-2.5"
                >
                    Instalar
                </button>
            </div>
        </section>

        {{-- ==================== ABA 2: BUSCAR ==================== --}}
        <section x-show="tab === 'explore'" x-cloak x-transition.opacity.duration.150ms class="space-y-4">
            <div class="relative">
                <svg class="w-4 h-4 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/></svg>
                <input
                    type="search"
                    x-model="search"
                    placeholder="Buscar por nome, bairro ou cidade..."
                    class="w-full rounded-2xl border border-slate-800 bg-slate-900 pl-11 pr-4 py-3 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none"
                />
            </div>

            {{-- Chips horizontais --}}
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
                <button
                    type="button"
                    @click="filterMode = 'all'; selectedCity = ''"
                    :class="filterMode === 'all' ? 'bg-amber-500 text-slate-950 font-black border-amber-500' : 'bg-slate-900 text-slate-300 border-slate-800 font-semibold'"
                    class="app-tap shrink-0 rounded-full border px-3.5 py-1.5 text-xs"
                >
                    Todas
                </button>
                <button
                    type="button"
                    @click="filterMode = 'open'"
                    :class="filterMode === 'open' ? 'bg-amber-500 text-slate-950 font-black border-amber-500' : 'bg-slate-900 text-slate-300 border-slate-800 font-semibold'"
                    class="app-tap shrink-0 rounded-full border px-3.5 py-1.5 text-xs"
                >
                    Abertas agora
                </button>
                <button
                    type="button"
                    @click="activateNearby()"
                    :class="filterMode === 'nearby' ? 'bg-amber-500 text-slate-950 font-black border-amber-500' : 'bg-slate-900 text-slate-300 border-slate-800 font-semibold'"
                    class="app-tap shrink-0 rounded-full border px-3.5 py-1.5 text-xs"
                >
                    <span x-text="locating ? 'Localizando...' : 'Perto de mim'"></span>
                </button>
                <template x-for="city in cities" :key="city">
                    <button
                        type="button"
                        @click="filterMode = 'city'; selectedCity = city"
                        :class="filterMode === 'city' && selectedCity === city ? 'bg-amber-500 text-slate-950 font-black border-amber-500' : 'bg-slate-900 text-slate-300 border-slate-800 font-semibold'"
                        class="app-tap shrink-0 rounded-full border px-3.5 py-1.5 text-xs"
                        x-text="city"
                    ></button>
                </template>
            </div>

            <p x-show="locationError" x-cloak class="text-xs text-amber-300" x-text="locationError"></p>

            <div class="space-y-2.5">
                <template x-for="shop in filteredShops()" :key="shop.id">
                    <a :href="shop.appUrl" class="app-tap flex items-center justify-between gap-3 rounded-3xl border border-slate-800 bg-slate-900/90 p-3.5">
                        <div class="flex items-center gap-3 min-w-0">
                            <template x-if="shop.logoUrl">
                                <img :src="shop.logoUrl" :alt="shop.name" class="h-12 w-12 rounded-2xl object-cover border border-slate-800 shrink-0" />
                            </template>
                            <template x-if="!shop.logoUrl">
                                <div class="h-12 w-12 rounded-2xl bg-slate-800 text-amber-400 flex items-center justify-center font-black text-lg shrink-0" x-text="shop.name.charAt(0).toUpperCase()"></div>
                            </template>
                            <div class="min-w-0">
                                <p class="text-sm font-black text-white truncate" x-text="shop.name"></p>
                                <p class="text-xs text-slate-400 truncate" x-text="shop.address || shop.city || 'Agendamento online'"></p>
                                <div class="flex items-center gap-2 mt-1 text-[10px] font-bold">
                                    <span :class="shop.isOpenNow ? 'text-emerald-400' : 'text-slate-500'" x-text="shop.isOpenNow ? '● Aberto' : '● Fechado'"></span>
                                    <template x-if="shop.ratingAvg">
                                        <span class="text-amber-400" x-text="'★ ' + shop.ratingAvg"></span>
                                    </template>
                                    <template x-if="shop._distanceKm !== undefined">
                                        <span class="text-sky-400" x-text="shop._distanceKm.toFixed(1) + ' km'"></span>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <span class="rounded-full bg-amber-500/15 text-amber-400 text-[11px] font-black px-3 py-1.5 shrink-0">Abrir</span>
                    </a>
                </template>

                <template x-if="filteredShops().length === 0">
                    <div class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6 text-center space-y-2">
                        <p class="text-sm font-bold text-slate-200">Nenhuma barbearia encontrada</p>
                        <p class="text-xs text-slate-400">Tente limpar o filtro ou buscar por outro nome.</p>
                    </div>
                </template>
            </div>
        </section>

        {{-- ==================== ABA 3: MEUS HORÁRIOS ==================== --}}
        <section x-show="tab === 'bookings'" x-cloak x-transition.opacity.duration.150ms class="space-y-4">
            <div>
                <h2 class="text-lg font-black text-white">Meus Horários</h2>
                <p class="text-xs text-slate-400">Agendamentos feitos neste aparelho ficam salvos aqui.</p>
            </div>

            <template x-if="savedBookings.length === 0">
                <div class="rounded-3xl border border-slate-800 bg-slate-900/70 p-6 text-center space-y-3">
                    <div class="mx-auto h-12 w-12 rounded-2xl bg-slate-800 text-amber-400 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-black text-white">Nenhum horário salvo ainda</p>
                        <p class="text-xs text-slate-400 mt-1">Escolha uma barbearia e agende em segundos — seu protocolo aparece automaticamente aqui.</p>
                    </div>
                    <button type="button" @click="tab = 'explore'" class="app-tap rounded-2xl bg-amber-500 text-slate-950 font-black text-xs px-5 py-3">
                        Encontrar Barbearia
                    </button>
                </div>
            </template>

            <div class="space-y-3">
                <template x-for="(item, idx) in savedBookings" :key="item.id + '-' + idx">
                    <div class="rounded-3xl border border-slate-800 bg-slate-900/90 p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-400" x-text="item.shopName"></span>
                                <h3 class="text-sm font-black text-white mt-0.5" x-text="item.services_summary"></h3>
                                <p class="text-xs text-slate-400 mt-0.5" x-text="item.date + ' às ' + item.time + ' • ' + item.professional_name"></p>
                            </div>
                            <span class="rounded-full bg-emerald-500/15 border border-emerald-500/30 px-2.5 py-0.5 text-[10px] font-black text-emerald-300" x-text="'#' + item.id"></span>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <template x-if="item.manage_url">
                                <a :href="item.manage_url" class="app-tap flex-1 text-center rounded-2xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs py-2.5">
                                    Gerenciar / Reagendar
                                </a>
                            </template>
                            <template x-if="item.shopAppUrl">
                                <a :href="item.shopAppUrl" class="app-tap flex-1 text-center rounded-2xl bg-amber-500/15 border border-amber-500/30 text-amber-300 font-bold text-xs py-2.5">
                                    Abrir Barbearia
                                </a>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- ==================== ABA 4: MODO EQUIPE (BARBEIRO / DONO) ==================== --}}
        <section x-show="tab === 'team'" x-cloak x-transition.opacity.duration.150ms class="space-y-4">
            <div>
                <span class="inline-flex items-center gap-1 rounded-full bg-sky-500/15 border border-sky-500/30 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider text-sky-300">Modo Equipe</span>
                <h2 class="text-lg font-black text-white mt-1.5">Área do Barbeiro & Dono</h2>
                <p class="text-xs text-slate-400">Acesse sua agenda do dia, checkout rápido, comissões e caixa direto pelo app.</p>
            </div>

            <template x-if="authUser && staffShops.length > 0">
                <div class="space-y-3">
                    <div class="rounded-3xl border border-emerald-500/25 bg-emerald-500/10 p-4">
                        <p class="text-xs text-emerald-300 font-bold">Conectado como</p>
                        <p class="text-base font-black text-white" x-text="authUser.name"></p>
                    </div>

                    <template x-for="shop in staffShops" :key="shop.id">
                        <div class="rounded-3xl border border-slate-800 bg-slate-900/90 p-4 space-y-3">
                            <div class="flex items-center gap-3">
                                <template x-if="shop.logoUrl">
                                    <img :src="shop.logoUrl" :alt="shop.name" class="h-11 w-11 rounded-2xl object-cover border border-slate-800" />
                                </template>
                                <template x-if="!shop.logoUrl">
                                    <div class="h-11 w-11 rounded-2xl bg-amber-500/15 text-amber-400 flex items-center justify-center font-black" x-text="shop.name.charAt(0).toUpperCase()"></div>
                                </template>
                                <div class="min-w-0">
                                    <p class="text-sm font-black text-white truncate" x-text="shop.name"></p>
                                    <p class="text-[11px] text-slate-400">Toque para abrir sua agenda de hoje</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <a :href="shop.appTeamUrl" class="app-tap text-center rounded-2xl bg-amber-500 text-slate-950 font-black text-xs py-3">
                                    Agenda no App
                                </a>
                                <a :href="shop.adminUrl" class="app-tap text-center rounded-2xl bg-slate-800 text-white font-bold text-xs py-3">
                                    Painel Completo
                                </a>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <template x-if="!authUser || staffShops.length === 0">
                <div class="space-y-3">
                    <div class="rounded-3xl border border-slate-800 bg-slate-900/90 p-5 space-y-4">
                        <div class="space-y-1">
                            <h3 class="text-sm font-black text-white">Já tem conta no AuroBarber?</h3>
                            <p class="text-xs text-slate-400">Entre com seu e-mail e senha para ver sua agenda diária, confirmar atendimentos e acompanhar comissões.</p>
                        </div>
                        <a href="{{ url('/admin/login') }}" class="app-tap block w-full text-center rounded-2xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-sm py-3.5 shadow-lg shadow-amber-500/20">
                            Entrar como Barbeiro / Dono
                        </a>
                        <div class="grid grid-cols-2 gap-2">
                            <a href="{{ route('demo.enter') }}" class="app-tap text-center rounded-2xl border border-slate-700 bg-slate-800/80 text-white font-bold text-xs py-2.5">
                                Testar Demo
                            </a>
                            <a href="{{ route('trial.signup.show') }}" class="app-tap text-center rounded-2xl border border-amber-500/30 bg-amber-500/10 text-amber-300 font-bold text-xs py-2.5">
                                Criar Barbearia
                            </a>
                        </div>
                    </div>
                </div>
            </template>
        </section>
    </main>

    {{-- BOTTOM NAVIGATION BAR FIXA (ESTILO NATIVO iOS/ANDROID) --}}
    <nav class="fixed bottom-0 left-1/2 -translate-x-1/2 w-full sm:max-w-[460px] z-40 bg-slate-950/90 backdrop-blur-xl border-t border-slate-800/80 pb-safe pt-2 px-2">
        <div class="grid grid-cols-4 gap-1">
            <button type="button" @click="tab = 'home'" class="app-tap flex flex-col items-center justify-center gap-1 py-1.5 rounded-2xl" :class="tab === 'home' ? 'text-amber-400' : 'text-slate-500'">
                <svg class="w-5 h-5" :fill="tab === 'home' ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span class="text-[10px] font-bold">Início</span>
            </button>

            <button type="button" @click="tab = 'explore'" class="app-tap flex flex-col items-center justify-center gap-1 py-1.5 rounded-2xl" :class="tab === 'explore' ? 'text-amber-400' : 'text-slate-500'">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/></svg>
                <span class="text-[10px] font-bold">Buscar</span>
            </button>

            <button type="button" @click="tab = 'bookings'" class="app-tap relative flex flex-col items-center justify-center gap-1 py-1.5 rounded-2xl" :class="tab === 'bookings' ? 'text-amber-400' : 'text-slate-500'">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span class="text-[10px] font-bold">Horários</span>
                <span x-show="savedBookings.length > 0" class="absolute top-1 right-5 h-2 w-2 rounded-full bg-emerald-400"></span>
            </button>

            <button type="button" @click="tab = 'team'" class="app-tap flex flex-col items-center justify-center gap-1 py-1.5 rounded-2xl" :class="tab === 'team' ? 'text-amber-400' : 'text-slate-500'">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span class="text-[10px] font-bold">Equipe</span>
            </button>
        </div>
    </nav>
</div>
@endsection

@push('scripts')
<script>
    function auroHubApp(config) {
        return {
            tab: config.initialTab || 'home',
            barbershops: config.barbershops || [],
            cities: config.cities || [],
            demoShop: config.demoShop || null,
            staffShops: config.staffShops || [],
            authUser: config.authUser || null,
            isStandalone: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
            search: '',
            filterMode: 'all',
            selectedCity: '',
            locating: false,
            locationError: '',
            userCoords: null,
            lastShop: null,
            savedBookings: [],

            init() {
                try {
                    const rawLast = localStorage.getItem('aurobarber_app_last_shop');
                    if (rawLast) {
                        this.lastShop = JSON.parse(rawLast);
                    }
                } catch (e) {}

                try {
                    const rawBookings = localStorage.getItem('aurobarber_app_bookings');
                    if (rawBookings) {
                        const parsed = JSON.parse(rawBookings);
                        if (Array.isArray(parsed)) {
                            this.savedBookings = parsed;
                        }
                    }
                } catch (e) {}
            },

            greeting() {
                const hour = new Date().getHours();
                if (hour < 12) return 'Bom dia';
                if (hour < 18) return 'Boa tarde';
                return 'Boa noite';
            },

            headerSubtitle() {
                const map = {
                    home: 'Agendamento e gestão na palma da mão',
                    explore: 'Encontre barbearias parceiras',
                    bookings: 'Seus próximos agendamentos',
                    team: 'Painel rápido do barbeiro e dono',
                };
                return map[this.tab] || 'AuroBarber App';
            },

            activateNearby() {
                this.filterMode = 'nearby';
                this.locationError = '';
                if (!navigator.geolocation) {
                    this.locationError = 'Geolocalização não disponível neste aparelho.';
                    return;
                }
                this.locating = true;
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.userCoords = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                        this.locating = false;
                    },
                    () => {
                        this.locationError = 'Permita a localização para ordenar por proximidade.';
                        this.locating = false;
                    },
                    { enableHighAccuracy: false, timeout: 8000 }
                );
            },

            haversineKm(lat1, lon1, lat2, lon2) {
                const toRad = (v) => (v * Math.PI) / 180;
                const R = 6371;
                const dLat = toRad(lat2 - lat1);
                const dLon = toRad(lon2 - lon1);
                const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
                return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            },

            filteredShops() {
                const q = this.search.trim().toLowerCase();
                let list = this.barbershops.map((s) => ({ ...s }));

                if (q !== '') {
                    list = list.filter((s) =>
                        (s.name || '').toLowerCase().includes(q)
                        || (s.city || '').toLowerCase().includes(q)
                        || (s.address || '').toLowerCase().includes(q)
                    );
                }

                if (this.filterMode === 'open') {
                    list = list.filter((s) => s.isOpenNow);
                }

                if (this.filterMode === 'city' && this.selectedCity) {
                    list = list.filter((s) => s.city === this.selectedCity);
                }

                if (this.filterMode === 'nearby' && this.userCoords) {
                    list = list
                        .map((s) => {
                            if (s.latitude !== null && s.longitude !== null) {
                                s._distanceKm = this.haversineKm(this.userCoords.lat, this.userCoords.lng, s.latitude, s.longitude);
                            }
                            return s;
                        })
                        .sort((a, b) => (a._distanceKm ?? 99999) - (b._distanceKm ?? 99999));
                }

                return list;
            },
        };
    }
</script>
@endpush
