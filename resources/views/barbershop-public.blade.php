@php
    $resolvedBannerUrl = $barbershop->banner_url
        ? (str_starts_with($barbershop->banner_url, 'http') ? $barbershop->banner_url : asset('storage/' . $barbershop->banner_url))
        : null;

    $categoryLabels = [
        'cabelo' => 'Cabelo',
        'barba' => 'Barba',
        'combo' => 'Combo / Pacote',
        'tratamentos' => 'Tratamentos & Química',
    ];

    $catalogServices = $barbershop->services->map(fn ($service) => [
        'id' => (int) $service->id,
        'name' => (string) $service->name,
        'description' => (string) ($service->description ?? ''),
        'category' => (string) ($service->category ?: 'cabelo'),
        'categoryLabel' => $categoryLabels[$service->category] ?? ucfirst((string) ($service->category ?: 'Serviço')),
        'price' => (float) $service->price,
        'formattedPrice' => $service->formatted_price,
        'duration' => (int) $service->duration_minutes,
        'imageUrl' => $service->resolved_image_url,
    ])->values();

    $availableCategories = $catalogServices
        ->pluck('category')
        ->unique()
        ->values()
        ->map(fn ($cat) => [
            'key' => $cat,
            'label' => $categoryLabels[$cat] ?? ucfirst((string) $cat),
        ]);

    $clubPlans = $clubPlans ?? collect();
@endphp

<x-layouts.barbershop :barbershop="$barbershop">
    <x-slot:topBar>
        <x-barbershop-header :barbershop="$barbershop" />
    </x-slot:topBar>

    <div x-data="bookingApp('{{ $barbershop->slug }}', {{ Js::from($catalogServices) }})">
        {{-- CONTEÚDO PRINCIPAL --}}
        <main class="max-w-5xl mx-auto px-4 py-8 w-full">
            {{-- BANNER HERO --}}
            <div class="rounded-3xl border border-slate-800 bg-slate-900/60 p-6 sm:p-10 mb-8 text-center relative overflow-hidden shadow-xl"
                 @if ($resolvedBannerUrl)
                     style="background-image: linear-gradient(to bottom, rgba(2, 6, 23, 0.78), rgba(2, 6, 23, 0.92)), url('{{ $resolvedBannerUrl }}'); background-size: cover; background-position: center;"
                 @endif>
                <div class="pointer-events-none absolute -top-24 left-1/2 -translate-x-1/2 h-48 w-96 rounded-full bg-brand/20 blur-3xl opacity-50"></div>
                
                <h2 class="text-2xl sm:text-3xl font-black text-white mb-2 relative z-10">{{ $barbershop->headline ?: 'Agende seu horário online em segundos' }}</h2>
                <p class="text-sm text-slate-400 max-w-xl mx-auto relative z-10">{{ $barbershop->description ?: 'Escolha um ou mais serviços, selecione seu barbeiro de preferência e garanta seu horário sem filas.' }}</p>
                
                @if ($barbershop->address)
                    <div class="mt-4 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-800/80 text-xs text-slate-300">
                        <span>🏢</span>
                        <span>{{ $barbershop->address }}</span>
                    </div>
                @endif
            </div>

            {{-- SEÇÃO DE PROFISSIONAIS --}}
            @if ($barbershop->professionals->isNotEmpty())
                <div class="mb-10">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4 flex items-center gap-2">
                        <span>💈</span>
                        <span>Nossa Equipe Especializada</span>
                    </h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        @foreach ($barbershop->professionals as $pro)
                            <div class="rounded-2xl border border-slate-800/80 bg-slate-900/40 p-4 text-center hover:border-slate-700 transition">
                                <div class="h-16 w-16 mx-auto rounded-full bg-slate-800 border-2 border-brand/50 mb-3 flex items-center justify-center font-bold text-lg text-white overflow-hidden shadow-md">
                                    @if ($pro->photo_url)
                                        <img src="{{ $pro->photo_url }}" alt="{{ $pro->name }}" class="h-full w-full object-cover" />
                                    @else
                                        {{ strtoupper(mb_substr($pro->name, 0, 1)) }}
                                    @endif
                                </div>
                                <h4 class="text-sm font-bold text-white">{{ $pro->display_name }}</h4>
                                <span class="text-[11px] text-slate-400 block">Barbeiro Especialista</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- LISTA DE SERVIÇOS (BUSCA, FILTRO POR CATEGORIA, FOTOS E PAGINAÇÃO) --}}
            <div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 flex items-center gap-2">
                        <span>✂️</span>
                        <span>Serviços Disponíveis (Pode escolher mais de um)</span>
                    </h3>
                    <span class="text-xs text-brand font-semibold" x-show="selectedServices.length > 0" x-text="selectedServices.length + ' selecionado(s)'"></span>
                </div>

                @if ($catalogServices->isNotEmpty())
                    {{-- BARRA DE PESQUISA + FILTROS DE CATEGORIA --}}
                    <div class="mb-5 space-y-3">
                        <div class="relative">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                            </svg>
                            <input
                                type="search"
                                x-model="serviceSearch"
                                @input="visibleLimit = 6"
                                placeholder="Buscar serviço (ex: degradê, barba, sobrancelha, combo...)"
                                class="w-full rounded-2xl border border-slate-800 bg-slate-900/80 pl-10 pr-4 py-2.5 text-sm text-white placeholder-slate-500 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand transition"
                            />
                        </div>

                        @if ($availableCategories->count() > 1)
                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    @click="serviceCategory = 'all'; visibleLimit = 6"
                                    :class="serviceCategory === 'all' ? 'bg-brand text-slate-950 font-black border-brand' : 'bg-slate-900/70 text-slate-300 border-slate-800 hover:border-slate-700'"
                                    class="rounded-full border px-3.5 py-1.5 text-xs transition cursor-pointer"
                                >
                                    Todos ({{ $catalogServices->count() }})
                                </button>
                                @foreach ($availableCategories as $cat)
                                    <button
                                        type="button"
                                        @click="serviceCategory = '{{ $cat['key'] }}'; visibleLimit = 6"
                                        :class="serviceCategory === '{{ $cat['key'] }}' ? 'bg-brand text-slate-950 font-black border-brand' : 'bg-slate-900/70 text-slate-300 border-slate-800 hover:border-slate-700'"
                                        class="rounded-full border px-3.5 py-1.5 text-xs transition cursor-pointer"
                                    >
                                        {{ $cat['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- GRID DE SERVIÇOS (2 COLUNAS NO DESKTOP, COMPACTO E COM FOTO) --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <template x-for="service in paginatedServices()" :key="service.id">
                            <div
                                @click="toggleService(service)"
                                :class="isServiceSelected(service.id) ? 'border-brand bg-slate-900/95 ring-1 ring-brand' : 'border-slate-800/90 bg-slate-900/60 hover:border-slate-700'"
                                class="rounded-2xl border p-4 flex items-center justify-between gap-3.5 transition cursor-pointer select-none"
                            >
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <template x-if="service.imageUrl">
                                        <img
                                            :src="service.imageUrl"
                                            :alt="service.name"
                                            loading="lazy"
                                            class="h-16 w-16 rounded-xl object-cover border border-slate-700/80 shrink-0"
                                        />
                                    </template>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span x-show="isServiceSelected(service.id)" class="text-brand font-black text-sm shrink-0">✓</span>
                                            <h4 class="text-sm sm:text-base font-bold text-white truncate" x-text="service.name"></h4>
                                        </div>
                                        <p x-show="service.description" class="text-xs text-slate-400 mt-0.5 line-clamp-2" x-text="service.description"></p>
                                        <div class="flex flex-wrap items-center gap-2 mt-2 text-xs text-slate-400">
                                            <span x-text="'⏱️ ' + service.duration + ' min'"></span>
                                            <span>&middot;</span>
                                            <span class="text-sm sm:text-base font-black text-brand" x-text="service.formattedPrice"></span>
                                        </div>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    class="rounded-xl font-bold text-xs px-3 py-2 transition shrink-0"
                                    :class="isServiceSelected(service.id) ? 'bg-brand text-slate-950 font-black' : 'bg-slate-800 text-slate-300 hover:bg-slate-700 hover:text-white'"
                                    x-text="isServiceSelected(service.id) ? 'Adicionado ✓' : '+ Adicionar'"
                                >
                                </button>
                            </div>
                        </template>
                    </div>

                    {{-- ESTADO VAZIO DA BUSCA --}}
                    <div x-show="filteredServices().length === 0" x-cloak class="rounded-2xl border border-dashed border-slate-800 p-8 text-center text-slate-400 text-sm mt-3">
                        Nenhum serviço encontrado para "<span class="text-white font-semibold" x-text="serviceSearch"></span>".
                        <button type="button" @click="serviceSearch = ''; serviceCategory = 'all'" class="block mx-auto mt-3 text-xs font-bold text-brand hover:underline cursor-pointer">
                            Limpar filtros
                        </button>
                    </div>

                    {{-- BOTÃO VER MAIS (EVITA ROLAGEM INFINITA) --}}
                    <div x-show="remainingServicesCount() > 0" x-cloak class="mt-5 text-center">
                        <button
                            type="button"
                            @click="visibleLimit += 6"
                            class="inline-flex items-center gap-2 rounded-2xl border border-slate-700 bg-slate-900/90 hover:border-brand hover:text-brand px-5 py-2.5 text-xs font-bold text-slate-200 transition cursor-pointer"
                        >
                            <span x-text="'Ver mais serviços (+' + remainingServicesCount() + ')'"></span>
                        </button>
                    </div>
                @else
                    <div class="rounded-2xl border border-dashed border-slate-800 p-8 text-center text-slate-400 text-sm">
                        Nenhum serviço cadastrado no momento.
                    </div>
                @endif
            </div>

            {{-- SEÇÃO CLUBE DE ASSINATURA DA BARBEARIA --}}
            @if ($clubPlans->isNotEmpty())
                <section id="clube-assinatura" class="mt-12 rounded-3xl border border-amber-500/30 bg-gradient-to-br from-slate-900/90 via-slate-900/80 to-amber-950/20 p-6 sm:p-8 shadow-xl">
                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-6">
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/15 border border-amber-500/30 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-amber-300">
                                👑 Clube de Assinatura
                            </span>
                            <h3 class="text-xl sm:text-2xl font-black text-white mt-2">
                                Corte sempre em dia com mensalidade fixa
                            </h3>
                            <p class="text-xs sm:text-sm text-slate-400 mt-1">
                                Conheça os planos do nosso clube e fale direto no WhatsApp para ativar o seu.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($clubPlans as $clubPlan)
                            @php
                                $clubWaText = urlencode("Olá! Vi o plano *{$clubPlan->name}* (R$ " . number_format((float) $clubPlan->monthly_price, 2, ',', '.') . "/mês) no site da {$barbershop->name} e gostaria de saber como assinar o Clube!");
                                $clubWaUrl = $barbershop->formatted_whatsapp
                                    ? 'https://api.whatsapp.com/send?phone=' . $barbershop->formatted_whatsapp . '&text=' . $clubWaText
                                    : null;
                            @endphp
                            <div class="rounded-2xl border border-slate-800 bg-slate-950/80 p-5 flex flex-col justify-between gap-4 hover:border-amber-500/40 transition">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <h4 class="text-base font-black text-white">{{ $clubPlan->name }}</h4>
                                        <span class="rounded-full bg-emerald-500/15 border border-emerald-500/30 px-2.5 py-0.5 text-[10px] font-bold text-emerald-300 shrink-0">
                                            {{ $clubPlan->monthly_limit ? "Até {$clubPlan->monthly_limit}x / ciclo" : 'Ilimitado' }}
                                        </span>
                                    </div>
                                    <div class="mt-2 flex items-baseline gap-1">
                                        <span class="text-2xl font-black text-brand font-mono">
                                            R$ {{ number_format((float) $clubPlan->monthly_price, 2, ',', '.') }}
                                        </span>
                                        <span class="text-xs text-slate-400">/ {{ $clubPlan->billing_cycle_days ?: 30 }} dias</span>
                                    </div>
                                    @if ($clubPlan->description)
                                        <p class="text-xs text-slate-400 mt-2.5 leading-relaxed">{{ $clubPlan->description }}</p>
                                    @endif
                                </div>

                                @if ($clubWaUrl)
                                    <a
                                        href="{{ $clubWaUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs px-4 py-2.5 transition shadow-lg shadow-emerald-900/20"
                                    >
                                        <span>💬</span>
                                        <span>Quero saber mais no WhatsApp</span>
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </main>

        {{-- BARRA FLUTUANTE INFERIOR --}}
        <div 
            x-show="selectedServices.length > 0 && !bookingOpen"
            x-transition:enter="transition ease-out duration-300 transform"
            x-transition:enter-start="translate-y-full opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition ease-in duration-200 transform"
            x-transition:leave-start="translate-y-0 opacity-100"
            x-transition:leave-end="translate-y-full opacity-0"
            class="fixed bottom-0 inset-x-0 z-40 bg-slate-900/95 border-t border-slate-800 backdrop-blur-lg p-4 shadow-2xl"
        >
            <div class="max-w-5xl mx-auto flex items-center justify-between gap-4">
                <div>
                    <div class="text-xs text-slate-400 flex items-center gap-2">
                        <span x-text="selectedServices.length + (selectedServices.length === 1 ? ' serviço' : ' serviços')"></span>
                        <span>&middot;</span>
                        <span x-text="'⏱️ ' + totalDuration() + ' min'"></span>
                    </div>
                    <div class="text-lg font-black text-white">
                        <span class="text-brand" x-text="totalPriceFormatted()"></span>
                    </div>
                </div>

                <button
                    type="button"
                    @click="openModal()"
                    class="rounded-2xl bg-brand hover:brightness-110 text-slate-950 font-black text-xs uppercase tracking-wider px-6 py-3.5 transition shadow-xl shadow-amber-500/20 cursor-pointer flex items-center gap-2"
                >
                    <span>Avançar para Horários</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- MODAL AMPLO E ESPAÇOSO (DESIGN EM 2 COLUNAS — SEM SOBREPOSIÇÃO) --}}
        <div x-show="bookingOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6 bg-black/85 backdrop-blur-md"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
            
            <div class="bg-slate-900 border border-slate-800 rounded-3xl max-w-4xl w-full p-6 sm:p-8 shadow-2xl relative max-h-[92vh] overflow-y-auto"
                 @click.outside="if (!confirmedData) bookingOpen = false">
                
                {{-- TELA 1: FORMULÁRIO AMPLO --}}
                <template x-if="!confirmedData">
                    <div>
                        {{-- CABEÇALHO DO MODAL --}}
                        <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-800">
                            <div>
                                <h3 class="text-xl sm:text-2xl font-black text-white">Confirmar Agendamento</h3>
                                <p class="text-xs text-slate-400 mt-1">Selecione o profissional, data e horário desejados para garantir seu atendimento.</p>
                            </div>
                            <button type="button" @click="bookingOpen = false" class="text-slate-400 hover:text-white text-2xl p-2 leading-none cursor-pointer">&times;</button>
                        </div>

                        {{-- ALERTA DE ERRO --}}
                        <div x-show="errorMessage" x-cloak class="mb-6 p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-semibold" x-text="errorMessage"></div>

                        {{-- GRID EM 2 COLUNAS (DESKTOP) / 1 COLUNA (MOBILE) --}}
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                            
                            {{-- COLUNA ESQUERDA: SERVIÇOS, PROFISSIONAL & DATA (5 COLUNAS) --}}
                            <div class="lg:col-span-5 space-y-5">
                                {{-- CARD DE RESUMO DOS SERVIÇOS --}}
                                <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-2.5">
                                    <div class="flex items-center justify-between text-xs border-b border-slate-800 pb-2">
                                        <span class="font-bold uppercase tracking-wider text-slate-400">Serviços Selecionados</span>
                                        <span class="text-brand font-black" x-text="totalPriceFormatted()"></span>
                                    </div>
                                    
                                    <div class="space-y-1.5 max-h-36 overflow-y-auto pr-1">
                                        <template x-for="s in selectedServices" :key="s.id">
                                            <div class="flex items-center justify-between text-xs text-slate-300">
                                                <span class="font-medium truncate max-w-[180px]" x-text="'• ' + s.name"></span>
                                                <span class="text-slate-400" x-text="'R$ ' + s.price.toFixed(2).replace('.', ',')"></span>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="flex items-center justify-between text-[11px] text-slate-400 pt-2 border-t border-slate-900">
                                        <span>Tempo Total Estimado:</span>
                                        <span class="font-bold text-white" x-text="totalDuration() + ' minutos'"></span>
                                    </div>
                                </div>

                                {{-- PASSO 1: ESCOLHA DO PROFISSIONAL --}}
                                <div>
                                    <label class="block text-xs font-bold text-slate-300 mb-2">1. Escolha o Profissional</label>
                                    <div class="space-y-2">
                                        <button
                                            type="button"
                                            @click="setBarber('any')"
                                            :class="selectedBarber === 'any' ? 'border-brand bg-brand/10 text-white font-bold ring-1 ring-brand' : 'border-slate-800 bg-slate-950 text-slate-300 hover:border-slate-700'"
                                            class="w-full p-3 rounded-xl border text-left text-xs transition flex items-center justify-between cursor-pointer"
                                        >
                                            <div class="flex items-center gap-2.5">
                                                <span class="text-lg">⚡</span>
                                                <div>
                                                    <span class="block font-bold">Primeiro Disponível</span>
                                                    <span class="text-[10px] text-slate-400">Mais opções livres</span>
                                                </div>
                                            </div>
                                            <span x-show="selectedBarber === 'any'" class="text-brand font-black text-sm">✓</span>
                                        </button>

                                        @foreach ($barbershop->professionals as $pro)
                                            <button
                                                type="button"
                                                @click="setBarber({ id: {{ $pro->id }}, name: '{{ addslashes($pro->display_name) }}' })"
                                                :class="selectedBarber && selectedBarber.id === {{ $pro->id }} ? 'border-brand bg-brand/10 text-white font-bold ring-1 ring-brand' : 'border-slate-800 bg-slate-950 text-slate-300 hover:border-slate-700'"
                                                class="w-full p-3 rounded-xl border text-left text-xs transition flex items-center justify-between cursor-pointer"
                                            >
                                                <div class="flex items-center gap-2.5">
                                                    <div class="h-7 w-7 rounded-full bg-slate-800 border border-brand/50 flex items-center justify-center font-bold text-xs text-white overflow-hidden">
                                                        @if ($pro->photo_url)
                                                            <img src="{{ $pro->photo_url }}" alt="{{ $pro->name }}" class="h-full w-full object-cover" />
                                                        @else
                                                            {{ strtoupper(mb_substr($pro->name, 0, 1)) }}
                                                        @endif
                                                    </div>
                                                    <div>
                                                        <span class="block font-bold truncate">{{ $pro->display_name }}</span>
                                                        <span class="text-[10px] text-slate-400">Especialista</span>
                                                    </div>
                                                </div>
                                                <span x-show="selectedBarber && selectedBarber.id === {{ $pro->id }}" class="text-brand font-black text-sm">✓</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- COLUNA DIREITA: DATA, HORÁRIOS, DADOS & CONFIRMAÇÃO (7 COLUNAS) --}}
                            <div class="lg:col-span-7 space-y-5 bg-slate-950/70 p-5 sm:p-6 rounded-2xl border border-slate-800/80">
                                {{-- PASSO 2: ESCOLHA DA DATA --}}
                                <div>
                                    <label class="block text-xs font-bold text-slate-300 mb-2">2. Escolha o Dia</label>
                                    <div class="flex items-center gap-2 overflow-x-auto pb-2 hide-scrollbar">
                                        <template x-for="d in availableDates" :key="d.date">
                                            <button
                                                type="button"
                                                @click="setDate(d.date)"
                                                :class="selectedDate === d.date ? 'border-brand bg-brand text-slate-950 font-black shadow-lg shadow-amber-500/20' : 'border-slate-800 bg-slate-900 text-slate-300 hover:border-slate-700'"
                                                class="px-3.5 py-2.5 rounded-xl border text-center transition shrink-0 cursor-pointer min-w-[62px]"
                                            >
                                                <span class="block text-[10px] uppercase font-bold" x-text="d.dayName"></span>
                                                <span class="block text-base font-black leading-none my-1" x-text="d.dayNum"></span>
                                                <span class="block text-[9px] uppercase" x-text="d.month"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                {{-- PASSO 3: GRADE DE HORÁRIOS LIVRES --}}
                                <div>
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="text-xs font-bold text-slate-300">3. Horários Disponíveis</label>
                                        <span class="text-[11px] text-slate-400" x-show="loadingSlots">Consultando agenda...</span>
                                    </div>

                                    <div x-show="loadingSlots" class="py-8 text-center text-slate-400 text-xs">
                                        <svg class="animate-spin h-6 w-6 mx-auto mb-2 text-brand" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                        <span>Calculando horários livres para <strong x-text="totalDuration() + ' min'"></strong>...</span>
                                    </div>

                                    <div x-show="!loadingSlots && availableSlots.length > 0" class="grid grid-cols-3 sm:grid-cols-4 gap-2 max-h-48 overflow-y-auto pr-1">
                                        <template x-for="slot in availableSlots" :key="slot.time">
                                            <button
                                                type="button"
                                                @click="selectedTime = slot.time"
                                                :class="selectedTime === slot.time ? 'border-brand bg-brand text-slate-950 font-black shadow-md scale-105' : 'border-slate-800 bg-slate-900 text-slate-200 hover:border-slate-700'"
                                                class="py-2.5 px-2 rounded-xl border text-xs font-semibold text-center transition cursor-pointer"
                                                x-text="slot.time"
                                            >
                                            </button>
                                        </template>
                                    </div>

                                    <div x-show="!loadingSlots && availableSlots.length === 0" class="p-5 rounded-xl bg-slate-900 border border-dashed border-slate-800 text-center text-xs text-slate-400">
                                        <span x-text="slotsMessage || ('😔 Nenhum horário livre para atender ' + totalDuration() + ' minutos nesta data. Escolha outro dia acima.')"></span>
                                    </div>
                                </div>

                                {{-- PASSO 4: DADOS DO CLIENTE --}}
                                <div class="space-y-3 pt-3 border-t border-slate-800">
                                    <label class="block text-xs font-bold text-slate-300">4. Seus Dados de Atendimento</label>
                                    <div>
                                        <input
                                            type="text"
                                            x-model="clientName"
                                            placeholder="Seu Nome Completo"
                                            class="w-full bg-slate-900 border border-slate-800 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-brand"
                                        />
                                    </div>
                                    <div>
                                        <input
                                            type="tel"
                                            x-model="clientPhone"
                                            placeholder="Seu WhatsApp com DDD (Ex: 85999999999)"
                                            class="w-full bg-slate-900 border border-slate-800 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-brand"
                                        />
                                    </div>
                                </div>

                                {{-- CAMPO HONEYPOT ANTI-SPAM (invisível para humanos) --}}
                                <div style="display:none; position:absolute; left:-9999px;">
                                    <input type="text" x-model="websiteUrl" name="website_url" tabindex="-1" autocomplete="off" />
                                </div>

                                {{-- CLOUDFLARE TURNSTILE (DESAFIO ANTI-BOT) --}}
                                @if(config('services.turnstile.site_key'))
                                    <div class="my-2 flex justify-center">
                                        <div class="cf-turnstile"
                                             data-sitekey="{{ config('services.turnstile.site_key') }}"
                                             data-action="booking"
                                             data-theme="dark"
                                             data-callback="onBookingTurnstileSuccess"
                                             data-expired-callback="onBookingTurnstileExpired"></div>
                                    </div>
                                @endif

                                {{-- BOTÃO FINAL DE CONFIRMAÇÃO --}}
                                <button
                                    type="button"
                                    @click="submitBooking()"
                                    :disabled="isSubmitting || !selectedTime || !clientName || !clientPhone"
                                    :class="isSubmitting || !selectedTime || !clientName || !clientPhone ? 'opacity-50 cursor-not-allowed bg-slate-800 text-slate-500' : 'bg-brand hover:brightness-110 text-slate-950 shadow-xl shadow-amber-500/20 cursor-pointer hover:scale-[1.01] active:scale-[0.99]'"
                                    class="w-full rounded-2xl font-black py-4 text-xs uppercase tracking-wider transition flex items-center justify-center gap-2"
                                >
                                    <span x-show="!isSubmitting">Confirmar e Garantir Horário</span>
                                    <span x-show="isSubmitting" x-cloak>Gravando Agendamento...</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- TELA 2: COMPROVANTE DE SUCESSO --}}
                <template x-if="confirmedData">
                    <div class="text-center py-6 max-w-lg mx-auto">
                        <div class="h-16 w-16 mx-auto rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-3xl mb-4">
                            ✓
                        </div>

                        <h3 class="text-2xl font-black text-white mb-1">Agendamento Garantido!</h3>
                        <p class="text-xs text-slate-400 mb-6">Seu horário foi reservado com sucesso no sistema.</p>

                        <div class="bg-slate-950 border border-slate-800 rounded-2xl p-5 text-left text-xs space-y-2.5 mb-6">
                            <div class="flex justify-between border-b border-slate-800/80 pb-2">
                                <span class="text-slate-400">Protocolo:</span>
                                <span class="font-bold text-brand" x-text="'#' + confirmedData.appointment.id"></span>
                            </div>
                            <div class="flex justify-between border-b border-slate-800/80 pb-2">
                                <span class="text-slate-400">Serviço(s):</span>
                                <span class="font-bold text-white text-right max-w-[260px]" x-text="confirmedData.appointment.services_summary"></span>
                            </div>
                            <div class="flex justify-between border-b border-slate-800/80 pb-2">
                                <span class="text-slate-400">Barbeiro:</span>
                                <span class="font-bold text-white" x-text="confirmedData.appointment.professional_name"></span>
                            </div>
                            <div class="flex justify-between border-b border-slate-800/80 pb-2">
                                <span class="text-slate-400">Data e Horário:</span>
                                <span class="font-black text-emerald-400" x-text="confirmedData.appointment.date + ' às ' + confirmedData.appointment.time"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Total a Pagar:</span>
                                <span class="font-bold text-brand" x-text="confirmedData.appointment.price"></span>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <template x-if="confirmedData.whatsapp_url">
                                <a
                                    :href="confirmedData.whatsapp_url"
                                    target="_blank"
                                    class="w-full rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-black py-4 text-xs uppercase tracking-wider transition shadow-lg flex items-center justify-center gap-2"
                                >
                                    <span>Enviar no WhatsApp da Barbearia</span>
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
                                    </svg>
                                </a>
                            </template>

                            <button
                                type="button"
                                @click="closeAndReset()"
                                class="w-full rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold py-3 text-xs transition cursor-pointer"
                            >
                                Novo Agendamento
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- FOOTER --}}
        <footer class="py-8 border-t border-slate-900 text-center text-xs text-slate-500 space-y-2">
            <p>
                Agendamento online por
                <a href="{{ url('/') }}" class="text-slate-300 hover:text-white font-bold transition">AuroBarber</a>
                &middot; Gestão de Barbearias
            </p>
            <p>
                <a
                    href="{{ route('trial.signup.show') }}"
                    class="inline-flex items-center gap-1.5 rounded-full border border-slate-800 bg-slate-900/70 px-3.5 py-1 text-[11px] font-semibold text-slate-400 hover:border-amber-500/40 hover:text-amber-300 transition"
                >
                    <span>Tem uma barbearia?</span>
                    <span class="text-amber-400 font-bold">Teste {{ config('services.saas_master.trial_days', 14) }} dias grátis →</span>
                </a>
            </p>
        </footer>
    </div>

    {{-- SCRIPT ALPINE JS COM SUPORTE A MÚLTIPLOS SERVIÇOS E SEGURANÇA TURNSTILE --}}
    <x-slot:scripts>
        <script>
            window.onBookingTurnstileSuccess = function(token) {
                window.dispatchEvent(new CustomEvent('turnstile-booking-success', { detail: token }));
            };
            window.onBookingTurnstileExpired = function() {
                window.dispatchEvent(new CustomEvent('turnstile-booking-expired'));
            };

            function bookingApp(barbershopSlug, initialServices = []) {
                return {
                    slug: barbershopSlug,
                    allServices: initialServices,
                    serviceSearch: '',
                    serviceCategory: 'all',
                    visibleLimit: 6,
                    bookingOpen: false,
                    selectedServices: [],
                    selectedBarber: 'any',
                    selectedDate: '',
                    selectedTime: '',
                    availableDates: [],
                    availableSlots: [],
                    loadingSlots: false,
                    slotsMessage: '',
                    clientName: '',
                    clientPhone: '',
                    websiteUrl: '',
                    turnstileToken: '{{ config('services.turnstile.site_key') ? '' : 'bypass' }}',
                    isSubmitting: false,
                    errorMessage: '',
                    confirmedData: null,

                    init() {
                        this.generateNextDates();
                        this.selectedDate = this.availableDates[0].date;

                        window.addEventListener('turnstile-booking-success', (e) => {
                            this.turnstileToken = e.detail;
                        });
                        window.addEventListener('turnstile-booking-expired', () => {
                            this.turnstileToken = '';
                        });
                    },

                    generateNextDates() {
                        const days = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
                        const months = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
                        const list = [];
                        const today = new Date();

                        for (let i = 0; i < 14; i++) {
                            const d = new Date(today);
                            d.setDate(today.getDate() + i);

                            const yyyy = d.getFullYear();
                            const mm = String(d.getMonth() + 1).padStart(2, '0');
                            const dd = String(d.getDate()).padStart(2, '0');
                            const dateStr = `${yyyy}-${mm}-${dd}`;

                            list.push({
                                date: dateStr,
                                dayName: i === 0 ? 'Hoje' : (i === 1 ? 'Amanhã' : days[d.getDay()]),
                                dayNum: dd,
                                month: months[d.getMonth()]
                            });
                        }
                        this.availableDates = list;
                    },

                    filteredServices() {
                        const term = (this.serviceSearch || '').trim().toLowerCase();
                        return this.allServices.filter((s) => {
                            const matchesCategory = this.serviceCategory === 'all' || s.category === this.serviceCategory;
                            if (!matchesCategory) return false;
                            if (!term) return true;
                            return (s.name || '').toLowerCase().includes(term)
                                || (s.description || '').toLowerCase().includes(term);
                        });
                    },

                    paginatedServices() {
                        return this.filteredServices().slice(0, this.visibleLimit);
                    },

                    remainingServicesCount() {
                        return Math.max(0, this.filteredServices().length - this.visibleLimit);
                    },

                    isServiceSelected(id) {
                        return this.selectedServices.some(s => s.id === id);
                    },

                    toggleService(service) {
                        const index = this.selectedServices.findIndex(s => s.id === service.id);
                        if (index > -1) {
                            this.selectedServices.splice(index, 1);
                        } else {
                            this.selectedServices.push(service);
                        }
                        if (this.bookingOpen) {
                            this.fetchAvailableSlots();
                        }
                    },

                    totalPrice() {
                        return this.selectedServices.reduce((acc, s) => acc + s.price, 0);
                    },

                    totalPriceFormatted() {
                        return 'R$ ' + this.totalPrice().toFixed(2).replace('.', ',');
                    },

                    totalDuration() {
                        return this.selectedServices.reduce((acc, s) => acc + s.duration, 0);
                    },

                    openModal() {
                        if (this.selectedServices.length === 0) return;
                        this.bookingOpen = true;
                        this.errorMessage = '';
                        this.fetchAvailableSlots();
                    },

                    setBarber(barber) {
                        this.selectedBarber = barber;
                        this.fetchAvailableSlots();
                    },

                    setDate(date) {
                        this.selectedDate = date;
                        this.fetchAvailableSlots();
                    },

                    async fetchAvailableSlots() {
                        if (!this.selectedDate || this.selectedServices.length === 0) return;
                        this.loadingSlots = true;
                        this.availableSlots = [];
                        this.slotsMessage = '';
                        this.selectedTime = '';

                        const serviceIds = this.selectedServices.map(s => s.id).join(',');
                        const barberParam = this.selectedBarber === 'any' ? '' : `&professional_id=${this.selectedBarber.id}`;
                        const url = `/${this.slug}/slots?date=${this.selectedDate}&service_ids=${serviceIds}${barberParam}`;

                        try {
                            const res = await fetch(url);
                            const data = await res.json();
                            this.availableSlots = data.slots || [];
                            if (this.availableSlots.length === 0) {
                                this.slotsMessage = data.message || 'Nenhum horário livre para atender a duração total dos serviços escolhidos.';
                            }
                        } catch (e) {
                            this.slotsMessage = 'Não foi possível carregar os horários. Verifique sua conexão.';
                        } finally {
                            this.loadingSlots = false;
                        }
                    },

                    async submitBooking() {
                        this.errorMessage = '';

                        @if(config('services.turnstile.site_key'))
                        if (!this.turnstileToken) {
                            const input = document.querySelector('[name="cf-turnstile-response"]');
                            if (input && input.value) {
                                this.turnstileToken = input.value;
                            }
                        }
                        if (!this.turnstileToken) {
                            this.errorMessage = 'Por favor, complete a verificação de segurança antes de confirmar.';
                            return;
                        }
                        @endif

                        this.isSubmitting = true;
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                        const payload = {
                            service_ids: this.selectedServices.map(s => s.id),
                            professional_id: this.selectedBarber === 'any' ? null : this.selectedBarber.id,
                            date: this.selectedDate,
                            time: this.selectedTime,
                            client_name: this.clientName,
                            client_phone: this.clientPhone,
                            website_url: this.websiteUrl,
                            turnstile_token: this.turnstileToken,
                        };

                        try {
                            const res = await fetch(`/${this.slug}/book`, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken || '',
                                },
                                body: JSON.stringify(payload),
                            });

                            const data = await res.json();

                            if (!res.ok) {
                                this.errorMessage = data.message || 'Erro ao realizar o agendamento. Escolha outro horário.';
                                if (window.turnstile && typeof window.turnstile.reset === 'function') {
                                    try { window.turnstile.reset(); } catch(e){}
                                    this.turnstileToken = '';
                                }
                                this.fetchAvailableSlots();
                                return;
                            }

                            this.confirmedData = data;
                        } catch (e) {
                            this.errorMessage = 'Falha na conexão com o servidor. Tente novamente.';
                        } finally {
                            this.isSubmitting = false;
                        }
                    },

                    closeAndReset() {
                        this.bookingOpen = false;
                        this.confirmedData = null;
                        this.selectedServices = [];
                        this.selectedTime = '';
                    }
                };
            }
        </script>
    </x-slot:scripts>
</x-layouts.barbershop>
