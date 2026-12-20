@props([
    'testimonials' => collect(),
])

@php
    $items = collect($testimonials)->values();
    $count = $items->count();
    $avgRating = $count > 0 ? round((float) $items->avg('rating'), 1) : null;
@endphp

@if ($count > 0)
    <section id="depoimentos" class="relative py-16 sm:py-24 border-t border-slate-800/80 bg-slate-950">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-amber-500/40 to-transparent"></div>

        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            {{-- Cabeçalho com nota média real --}}
            <div class="mx-auto max-w-2xl text-center">
                <div class="inline-flex items-center gap-2 rounded-full border border-amber-500/30 bg-amber-500/10 px-3.5 py-1 text-xs font-bold text-amber-300">
                    <span>★ {{ number_format((float) $avgRating, 1, ',', '.') }}/5</span>
                    <span class="text-amber-500/50">•</span>
                    <span>Avaliações reais de barbearias</span>
                </div>

                <h2 class="mt-4 text-2xl font-black tracking-tight text-white sm:text-4xl">
                    Quem usa o <span class="text-amber-400">AuroBarber</span> no dia a dia recomenda
                </h2>
                <p class="mt-3 text-sm text-slate-400 sm:text-base">
                    Feedback verificado de donos e equipes que gerenciam agenda, caixa e comissões pelo sistema.
                </p>
            </div>

            {{-- Grade responsiva de depoimentos --}}
            <div @class([
                'mt-10 grid gap-5',
                'grid-cols-1 max-w-xl mx-auto' => $count === 1,
                'grid-cols-1 md:grid-cols-2 max-w-4xl mx-auto' => $count === 2,
                'grid-cols-1 md:grid-cols-2 lg:grid-cols-3' => $count >= 3,
            ])>
                @foreach ($items as $item)
                    @php
                        $logoUrl = method_exists($item, 'resolvedLogoUrl') ? $item->resolvedLogoUrl() : null;
                        $displayName = trim((string) ($item->respondent_name ?: 'Cliente AuroBarber'));
                        $initials = mb_strtoupper(mb_substr($displayName, 0, 1));
                    @endphp
                    <article class="flex flex-col justify-between gap-4 rounded-3xl border border-slate-800/90 bg-slate-900/70 p-6 shadow-xl shadow-black/25 backdrop-blur">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-0.5 text-base text-amber-400" aria-label="Nota {{ $item->rating }} de 5">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <span class="{{ $s <= (int) $item->rating ? 'text-amber-400' : 'text-slate-700' }}">★</span>
                                    @endfor
                                </div>
                                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-500/25 bg-emerald-500/10 px-2.5 py-0.5 text-[10px] font-bold text-emerald-300">
                                    ✓ Cliente Verificado
                                </span>
                            </div>

                            @if (filled($item->comment))
                                <p class="text-sm leading-relaxed text-slate-200">
                                    “{{ $item->comment }}”
                                </p>
                            @endif
                        </div>

                        <div class="flex items-center gap-3 border-t border-slate-800/80 pt-4">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $item->barbershop_name ?: $displayName }}" class="h-10 w-10 shrink-0 rounded-xl border border-slate-700 object-cover" loading="lazy" />
                            @else
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-sm font-black text-amber-400 ring-1 ring-amber-500/30">
                                    {{ $initials }}
                                </div>
                            @endif

                            <div class="min-w-0">
                                <div class="truncate text-sm font-bold text-white">{{ $displayName }}</div>
                                <div class="truncate text-xs text-slate-400">
                                    {{ collect([$item->respondent_role, $item->barbershop_name, $item->city])->filter()->implode(' · ') }}
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
