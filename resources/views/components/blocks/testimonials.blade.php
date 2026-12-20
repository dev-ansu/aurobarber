@props([
    'data' => [],
    'testimonials' => collect(),
])

@php
    $items = collect($testimonials)->values();
    $count = $items->count();
    $avgRating = $count > 0 ? round((float) $items->avg('rating'), 1) : null;
    $badge = $data['section_badge'] ?? 'Avaliações verificadas';
    $title = $data['title'] ?? 'Quem usa o AuroBarber no dia a dia recomenda';
    $subtitle = $data['subtitle'] ?? 'Feedback verificado de donos e equipes que gerenciam agenda, caixa e comissões pelo celular.';
@endphp

@if ($count > 0)
    <section id="depoimentos" class="relative py-20 sm:py-28 border-b border-white/[0.07] bg-zinc-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            {{-- Cabeçalho com nota média real animada --}}
            <div
                x-data="abReveal(0)"
                :class="shown ? 'is-visible' : ''"
                class="ab-reveal flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12"
            >
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.16em] text-amber-400/90">
                        <span class="h-px w-6 bg-amber-400/80" aria-hidden="true"></span>
                        <span>{{ $badge }}</span>
                    </div>

                    <h2 class="mt-3 text-2xl sm:text-4xl font-extrabold tracking-[-0.025em] text-white">
                        {{ $title }}
                    </h2>
                    <p class="mt-3 text-sm sm:text-base text-zinc-400 leading-relaxed">
                        {{ $subtitle }}
                    </p>
                </div>

                @if ($avgRating !== null)
                    <div class="flex items-center gap-3 rounded-xl border border-white/[0.08] bg-zinc-900/70 px-4 py-3 shrink-0">
                        <div class="text-2xl font-extrabold font-mono text-amber-400" x-data="abCounter(@js(number_format((float) $avgRating, 1, ',', '.')))" x-text="display">
                            {{ number_format((float) $avgRating, 1, ',', '.') }}
                        </div>
                        <div class="border-l border-white/10 pl-3">
                            <div class="flex items-center gap-0.5 text-xs text-amber-400" aria-label="Média {{ number_format((float) $avgRating, 1, ',', '.') }} de 5">
                                @for ($s = 1; $s <= 5; $s++)
                                    <span>★</span>
                                @endfor
                            </div>
                            <div class="text-[11px] text-zinc-400 mt-0.5">
                                {{ $count }} {{ $count === 1 ? 'avaliação real' : 'avaliações reais' }}
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Grade responsiva de depoimentos --}}
            <div @class([
                'grid gap-5',
                'grid-cols-1 max-w-2xl' => $count === 1,
                'grid-cols-1 md:grid-cols-2' => $count === 2,
                'grid-cols-1 md:grid-cols-2 lg:grid-cols-3' => $count >= 3,
            ])>
                @foreach ($items as $index => $item)
                    @php
                        $logoUrl = method_exists($item, 'resolvedLogoUrl') ? $item->resolvedLogoUrl() : null;
                        $displayName = trim((string) ($item->respondent_name ?: 'Cliente AuroBarber'));
                        $initials = mb_strtoupper(mb_substr($displayName, 0, 1));
                    @endphp
                    <article
                        x-data="abReveal({{ ($index % 3) * 70 }})"
                        :class="shown ? 'is-visible' : ''"
                        class="ab-reveal flex flex-col justify-between gap-5 rounded-2xl border border-white/[0.08] bg-zinc-900/60 p-6 hover:border-amber-500/30 transition-colors"
                    >
                        <div class="space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-0.5 text-sm text-amber-400" aria-label="Nota {{ $item->rating }} de 5">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <span class="{{ $s <= (int) $item->rating ? 'text-amber-400' : 'text-zinc-700' }}">★</span>
                                    @endfor
                                </div>
                                <span class="text-[10px] font-semibold uppercase tracking-[0.12em] text-zinc-500">
                                    Cliente Verificado
                                </span>
                            </div>

                            @if (filled($item->comment))
                                <p class="text-sm leading-relaxed text-zinc-200">
                                    “{{ $item->comment }}”
                                </p>
                            @endif
                        </div>

                        <div class="flex items-center gap-3 border-t border-white/[0.06] pt-4">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $item->barbershop_name ?: $displayName }}" class="h-10 w-10 shrink-0 rounded-xl border border-white/10 object-cover" loading="lazy" />
                            @else
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/10 text-sm font-extrabold text-amber-400 border border-amber-500/25">
                                    {{ $initials }}
                                </div>
                            @endif

                            <div class="min-w-0">
                                <div class="truncate text-sm font-bold text-white">{{ $displayName }}</div>
                                <div class="truncate text-xs text-zinc-400">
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
