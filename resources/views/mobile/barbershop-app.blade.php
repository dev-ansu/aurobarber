@extends('layouts.mobile-app', [
    'manifestUrl' => $manifestUrl,
    'themeColor' => $shopMeta['brandColor'],
    'brandColor' => $shopMeta['brandColor'],
    'appIconUrl' => $shopMeta['logoUrl'] ?? null,
])

@section('title', $shopMeta['name'].' • App')
@section('app_title', $shopMeta['name'])
@section('description', $shopMeta['headline'])

@if (! empty($shopMeta['turnstileSiteKey']))
    @push('head')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpush
@endif

@section('content')
<div
    x-data="auroBarbershopApp({
        shop: {{ Js::from($shopMeta) }},
        services: {{ Js::from($services) }},
        professionals: {{ Js::from($professionals) }},
        products: {{ Js::from($products) }},
        clubPlans: {{ Js::from($clubPlans) }},
        availableDates: {{ Js::from($availableDates) }},
        teamData: {{ Js::from($teamData) }},
        initialTab: {{ Js::from($initialTab) }}
    })"
    class="flex flex-col min-h-[100dvh]"
>
    {{-- TOP APP BAR WHITE-LABEL --}}
    <header class="sticky top-0 z-30 pt-safe pb-3 px-4 bg-slate-950/85 backdrop-blur-xl border-b border-slate-800/70">
        <div class="flex items-center justify-between gap-2.5">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ route('app.index') }}" class="app-tap h-9 w-9 shrink-0 rounded-2xl bg-slate-900 border border-slate-800 text-slate-300 flex items-center justify-center" title="Voltar para barbearias">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                </a>

                @if ($shopMeta['logoUrl'])
                    <img src="{{ $shopMeta['logoUrl'] }}" alt="{{ $shopMeta['name'] }}" class="h-9 w-9 shrink-0 rounded-2xl object-cover border border-slate-700" />
                @else
                    <div class="h-9 w-9 shrink-0 rounded-2xl flex items-center justify-center font-black text-slate-950 text-sm" style="background-color: var(--app-brand)">
                        {{ mb_strtoupper(mb_substr($shopMeta['name'], 0, 1)) }}
                    </div>
                @endif

                <div class="min-w-0">
                    <h1 class="text-sm font-black text-white truncate leading-tight">{{ $shopMeta['name'] }}</h1>
                    <div class="flex items-center gap-1.5 text-[11px]">
                        <span class="h-1.5 w-1.5 rounded-full {{ $shopMeta['isOpenNow'] ? 'bg-emerald-400' : 'bg-slate-500' }}"></span>
                        <span class="{{ $shopMeta['isOpenNow'] ? 'text-emerald-400 font-semibold' : 'text-slate-400' }}">
                            {{ $shopMeta['isOpenNow'] ? 'Aberto agora' : 'Fechado' }}
                        </span>
                        @if ($shopMeta['ratingAvg'])
                            <span class="text-slate-600">•</span>
                            <span class="text-amber-400 font-bold">★ {{ number_format($shopMeta['ratingAvg'], 1, ',', '.') }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <button
                type="button"
                x-show="!isStandalone"
                @click="$dispatch('open-install-sheet')"
                class="app-tap shrink-0 h-9 px-3 rounded-2xl text-slate-950 font-black text-xs inline-flex items-center gap-1 shadow-md"
                style="background-color: var(--app-brand)"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3"/></svg>
                <span>App</span>
            </button>
        </div>
    </header>

    {{-- CONTEÚDO PRINCIPAL --}}
    <main class="flex-1 px-4 pt-4 pb-nav-safe space-y-5">

        {{-- ==================== ABA 1: INÍCIO ==================== --}}
        <section x-show="tab === 'home'" x-transition.opacity.duration.150ms class="space-y-5">
            {{-- Card Hero da Barbearia --}}
            <div class="rounded-3xl border border-slate-800 bg-gradient-to-br from-slate-900 via-slate-900 to-slate-950 p-4 space-y-4 shadow-xl">
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-slate-400">{{ $shopMeta['headline'] }}</p>
                    @if ($shopMeta['address'] || $shopMeta['city'])
                        <p class="text-[11px] text-slate-500 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span class="truncate">{{ trim($shopMeta['address'].' '.$shopMeta['city']) }}</span>
                        </p>
                    @endif
                    <p class="text-[11px] text-slate-500">Horário: {{ $shopMeta['hoursLabel'] }}</p>
                </div>

                {{-- Botão CTA Principal + Ações Rápidas --}}
                <button
                    type="button"
                    @click="tab = 'book'"
                    class="app-tap w-full rounded-2xl py-3.5 text-sm font-black text-slate-950 shadow-lg flex items-center justify-center gap-2"
                    style="background-color: var(--app-brand)"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Agendar Horário Agora</span>
                </button>

                <div class="grid grid-cols-3 gap-2">
                    @if ($shopMeta['whatsappUrl'])
                        <a href="{{ $shopMeta['whatsappUrl'] }}" target="_blank" rel="noopener noreferrer" class="app-tap rounded-2xl bg-slate-800/80 border border-slate-700/70 py-2.5 text-center text-[11px] font-bold text-emerald-400">
                            WhatsApp
                        </a>
                    @endif
                    @if ($shopMeta['mapsUrl'])
                        <a href="{{ $shopMeta['mapsUrl'] }}" target="_blank" rel="noopener noreferrer" class="app-tap rounded-2xl bg-slate-800/80 border border-slate-700/70 py-2.5 text-center text-[11px] font-bold text-sky-400">
                            Como Chegar
                        </a>
                    @endif
                    <a href="{{ $shopMeta['portalUrl'] }}" class="app-tap rounded-2xl bg-slate-800/80 border border-slate-700/70 py-2.5 text-center text-[11px] font-bold text-amber-400">
                        Fidelidade
                    </a>
                </div>
            </div>

            {{-- Serviços Populares (toque seleciona e abre a aba Agendar) --}}
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-black text-white">Serviços</h2>
                    <button type="button" @click="tab = 'book'" class="text-xs font-bold" style="color: var(--app-brand)">Ver todos</button>
                </div>

                <div class="space-y-2.5">
                    <template x-for="service in services.slice(0, 5)" :key="service.id">
                        <button
                            type="button"
                            @click="quickBookService(service.id)"
                            class="app-tap w-full text-left flex items-center justify-between gap-3 rounded-3xl border border-slate-800 bg-slate-900/90 p-3.5"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <template x-if="service.imageUrl">
                                    <img :src="service.imageUrl" :alt="service.name" class="h-12 w-12 rounded-2xl object-cover border border-slate-800 shrink-0" />
                                </template>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-white truncate" x-text="service.name"></p>
                                    <p class="text-[11px] text-slate-400 mt-0.5" x-text="service.duration + ' min'"></p>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-sm font-black" style="color: var(--app-brand)" x-text="service.priceFormatted"></p>
                                <span class="text-[10px] font-semibold text-slate-400">Agendar →</span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Vitrine de Produtos (Carrossel Horizontal Nativo) --}}
            <template x-if="products.length > 0">
                <div class="space-y-3">
                    <h2 class="text-sm font-black text-white">Produtos da Barbearia</h2>
                    <div class="flex gap-3 overflow-x-auto no-scrollbar pb-1">
                        <template x-for="product in products" :key="product.id">
                            <button
                                type="button"
                                @click="selectedProduct = product"
                                class="app-tap shrink-0 w-36 text-left rounded-3xl border border-slate-800 bg-slate-900/90 overflow-hidden"
                            >
                                <template x-if="product.imageUrl">
                                    <img :src="product.imageUrl" :alt="product.name" class="h-24 w-full object-cover" />
                                </template>
                                <template x-if="!product.imageUrl">
                                    <div class="h-24 w-full bg-slate-800/70 flex items-center justify-center text-slate-500 text-xs font-bold">Produto</div>
                                </template>
                                <div class="p-2.5">
                                    <p class="text-xs font-bold text-white line-clamp-1" x-text="product.name"></p>
                                    <p class="text-xs font-black mt-1" style="color: var(--app-brand)" x-text="product.priceFormatted"></p>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            {{-- Clube de Assinatura --}}
            <template x-if="clubPlans.length > 0">
                <div class="space-y-3">
                    <h2 class="text-sm font-black text-white">Clube de Assinatura</h2>
                    <div class="flex gap-3 overflow-x-auto no-scrollbar pb-1">
                        <template x-for="plan in clubPlans" :key="plan.id">
                            <div class="shrink-0 w-64 rounded-3xl border border-amber-500/30 bg-gradient-to-br from-amber-500/10 to-slate-900 p-4 space-y-2">
                                <span class="text-[10px] font-black uppercase tracking-wider text-amber-400">Plano Mensal</span>
                                <h3 class="text-sm font-black text-white" x-text="plan.name"></h3>
                                <p class="text-lg font-black text-amber-400" x-text="plan.priceFormatted + '/mês'"></p>
                                <p class="text-[11px] text-slate-300 line-clamp-2" x-text="plan.description || (plan.monthlyLimit ? 'Até ' + plan.monthlyLimit + ' usos/mês' : 'Cortes recorrentes com vantagem')"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </section>

        {{-- ==================== ABA 2: AGENDAR (FLUXO REAL) ==================== --}}
        <section x-show="tab === 'book'" x-cloak x-transition.opacity.duration.150ms class="space-y-5">
            {{-- Passo 1: Serviços --}}
            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-black text-white">1. Escolha o(s) serviço(s)</h2>
                    <span class="text-[11px] font-bold text-slate-400" x-show="selectedServiceIds.length > 0" x-text="selectedServiceIds.length + ' selecionado(s)'"></span>
                </div>

                <div class="space-y-2">
                    <template x-for="service in services" :key="service.id">
                        <button
                            type="button"
                            @click="toggleService(service.id)"
                            :class="isServiceSelected(service.id) ? 'border-amber-500 bg-amber-500/10' : 'border-slate-800 bg-slate-900/80'"
                            class="app-tap w-full text-left flex items-center justify-between gap-3 rounded-2xl border p-3.5"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span
                                    class="h-5 w-5 shrink-0 rounded-full border flex items-center justify-center"
                                    :class="isServiceSelected(service.id) ? 'border-amber-500 bg-amber-500 text-slate-950' : 'border-slate-600'"
                                >
                                    <svg x-show="isServiceSelected(service.id)" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-white truncate" x-text="service.name"></p>
                                    <p class="text-[11px] text-slate-400" x-text="service.duration + ' min'"></p>
                                </div>
                            </div>
                            <span class="text-sm font-black text-amber-400 shrink-0" x-text="service.priceFormatted"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Passo 2: Profissional --}}
            <div class="space-y-2.5">
                <h2 class="text-sm font-black text-white">2. Profissional</h2>
                <div class="flex gap-2.5 overflow-x-auto no-scrollbar pb-1">
                    <button
                        type="button"
                        @click="selectProfessional('any')"
                        :class="selectedProfessionalId === 'any' ? 'border-amber-500 bg-amber-500/15 text-white' : 'border-slate-800 bg-slate-900 text-slate-400'"
                        class="app-tap shrink-0 w-24 rounded-2xl border p-3 flex flex-col items-center gap-2 text-center"
                    >
                        <div class="h-11 w-11 rounded-full bg-slate-800 flex items-center justify-center text-amber-400 font-black text-sm">★</div>
                        <span class="text-[11px] font-bold leading-tight">Qualquer livre</span>
                    </button>

                    <template x-for="prof in professionals" :key="prof.id">
                        <button
                            type="button"
                            @click="selectProfessional(String(prof.id))"
                            :class="selectedProfessionalId === String(prof.id) ? 'border-amber-500 bg-amber-500/15 text-white' : 'border-slate-800 bg-slate-900 text-slate-400'"
                            class="app-tap shrink-0 w-24 rounded-2xl border p-3 flex flex-col items-center gap-2 text-center"
                        >
                            <template x-if="prof.photoUrl">
                                <img :src="prof.photoUrl" :alt="prof.name" class="h-11 w-11 rounded-full object-cover border border-slate-700" />
                            </template>
                            <template x-if="!prof.photoUrl">
                                <div class="h-11 w-11 rounded-full bg-slate-800 text-amber-400 flex items-center justify-center font-black text-xs" x-text="prof.initials"></div>
                            </template>
                            <span class="text-[11px] font-bold leading-tight line-clamp-1" x-text="prof.name"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Passo 3: Data (Carrossel Horizontal) --}}
            <div class="space-y-2.5">
                <h2 class="text-sm font-black text-white">3. Dia e Horário</h2>
                <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
                    <template x-for="day in availableDates" :key="day.iso">
                        <button
                            type="button"
                            @click="selectDate(day.iso)"
                            :class="selectedDate === day.iso ? 'border-amber-500 bg-amber-500 text-slate-950' : 'border-slate-800 bg-slate-900 text-slate-300'"
                            class="app-tap shrink-0 w-16 rounded-2xl border py-2.5 flex flex-col items-center justify-center"
                        >
                            <span class="text-[10px] font-bold uppercase" x-text="day.weekday"></span>
                            <span class="text-base font-black leading-tight mt-0.5" x-text="day.dayNumber"></span>
                            <span class="text-[10px] opacity-80" x-text="day.month"></span>
                        </button>
                    </template>
                </div>

                {{-- Grade de Horários Reais --}}
                <div class="pt-1">
                    <template x-if="selectedServiceIds.length === 0">
                        <div class="rounded-2xl border border-dashed border-slate-800 p-4 text-center text-xs text-slate-400">
                            Selecione pelo menos 1 serviço acima para ver os horários disponíveis.
                        </div>
                    </template>

                    <template x-if="selectedServiceIds.length > 0 && loadingSlots">
                        <div class="grid grid-cols-4 gap-2">
                            <template x-for="n in 8" :key="n">
                                <div class="h-10 rounded-xl bg-slate-900 animate-pulse border border-slate-800"></div>
                            </template>
                        </div>
                    </template>

                    <template x-if="selectedServiceIds.length > 0 && !loadingSlots && slots.length === 0">
                        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4 text-center text-xs text-slate-400">
                            Sem horários livres nesta data. Toque em outro dia acima.
                        </div>
                    </template>

                    <template x-if="selectedServiceIds.length > 0 && !loadingSlots && slots.length > 0">
                        <div class="grid grid-cols-4 gap-2">
                            <template x-for="slot in slots" :key="slot.time">
                                <button
                                    type="button"
                                    @click="openBookingSheet(slot)"
                                    class="app-tap rounded-xl border border-slate-800 bg-slate-900 hover:border-amber-500 py-2.5 text-xs font-black text-white"
                                    x-text="slot.time"
                                ></button>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        {{-- ==================== ABA 3: MEUS HORÁRIOS ==================== --}}
        <section x-show="tab === 'bookings'" x-cloak x-transition.opacity.duration.150ms class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-black text-white">Meus Horários</h2>
                    <p class="text-xs text-slate-400">Seus agendamentos na {{ $shopMeta['name'] }}</p>
                </div>
            </div>

            <template x-if="shopBookings().length > 0">
                <div class="space-y-3">
                    <template x-for="(item, idx) in shopBookings()" :key="item.id + '-' + idx">
                        <div class="rounded-3xl border border-slate-800 bg-slate-900/90 p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-[10px] font-black uppercase text-emerald-400">Confirmado</span>
                                    <h3 class="text-sm font-black text-white mt-0.5" x-text="item.services_summary"></h3>
                                    <p class="text-xs text-slate-400 mt-0.5" x-text="item.date + ' às ' + item.time + ' • ' + item.professional_name"></p>
                                </div>
                                <span class="rounded-full bg-slate-800 px-2.5 py-1 text-[10px] font-black text-amber-400" x-text="'#' + item.id"></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <template x-if="item.manage_url">
                                    <a :href="item.manage_url" class="app-tap flex-1 text-center rounded-2xl bg-slate-800 text-white font-bold text-xs py-2.5">
                                        Reagendar / Cancelar
                                    </a>
                                </template>
                                <template x-if="item.whatsapp_url">
                                    <a :href="item.whatsapp_url" target="_blank" rel="noopener noreferrer" class="app-tap flex-1 text-center rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 font-bold text-xs py-2.5">
                                        WhatsApp
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <div class="rounded-3xl border border-amber-500/25 bg-slate-900/90 p-4 space-y-3">
                <div class="space-y-1">
                    <h3 class="text-sm font-black text-white">Portal Completo do Cliente</h3>
                    <p class="text-xs text-slate-400">Consulte histórico completo via WhatsApp, Cartão Fidelidade e assinatura do Clube.</p>
                </div>
                <a href="{{ $shopMeta['portalUrl'] }}" class="app-tap block w-full text-center rounded-2xl bg-amber-500 text-slate-950 font-black text-xs py-3">
                    Abrir Meus Agendamentos & Fidelidade
                </a>
            </div>
        </section>

        {{-- ==================== ABA 4: MODO EQUIPE (BARBEIRO / DONO) ==================== --}}
        <section x-show="tab === 'team'" x-cloak x-transition.opacity.duration.150ms class="space-y-4">
            @if ($teamData !== null)
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <span class="inline-flex rounded-full bg-sky-500/15 border border-sky-500/30 px-2.5 py-0.5 text-[10px] font-black uppercase text-sky-300">
                            {{ $teamData['isRestrictedBarber'] ? 'Visão do Barbeiro' : 'Gestão da Barbearia' }}
                        </span>
                        <h2 class="text-lg font-black text-white mt-1">Olá, {{ $teamData['userName'] }}</h2>
                    </div>
                    <a href="{{ $teamData['links']['dashboard'] }}" class="app-tap rounded-2xl bg-slate-800 px-3 py-2 text-xs font-bold text-amber-400">
                        Painel
                    </a>
                </div>

                {{-- KPIs de Hoje --}}
                <div class="grid grid-cols-3 gap-2">
                    <div class="rounded-2xl border border-slate-800 bg-slate-900 p-3 text-center">
                        <p class="text-lg font-black text-white">{{ $teamData['stats']['totalToday'] }}</p>
                        <p class="text-[10px] font-semibold text-slate-400">Hoje</p>
                    </div>
                    <div class="rounded-2xl border border-slate-800 bg-slate-900 p-3 text-center">
                        <p class="text-lg font-black text-emerald-400">{{ $teamData['stats']['completedToday'] }}</p>
                        <p class="text-[10px] font-semibold text-slate-400">Concluídos</p>
                    </div>
                    <div class="rounded-2xl border border-slate-800 bg-slate-900 p-3 text-center">
                        <p class="text-sm font-black text-amber-400 leading-7">{{ $teamData['stats']['revenueFormatted'] }}</p>
                        <p class="text-[10px] font-semibold text-slate-400">Realizado</p>
                    </div>
                </div>

                {{-- Atalhos Rápidos da Equipe --}}
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ $teamData['links']['dailySchedule'] }}" class="app-tap rounded-2xl bg-amber-500 text-slate-950 font-black text-xs py-3 text-center">
                        Agenda Diária / Checkout
                    </a>
                    <a href="{{ $teamData['links']['commissions'] }}" class="app-tap rounded-2xl bg-slate-900 border border-slate-800 text-white font-bold text-xs py-3 text-center">
                        Comissões
                    </a>
                </div>

                {{-- Agenda de Hoje ao Vivo --}}
                <div class="space-y-2.5">
                    <h3 class="text-sm font-black text-white">Agenda de Hoje</h3>

                    @if (empty($teamData['appointments']))
                        <div class="rounded-3xl border border-slate-800 bg-slate-900/70 p-5 text-center text-xs text-slate-400">
                            Nenhum agendamento registrado para hoje até o momento.
                        </div>
                    @else
                        <div class="space-y-2">
                            @foreach ($teamData['appointments'] as $apt)
                                <a href="{{ $teamData['links']['dailySchedule'] }}" class="app-tap flex items-center justify-between gap-3 rounded-2xl border border-slate-800 bg-slate-900/90 p-3.5">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="rounded-xl bg-slate-800 px-2.5 py-2 text-xs font-black text-amber-400 shrink-0">{{ $apt['time'] }}</span>
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-white truncate">{{ $apt['clientName'] }}</p>
                                            <p class="text-[11px] text-slate-400 truncate">{{ $apt['serviceName'] }} • {{ $apt['professionalName'] }}</p>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-bold {{ $apt['status'] === 'completed' ? 'bg-emerald-500/15 text-emerald-300' : ($apt['status'] === 'cancelled' ? 'bg-rose-500/15 text-rose-300' : 'bg-amber-500/15 text-amber-300') }}">
                                            {{ $apt['statusLabel'] }}
                                        </span>
                                        <p class="text-[11px] font-bold text-slate-300 mt-1">{{ $apt['priceFormatted'] }}</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="rounded-3xl border border-slate-800 bg-slate-900/90 p-5 space-y-4">
                    <div class="space-y-1">
                        <span class="inline-flex rounded-full bg-sky-500/15 border border-sky-500/30 px-2.5 py-0.5 text-[10px] font-black uppercase text-sky-300">Modo Equipe</span>
                        <h2 class="text-base font-black text-white mt-1">Acesso para Barbeiros e Dono</h2>
                        <p class="text-xs text-slate-400">Faça login para acompanhar sua agenda de hoje, fazer checkout e consultar suas comissões direto pelo app.</p>
                    </div>
                    <a href="{{ $barbershop->loginUrl() }}" class="app-tap block w-full text-center rounded-2xl bg-amber-500 text-slate-950 font-black text-sm py-3.5">
                        Entrar na Conta da Equipe
                    </a>
                </div>
            @endif
        </section>
    </main>

    {{-- BOTTOM SHEET DE CONFIRMAÇÃO DE AGENDAMENTO --}}
    <div
        x-show="bookingSheetOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 backdrop-blur-sm"
        @click.self="closeBookingSheet()"
    >
        <div
            x-show="bookingSheetOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-full opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            class="w-full sm:max-w-[440px] max-h-[90dvh] overflow-y-auto rounded-t-3xl sm:rounded-3xl bg-slate-900 border-t sm:border border-slate-800 p-5 pb-safe shadow-2xl space-y-4"
        >
            <div class="mx-auto h-1.5 w-12 rounded-full bg-slate-700 sm:hidden"></div>

            {{-- Formulário --}}
            <template x-if="!bookingResult">
                <form @submit.prevent="submitBooking()" class="space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-400">Confirmar Horário</p>
                            <h3 class="text-base font-black text-white" x-text="selectedDateLabel() + ' às ' + (selectedSlot?.time || '')"></h3>
                        </div>
                        <button type="button" @click="closeBookingSheet()" class="h-8 w-8 rounded-full bg-slate-800 text-slate-400 flex items-center justify-center">✕</button>
                    </div>

                    <div class="rounded-2xl border border-slate-800 bg-slate-950/70 p-3.5 text-xs space-y-1">
                        <p class="font-bold text-white" x-text="selectedServicesSummary()"></p>
                        <p class="text-slate-400" x-text="'Barbeiro: ' + (selectedSlot?.professional_name || 'Disponível')"></p>
                        <p class="font-black text-amber-400 pt-1" x-text="'Total: ' + totalPriceFormatted() + ' • ' + totalDuration() + ' min'"></p>
                    </div>

                    {{-- Honeypot invisível --}}
                    <input type="text" x-model="form.website_url" class="hidden" tabindex="-1" autocomplete="off" />

                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">Seu nome</label>
                            <input type="text" x-model="form.client_name" required minlength="2" placeholder="Como podemos te chamar?" class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-3.5 py-3 text-sm text-white focus:border-amber-500 focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">WhatsApp com DDD</label>
                            <input type="tel" x-model="form.client_phone" required minlength="8" placeholder="(11) 99999-9999" class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-3.5 py-3 text-sm text-white focus:border-amber-500 focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-300 mb-1">Observação (opcional)</label>
                            <input type="text" x-model="form.notes" placeholder="Ex.: degradê navalhado" class="w-full rounded-2xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none" />
                        </div>
                    </div>

                    @if (! empty($shopMeta['turnstileSiteKey']))
                        <div class="cf-turnstile" data-sitekey="{{ $shopMeta['turnstileSiteKey'] }}" data-theme="dark"></div>
                    @endif

                    <p x-show="bookingError" x-cloak class="rounded-2xl border border-rose-500/30 bg-rose-500/10 p-3 text-xs font-semibold text-rose-300" x-text="bookingError"></p>

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="app-tap w-full rounded-2xl py-3.5 text-sm font-black text-slate-950 disabled:opacity-60"
                        style="background-color: var(--app-brand)"
                    >
                        <span x-text="submitting ? 'Confirmando...' : 'Confirmar Agendamento'"></span>
                    </button>
                </form>
            </template>

            {{-- Sucesso do Agendamento --}}
            <template x-if="bookingResult">
                <div class="space-y-4 text-center py-2">
                    <div class="mx-auto h-14 w-14 rounded-full bg-emerald-500/15 border border-emerald-500/40 text-emerald-400 flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-black text-white">Agendamento Confirmado!</h3>
                        <p class="text-xs text-slate-400 mt-1" x-text="'Protocolo #' + bookingResult.appointment.id + ' • ' + bookingResult.appointment.date + ' às ' + bookingResult.appointment.time"></p>
                    </div>
                    <div class="rounded-2xl border border-slate-800 bg-slate-950/70 p-3.5 text-xs text-left space-y-1">
                        <p class="font-bold text-white" x-text="bookingResult.appointment.services_summary"></p>
                        <p class="text-slate-400" x-text="'Barbeiro: ' + bookingResult.appointment.professional_name"></p>
                        <p class="font-black text-amber-400" x-text="bookingResult.appointment.price"></p>
                    </div>
                    <div class="space-y-2">
                        <template x-if="bookingResult.whatsapp_url">
                            <a :href="bookingResult.whatsapp_url" target="_blank" rel="noopener noreferrer" class="app-tap block w-full rounded-2xl bg-emerald-500 text-slate-950 font-black text-sm py-3.5">
                                Enviar Comprovante no WhatsApp
                            </a>
                        </template>
                        <button type="button" @click="closeBookingSheet(); tab = 'bookings'" class="app-tap block w-full rounded-2xl bg-slate-800 text-white font-bold text-xs py-3">
                            Ver em Meus Horários
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- BOTTOM SHEET DE DETALHES DO PRODUTO --}}
    <div
        x-show="selectedProduct !== null"
        x-cloak
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 backdrop-blur-sm"
        @click.self="selectedProduct = null"
    >
        <div x-show="selectedProduct !== null" class="w-full sm:max-w-[440px] rounded-t-3xl sm:rounded-3xl bg-slate-900 border-t sm:border border-slate-800 p-5 pb-safe space-y-4">
            <div class="mx-auto h-1.5 w-12 rounded-full bg-slate-700 sm:hidden"></div>
            <template x-if="selectedProduct">
                <div class="space-y-3">
                    <template x-if="selectedProduct.imageUrl">
                        <img :src="selectedProduct.imageUrl" :alt="selectedProduct.name" class="h-44 w-full rounded-2xl object-cover" />
                    </template>
                    <div>
                        <h3 class="text-base font-black text-white" x-text="selectedProduct.name"></h3>
                        <p class="text-lg font-black text-amber-400 mt-0.5" x-text="selectedProduct.priceFormatted"></p>
                        <p class="text-xs text-slate-400 mt-1" x-text="selectedProduct.description || 'Disponível para retirada na barbearia.'"></p>
                    </div>
                    <button type="button" @click="selectedProduct = null" class="app-tap w-full rounded-2xl bg-slate-800 text-white font-bold text-xs py-3">
                        Fechar
                    </button>
                </div>
            </template>
        </div>
    </div>

    {{-- BOTTOM NAVIGATION BAR FIXA --}}
    <nav class="fixed bottom-0 left-1/2 -translate-x-1/2 w-full sm:max-w-[460px] z-40 bg-slate-950/90 backdrop-blur-xl border-t border-slate-800/80 pb-safe pt-2 px-2">
        <div class="grid grid-cols-4 gap-1">
            <button type="button" @click="tab = 'home'" class="app-tap flex flex-col items-center justify-center gap-1 py-1.5 rounded-2xl" :class="tab === 'home' ? 'text-amber-400' : 'text-slate-500'">
                <svg class="w-5 h-5" :fill="tab === 'home' ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span class="text-[10px] font-bold">Início</span>
            </button>

            <button type="button" @click="tab = 'book'" class="app-tap flex flex-col items-center justify-center gap-1 py-1.5 rounded-2xl" :class="tab === 'book' ? 'text-amber-400' : 'text-slate-500'">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span class="text-[10px] font-bold">Agendar</span>
            </button>

            <button type="button" @click="tab = 'bookings'" class="app-tap relative flex flex-col items-center justify-center gap-1 py-1.5 rounded-2xl" :class="tab === 'bookings' ? 'text-amber-400' : 'text-slate-500'">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span class="text-[10px] font-bold">Horários</span>
                <span x-show="shopBookings().length > 0" class="absolute top-1 right-5 h-2 w-2 rounded-full bg-emerald-400"></span>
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
    function auroBarbershopApp(config) {
        return {
            tab: config.initialTab || 'home',
            shop: config.shop,
            services: config.services || [],
            professionals: config.professionals || [],
            products: config.products || [],
            clubPlans: config.clubPlans || [],
            availableDates: config.availableDates || [],
            isStandalone: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,

            selectedServiceIds: [],
            selectedProfessionalId: 'any',
            selectedDate: (config.availableDates && config.availableDates[0]) ? config.availableDates[0].iso : '',
            slots: [],
            loadingSlots: false,

            bookingSheetOpen: false,
            selectedSlot: null,
            selectedProduct: null,
            submitting: false,
            bookingError: '',
            bookingResult: null,
            savedBookings: [],

            form: {
                client_name: '',
                client_phone: '',
                notes: '',
                website_url: '',
            },

            init() {
                // Salva esta barbearia como a última visitada no App Hub
                try {
                    localStorage.setItem('aurobarber_app_last_shop', JSON.stringify({
                        name: this.shop.name,
                        slug: this.shop.slug,
                        city: this.shop.city,
                        logoUrl: this.shop.logoUrl,
                        appUrl: window.location.pathname,
                    }));
                } catch (e) {}

                // Carrega dados salvos do cliente e agendamentos recentes
                try {
                    const savedProfile = localStorage.getItem('aurobarber_app_client_profile');
                    if (savedProfile) {
                        const parsed = JSON.parse(savedProfile);
                        this.form.client_name = parsed.name || '';
                        this.form.client_phone = parsed.phone || '';
                    }
                    const rawBookings = localStorage.getItem('aurobarber_app_bookings');
                    if (rawBookings) {
                        const parsed = JSON.parse(rawBookings);
                        if (Array.isArray(parsed)) {
                            this.savedBookings = parsed;
                        }
                    }
                } catch (e) {}

                if (this.services.length > 0) {
                    this.selectedServiceIds = [this.services[0].id];
                    this.fetchSlots();
                }
            },

            quickBookService(serviceId) {
                this.selectedServiceIds = [serviceId];
                this.tab = 'book';
                this.fetchSlots();
            },

            isServiceSelected(id) {
                return this.selectedServiceIds.includes(id);
            },

            toggleService(id) {
                if (this.isServiceSelected(id)) {
                    this.selectedServiceIds = this.selectedServiceIds.filter((item) => item !== id);
                } else {
                    this.selectedServiceIds = [...this.selectedServiceIds, id];
                }
                this.fetchSlots();
            },

            selectProfessional(id) {
                this.selectedProfessionalId = id;
                this.fetchSlots();
            },

            selectDate(iso) {
                this.selectedDate = iso;
                this.fetchSlots();
            },

            async fetchSlots() {
                if (!this.selectedDate || this.selectedServiceIds.length === 0) {
                    this.slots = [];
                    return;
                }

                this.loadingSlots = true;
                try {
                    const params = new URLSearchParams();
                    params.append('date', this.selectedDate);
                    params.append('professional_id', this.selectedProfessionalId);
                    this.selectedServiceIds.forEach((id) => params.append('service_ids[]', String(id)));

                    const response = await fetch(`${this.shop.slotsUrl}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await response.json();
                    this.slots = Array.isArray(data.slots) ? data.slots : [];
                } catch (e) {
                    this.slots = [];
                } finally {
                    this.loadingSlots = false;
                }
            },

            openBookingSheet(slot) {
                this.selectedSlot = slot;
                this.bookingError = '';
                this.bookingResult = null;
                this.bookingSheetOpen = true;
            },

            closeBookingSheet() {
                this.bookingSheetOpen = false;
            },

            selectedServicesObjects() {
                return this.services.filter((s) => this.selectedServiceIds.includes(s.id));
            },

            selectedServicesSummary() {
                return this.selectedServicesObjects().map((s) => s.name).join(' + ');
            },

            totalDuration() {
                return this.selectedServicesObjects().reduce((acc, s) => acc + (s.duration || 30), 0);
            },

            totalPriceFormatted() {
                const total = this.selectedServicesObjects().reduce((acc, s) => acc + (s.price || 0), 0);
                return 'R$ ' + total.toFixed(2).replace('.', ',');
            },

            selectedDateLabel() {
                const found = this.availableDates.find((d) => d.iso === this.selectedDate);
                return found ? `${found.weekday}, ${found.dayNumber} ${found.month}` : this.selectedDate;
            },

            async submitBooking() {
                if (!this.selectedSlot) return;
                this.submitting = true;
                this.bookingError = '';

                const turnstileInput = document.querySelector('input[name="cf-turnstile-response"]');
                const payload = {
                    service_ids: this.selectedServiceIds,
                    professional_id: this.selectedProfessionalId,
                    date: this.selectedDate,
                    time: this.selectedSlot.time,
                    client_name: this.form.client_name,
                    client_phone: this.form.client_phone,
                    notes: this.form.notes,
                    website_url: this.form.website_url,
                    turnstile_token: turnstileInput ? turnstileInput.value : null,
                };

                try {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const response = await fetch(this.shop.bookUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify(payload),
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        this.bookingError = data.message || 'Não foi possível concluir o agendamento. Verifique os dados.';
                        return;
                    }

                    this.bookingResult = data;

                    // Salva nome/telefone e protocolo no aparelho
                    try {
                        localStorage.setItem('aurobarber_app_client_profile', JSON.stringify({
                            name: this.form.client_name,
                            phone: this.form.client_phone,
                        }));

                        const entry = {
                            id: data.appointment.id,
                            shopSlug: this.shop.slug,
                            shopName: this.shop.name,
                            shopAppUrl: window.location.pathname,
                            services_summary: data.appointment.services_summary,
                            professional_name: data.appointment.professional_name,
                            date: data.appointment.date,
                            time: data.appointment.time,
                            price: data.appointment.price,
                            manage_url: data.manage_url || null,
                            whatsapp_url: data.whatsapp_url || null,
                        };
                        this.savedBookings = [entry, ...this.savedBookings.filter((b) => b.id !== entry.id)].slice(0, 15);
                        localStorage.setItem('aurobarber_app_bookings', JSON.stringify(this.savedBookings));
                    } catch (e) {}

                    this.fetchSlots();
                } catch (e) {
                    this.bookingError = 'Sem conexão no momento. Tente novamente em instantes.';
                } finally {
                    this.submitting = false;
                }
            },

            shopBookings() {
                return this.savedBookings.filter((b) => b.shopSlug === this.shop.slug);
            },
        };
    }
</script>
@endpush
