@props([
    'data' => [],
    'barbershops' => collect(),
])

@php
    $badge = $data['section_badge'] ?? 'Barbearias parceiras';
    $title = $data['title'] ?? 'Barbearias que operam com o AuroBarber';
    $subtitle = $data['subtitle'] ?? 'Conheça unidades ativas que usam o sistema na rotina de agenda, balcão e atendimento.';
    $showSearch = $data['show_search'] ?? true;

    $shops = $barbershops->reject(fn ($shop) => ($shop->slug ?? null) === 'demo');
    if ($shops->isEmpty() && !app()->runningUnitTests()) {
        try {
            $shops = \App\Models\Barbershop::query()
                ->where('is_active', true)
                ->whereNull('parent_id')
                ->whereNotNull('slug')
                ->where('slug', '!=', 'demo')
                ->with(['branches' => fn ($q) => $q->where('is_active', true)->whereNotNull('slug')->where('slug', '!=', 'demo')->orderBy('name')])
                ->orderBy('name')
                ->get();
        } catch (\Throwable) {
            $shops = collect();
        }
    } else {
        $matrizes = $shops->whereNull('parent_id');
        if ($matrizes->isNotEmpty()) {
            $shops = $matrizes;
        }
    }
@endphp

@if($shops->isNotEmpty())
    <section id="barbearias" class="py-20 sm:py-28 bg-zinc-900/40 border-b border-white/[0.07]" x-data="{ searchQuery: '' }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div
                x-data="abReveal(0)"
                :class="shown ? 'is-visible' : ''"
                class="ab-reveal flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10 sm:mb-12"
            >
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.16em] text-amber-400/90">
                        <span class="h-px w-6 bg-amber-400/80" aria-hidden="true"></span>
                        <span>{{ $badge }}</span>
                    </div>
                    <h2 class="text-2xl sm:text-4xl font-extrabold text-white mt-3 tracking-[-0.025em]">
                        {{ $title }}
                    </h2>
                    <p class="text-sm sm:text-base text-zinc-400 mt-3 leading-relaxed">
                        {{ $subtitle }}
                    </p>
                </div>

                @if($showSearch)
                    <div class="w-full lg:w-80 space-y-2 shrink-0">
                        <input
                            type="text"
                            x-model="searchQuery"
                            placeholder="Buscar barbearia ou cidade..."
                            class="w-full px-4 py-2.5 rounded-xl bg-zinc-950 border border-white/10 text-white placeholder-zinc-500 text-xs focus:outline-none focus:border-amber-500/70 transition-colors"
                        />
                        @if (Route::has('directory.index'))
                            <a href="{{ route('directory.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-amber-400/90 hover:text-amber-300 transition-colors">
                                <span>Ver diretório completo</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($shops as $index => $shop)
                    @php
                        $logoUrl = !empty($shop->logo_url)
                            ? (str_starts_with($shop->logo_url, 'http') ? $shop->logo_url : asset('storage/' . $shop->logo_url))
                            : null;
                        $initial = mb_strtoupper(mb_substr((string) $shop->name, 0, 1));
                    @endphp
                    <div
                        x-data="abReveal({{ ($index % 3) * 60 }})"
                        :class="shown ? 'is-visible' : ''"
                        x-show="!searchQuery || '{{ mb_strtolower($shop->name . ' ' . $shop->city) }}'.includes(searchQuery.toLowerCase())"
                        class="ab-reveal p-5 rounded-2xl bg-zinc-950/85 border border-white/[0.07] hover:border-amber-500/35 transition-all flex items-center justify-between gap-4 group"
                    >
                        <div class="flex items-center gap-3.5 min-w-0">
                            @if($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $shop->name }}" class="w-11 h-11 rounded-xl object-cover shrink-0 border border-white/10" loading="lazy">
                            @else
                                <div class="w-11 h-11 rounded-xl bg-amber-500/10 border border-amber-500/25 text-amber-400 flex items-center justify-center text-sm font-extrabold shrink-0">
                                    {{ $initial }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="text-sm font-bold text-white truncate group-hover:text-amber-300 transition-colors">{{ $shop->name }}</h3>
                                    @if($shop->branches && $shop->branches->isNotEmpty())
                                        <span class="text-[9px] font-semibold px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-300 border border-amber-500/25">
                                            {{ 1 + $shop->branches->count() }} un.
                                        </span>
                                    @endif
                                </div>
                                <span class="text-[11px] text-zinc-500 block truncate">
                                    {{ !empty($shop->city) ? $shop->city : 'Unidade ativa' }}
                                </span>
                            </div>
                        </div>

                        <a
                            href="{{ url('/' . $shop->slug) }}"
                            class="px-3 py-1.5 rounded-lg border border-white/10 bg-zinc-900 hover:bg-amber-500 hover:text-zinc-950 hover:border-amber-500 text-zinc-200 text-xs font-semibold transition-colors shrink-0 whitespace-nowrap"
                        >
                            Agendar
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
