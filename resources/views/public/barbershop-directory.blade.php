<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
    @include('components.google-tag')
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Buscar Barbearias • AuroBarber</title>
    <meta name="description" content="Encontre barbearias parceiras do AuroBarber perto de você e agende seu horário online em segundos." />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 antialiased min-h-screen flex flex-col">
    {{-- TOPO DO DIRETÓRIO --}}
    <header class="sticky top-0 z-40 bg-slate-900/90 border-b border-slate-800/80 backdrop-blur">
        <div class="max-w-6xl mx-auto px-4 py-3.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                    <div class="h-9 w-9 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center font-black text-lg shadow-lg shadow-amber-500/20">
                        💈
                    </div>
                    <span class="text-base font-black tracking-tight text-white">Auro<span class="text-amber-400">Barber</span></span>
                </a>

                <nav class="hidden sm:flex items-center gap-4 text-xs font-bold">
                    <a href="{{ route('home') }}" class="text-slate-400 hover:text-white transition">Início</a>
                    <a href="{{ route('directory.index') }}" class="text-amber-400">Buscar Barbearias</a>
                </nav>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('app.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-amber-500/40 bg-amber-500/10 hover:bg-amber-500/20 text-amber-300 font-bold text-xs px-3 py-2 transition">
                    <span>📲</span>
                    <span>App</span>
                </a>
                <a href="{{ route('trial.signup.show') }}"
                   class="rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs px-3.5 py-2 transition">
                    Cadastrar Barbearia
                </a>
            </div>
        </div>
    </header>

    @php
        $formattedDate = now()->locale('pt_BR')->translatedFormat('l, j \d\e M Y');
    @endphp

    <main class="max-w-6xl mx-auto px-4 py-8 sm:py-10 w-full flex-1"
          x-data="barbershopDirectory({{ Js::from($barbershops) }}, {{ Js::from($cities) }})">
        {{-- CABEÇALHO DE BUSCA --}}
        <div class="mb-6">
            <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">Seja bem-vindo(a)</h1>
            <p class="text-xs sm:text-sm text-slate-400 capitalize mt-0.5">{{ $formattedDate }}</p>
        </div>

        {{-- CAMPO DE BUSCA + FILTROS --}}
        <div class="space-y-3.5 pb-6 border-b border-slate-800/80 mb-6">
            <div class="relative">
                <svg class="w-4 h-4 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                </svg>
                <input
                    type="search"
                    x-model="search"
                    placeholder="Buscar barbearias por nome, bairro ou cidade..."
                    class="w-full rounded-2xl border border-slate-800 bg-slate-900/80 pl-11 pr-4 py-3 text-sm text-white placeholder-slate-500 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500 transition"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="mode = 'name'; selectedCity = ''"
                    :class="mode === 'name' ? 'bg-amber-500 text-slate-950 border-amber-500 font-black' : 'bg-slate-900/70 text-slate-300 border-slate-800 hover:border-slate-700 font-semibold'"
                    class="inline-flex items-center gap-1.5 rounded-full border px-4 py-1.5 text-xs transition cursor-pointer"
                >
                    <span>🏪</span>
                    <span>Nome</span>
                </button>

                @if ($cities->isNotEmpty())
                    <button
                        type="button"
                        @click="mode = 'city'"
                        :class="mode === 'city' ? 'bg-amber-500 text-slate-950 border-amber-500 font-black' : 'bg-slate-900/70 text-slate-300 border-slate-800 hover:border-slate-700 font-semibold'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-4 py-1.5 text-xs transition cursor-pointer"
                    >
                        <span>🏙️</span>
                        <span>Cidade</span>
                    </button>
                @endif

                <button
                    type="button"
                    @click="activateNearby()"
                    :class="mode === 'nearby' ? 'bg-amber-500 text-slate-950 border-amber-500 font-black' : 'bg-slate-900/70 text-slate-300 border-slate-800 hover:border-slate-700 font-semibold'"
                    class="inline-flex items-center gap-1.5 rounded-full border px-4 py-1.5 text-xs transition cursor-pointer"
                >
                    <span>📍</span>
                    <span x-text="locating ? 'Localizando...' : 'Próximas'"></span>
                </button>

                <template x-if="mode === 'city' && cities.length > 0">
                    <select
                        x-model="selectedCity"
                        class="rounded-full border border-slate-700 bg-slate-900 px-3.5 py-1.5 text-xs text-white focus:border-amber-500 focus:outline-none"
                    >
                        <option value="">Todas as cidades</option>
                        <template x-for="city in cities" :key="city">
                            <option :value="city" x-text="city"></option>
                        </template>
                    </select>
                </template>
            </div>

            <p x-show="locationError" x-cloak class="text-xs text-amber-300" x-text="locationError"></p>
        </div>

        {{-- GRID DE BARBEARIAS (3 COLUNAS NO DESKTOP) --}}
        <div x-show="filteredShops().length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <template x-for="shop in filteredShops()" :key="shop.id">
                <a
                    :href="shop.url"
                    class="rounded-2xl border border-slate-800/90 bg-slate-900/60 hover:border-amber-500/50 hover:bg-slate-900 p-4 flex items-center justify-between gap-3.5 transition group"
                >
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="relative shrink-0">
                            <template x-if="shop.logoUrl">
                                <img :src="shop.logoUrl" :alt="shop.name" loading="lazy" class="h-14 w-14 rounded-full object-cover border-2 border-slate-700 group-hover:border-amber-500/60 transition" />
                            </template>
                            <template x-if="!shop.logoUrl">
                                <div class="h-14 w-14 rounded-full bg-slate-800 border-2 border-slate-700 text-amber-400 flex items-center justify-center text-xl font-black">
                                    💈
                                </div>
                            </template>
                            <span
                                x-show="shop.ratingAvg !== null"
                                class="absolute -top-1 -right-1.5 rounded-full bg-slate-950 border border-amber-500/40 px-1.5 py-0.5 text-[10px] font-black text-amber-300 shadow"
                                x-text="'★ ' + Number(shop.ratingAvg).toFixed(1)"
                            ></span>
                        </div>

                        <div class="min-w-0">
                            <h2 class="text-sm font-black text-white truncate group-hover:text-amber-400 transition" x-text="shop.name"></h2>
                            <p x-show="shop.address || shop.city" class="text-xs text-slate-400 truncate mt-0.5" x-text="shop.address ? (shop.city ? shop.address + ' - ' + shop.city : shop.address) : shop.city"></p>
                            <div class="flex items-center gap-2 mt-1.5 text-[11px]">
                                <span
                                    x-show="shop.distanceKm !== null"
                                    class="font-bold text-amber-400"
                                    x-text="'📍 ' + formatDistance(shop.distanceKm)"
                                ></span>
                                <span
                                    class="inline-flex items-center gap-1 font-semibold"
                                    :class="shop.isOpenNow ? 'text-emerald-400' : 'text-slate-500'"
                                    x-text="shop.isOpenNow ? '• Aberto' : '• Fechado'"
                                ></span>
                            </div>
                        </div>
                    </div>

                    <div class="h-9 w-9 rounded-full bg-slate-800/90 group-hover:bg-amber-500 group-hover:text-slate-950 text-emerald-400 flex items-center justify-center transition shrink-0 font-black">
                        &rsaquo;
                    </div>
                </a>
            </template>
        </div>

        <div x-show="filteredShops().length === 0" x-cloak class="rounded-3xl border border-dashed border-slate-800 p-12 text-center space-y-2">
            <p class="text-sm font-bold text-slate-300">Nenhuma barbearia encontrada com esses filtros.</p>
            <button type="button" @click="search = ''; selectedCity = ''; mode = 'name'" class="text-xs font-bold text-amber-400 hover:underline cursor-pointer">
                Limpar filtros
            </button>
        </div>
    </main>

    <footer class="border-t border-slate-900 py-6 text-center text-xs text-slate-500">
        AuroBarber • Plataforma de Agendamento e Gestão para Barbearias
    </footer>

    <script>
        function barbershopDirectory(initialShops = [], initialCities = []) {
            return {
                shops: initialShops.map(s => ({ ...s, distanceKm: null })),
                cities: initialCities,
                search: '',
                mode: 'name',
                selectedCity: '',
                locating: false,
                locationError: '',

                activateNearby() {
                    this.mode = 'nearby';
                    this.locationError = '';

                    if (!navigator.geolocation) {
                        this.locationError = 'Seu navegador não suporta geolocalização. Use a busca por Nome ou Cidade.';
                        return;
                    }

                    this.locating = true;
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            const userLat = pos.coords.latitude;
                            const userLng = pos.coords.longitude;
                            this.shops = this.shops.map((shop) => {
                                if (shop.latitude !== null && shop.longitude !== null) {
                                    return { ...shop, distanceKm: this.haversineKm(userLat, userLng, shop.latitude, shop.longitude) };
                                }
                                return { ...shop, distanceKm: null };
                            });
                            this.locating = false;
                        },
                        () => {
                            this.locating = false;
                            this.locationError = 'Não foi possível obter sua localização. Permita o acesso ao GPS ou busque por Cidade.';
                        },
                        { enableHighAccuracy: false, timeout: 8000 }
                    );
                },

                haversineKm(lat1, lon1, lat2, lon2) {
                    const toRad = (v) => (v * Math.PI) / 180;
                    const R = 6371;
                    const dLat = toRad(lat2 - lat1);
                    const dLon = toRad(lon2 - lon1);
                    const a = Math.sin(dLat / 2) ** 2
                        + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
                    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                },

                formatDistance(km) {
                    if (km === null || km === undefined) return '';
                    if (km < 1) {
                        return Math.max(10, Math.round(km * 1000)) + 'm';
                    }
                    return km.toFixed(2).replace('.', ',') + ' km';
                },

                normalizeText(value) {
                    return String(value || '')
                        .toLowerCase()
                        .normalize('NFD')
                        .replace(/[\u0300-\u036f]/g, '');
                },

                filteredShops() {
                    const term = this.normalizeText(this.search).trim();
                    let list = this.shops.filter((shop) => {
                        if (this.mode === 'city' && this.selectedCity && shop.city !== this.selectedCity) {
                            return false;
                        }
                        if (!term) return true;
                        return this.normalizeText(shop.name).includes(term)
                            || this.normalizeText(shop.city).includes(term)
                            || this.normalizeText(shop.address).includes(term);
                    });

                    if (this.mode === 'nearby') {
                        return [...list].sort((a, b) => {
                            if (a.distanceKm === null && b.distanceKm === null) return (a.name || '').localeCompare(b.name || '');
                            if (a.distanceKm === null) return 1;
                            if (b.distanceKm === null) return -1;
                            return a.distanceKm - b.distanceKm;
                        });
                    }

                    return [...list].sort((a, b) => (a.name || '').localeCompare(b.name || ''));
                },
            };
        }
    </script>
</body>
</html>
