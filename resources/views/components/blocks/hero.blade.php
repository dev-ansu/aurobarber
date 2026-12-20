@props([
    'data' => [],
])

@php
    $trialDays = (int) config('services.saas_master.trial_days', 14);
    $hasDemoShop = false;
    try {
        $hasDemoShop = \App\Models\Barbershop::query()->where('slug', 'demo')->where('is_active', true)->exists();
    } catch (\Throwable) {
        $hasDemoShop = false;
    }

    $badge = $data['section_badge'] ?? 'Gestão e agendamento para barbearias';
    $title = $data['title'] ?? 'Agenda cheia no WhatsApp, caixa fechado e comissão pronta.';
    $subtitle = $data['subtitle'] ?? 'Link exclusivo para seu cliente agendar em 30 segundos sem baixar app, lembretes automáticos no WhatsApp da barbearia, clube mensal, PDV e comissões no celular.';
    $primaryCtaText = $data['primary_cta_text'] ?? "Começar teste grátis ({$trialDays} dias)";
    $secondaryCtaText = $hasDemoShop ? 'Testar agendamento demo' : ($data['secondary_cta_text'] ?? 'Ver o sistema por dentro');
    $secondaryCtaUrl = $hasDemoShop ? url('/demo') : ($data['secondary_cta_url'] ?? '#recursos');
    $previewImage = $data['preview_image'] ?? null;
    $metrics = $data['highlight_metrics'] ?? [
        ['value' => '30 seg', 'label' => 'Agendamento online sem senha'],
        ['value' => '0% Taxa', 'label' => '100% do Pix e caixa é seu'],
        ['value' => '3 min', 'label' => 'Link pronto na bio do Instagram'],
        ['value' => '100% PJ', 'label' => 'Recibo de comissão Salão Parceiro'],
    ];

    $resolvedHeroImage = null;
    if (! empty($previewImage)) {
        $resolvedHeroImage = str_starts_with($previewImage, 'http') || str_starts_with($previewImage, 'screenshots/')
            ? (str_starts_with($previewImage, 'http') ? $previewImage : asset($previewImage))
            : asset('storage/'.$previewImage);
    } elseif (file_exists(public_path('screenshots/daily_schedule.png'))) {
        $resolvedHeroImage = asset('screenshots/daily_schedule.png');
    }
@endphp

<section class="relative bg-zinc-950 hero-glow pt-12 pb-16 sm:pt-20 sm:pb-24 overflow-hidden border-b border-white/[0.07]">
    {{-- Grid arquitetural sutil no fundo --}}
    <div class="pointer-events-none absolute inset-0 ab-grid-pattern"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            {{-- Coluna Esquerda: Copy editorial alinhada à esquerda --}}
            <div
                x-data="abReveal(0)"
                :class="shown ? 'is-visible' : ''"
                class="ab-reveal lg:col-span-6 space-y-6 text-left"
            >
                @if(!empty($badge))
                    <div class="inline-flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.16em] text-amber-400/90">
                        <span class="h-px w-6 bg-amber-400/80" aria-hidden="true"></span>
                        <span>{{ $badge }}</span>
                    </div>
                @endif

                <h1 class="text-3xl sm:text-5xl lg:text-[3.25rem] font-extrabold text-white tracking-[-0.03em] leading-[1.08]">
                    {!! nl2br(e($title)) !!}
                </h1>

                @if(!empty($subtitle))
                    <p class="text-base sm:text-[17px] text-zinc-400 max-w-xl leading-relaxed font-normal">
                        {!! nl2br(e($subtitle)) !!}
                    </p>
                @endif

                {{-- CTAs Limpos (sem emojis) --}}
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2">
                    <a
                        href="{{ route('trial.signup.show') }}"
                        class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-zinc-950 font-bold text-sm tracking-tight transition-all shadow-lg shadow-amber-500/15 active:scale-[0.98] group"
                    >
                        <span>{{ $primaryCtaText }}</span>
                        <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <path d="M3.5 8h9m0 0-3.5-3.5M12.5 8 9 11.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>

                    @if($hasDemoShop)
                        <a
                            href="{{ $secondaryCtaUrl }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl border border-white/12 hover:border-amber-400/50 bg-zinc-900/80 hover:bg-zinc-900 text-zinc-200 hover:text-white font-semibold text-sm transition-all active:scale-[0.98]"
                        >
                            <span>{{ $secondaryCtaText }}</span>
                            <svg class="w-3.5 h-3.5 text-zinc-400" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                <path d="M6 3.5h6.5V10m0-6.5L5 11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                    @elseif(!empty($secondaryCtaUrl) && str_starts_with($secondaryCtaUrl, 'http'))
                        <a
                            href="{{ $secondaryCtaUrl }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl border border-white/12 hover:border-amber-400/50 bg-zinc-900/80 hover:bg-zinc-900 text-zinc-200 hover:text-white font-semibold text-sm transition-all active:scale-[0.98]"
                        >
                            <span>{{ $secondaryCtaText }}</span>
                        </a>
                    @else
                        <a
                            href="{{ $secondaryCtaUrl ?: '#recursos' }}"
                            class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl border border-white/12 hover:border-amber-400/50 bg-zinc-900/80 hover:bg-zinc-900 text-zinc-200 hover:text-white font-semibold text-sm transition-all active:scale-[0.98]"
                        >
                            <span>{{ $secondaryCtaText }}</span>
                        </a>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500 pt-1">
                    <span>Sem cartão de crédito</span>
                    <span class="text-zinc-700" aria-hidden="true">•</span>
                    <span>Pronto em 3 minutos</span>
                    <span class="text-zinc-700" aria-hidden="true">•</span>
                    <button type="button" @click="leadModalOpen = true" class="text-amber-400/90 hover:text-amber-300 font-medium transition-colors cursor-pointer">
                        Falar com um consultor
                    </button>
                </div>
            </div>

            {{-- Coluna Direita: Produto real acima da dobra (moldura arquitetural limpa) --}}
            @if($resolvedHeroImage)
                <div
                    x-data="{
                        lightboxOpen: false,
                        shown: false,
                        init() {
                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                                this.shown = true;
                                return;
                            }
                            window.setTimeout(() => { this.shown = true; }, 110);
                        }
                    }"
                    @keydown.escape.window="lightboxOpen = false"
                    :class="shown ? 'is-visible' : ''"
                    class="ab-reveal lg:col-span-6"
                >
                    <div class="relative rounded-2xl border border-white/10 bg-zinc-900/90 shadow-2xl shadow-black/70 overflow-hidden">
                        {{-- Hairline dourada sutil no topo --}}
                        <div class="h-px w-full bg-gradient-to-r from-transparent via-amber-400/60 to-transparent"></div>

                        {{-- Barra minimalista do app (sem bolinhas macOS genéricas) --}}
                        <div class="flex items-center justify-between gap-3 px-4 py-2.5 bg-zinc-950/90 border-b border-white/[0.06]">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 shrink-0"></span>
                                <span class="truncate text-[11px] font-mono text-zinc-400">
                                    suabarbearia.aurobarber.com.br/1
                                </span>
                            </div>

                            <button
                                type="button"
                                @click="lightboxOpen = true"
                                class="inline-flex items-center gap-1.5 rounded-md border border-white/10 bg-zinc-900 px-2.5 py-1 text-[11px] font-medium text-zinc-300 hover:text-amber-300 hover:border-amber-500/40 transition-colors cursor-pointer shrink-0"
                            >
                                <svg class="w-3 h-3" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                    <path d="M10 2.5h3.5V6M6 13.5H2.5V10M13.5 2.5 9.25 6.75M2.5 13.5l4.25-4.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>Ampliar</span>
                            </button>
                        </div>

                        <button
                            type="button"
                            @click="lightboxOpen = true"
                            class="block w-full bg-zinc-950 cursor-zoom-in group relative overflow-hidden"
                            aria-label="Ampliar tela real do AuroBarber"
                        >
                            <img
                                src="{{ $resolvedHeroImage }}"
                                alt="Tela real do sistema AuroBarber — Agenda Diária"
                                class="w-full h-auto object-cover transition-transform duration-500 ease-out group-hover:scale-[1.015]"
                                loading="eager"
                            >
                        </button>
                    </div>

                    {{-- Lightbox Tela Cheia --}}
                    <template x-teleport="body">
                        <div
                            x-show="lightboxOpen"
                            x-cloak
                            x-transition.opacity.duration.200ms
                            @click.self="lightboxOpen = false"
                            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 p-3 sm:p-6 backdrop-blur-sm"
                        >
                            <div class="relative max-w-6xl w-full">
                                <button
                                    type="button"
                                    @click="lightboxOpen = false"
                                    class="absolute -top-11 right-0 inline-flex items-center gap-1.5 rounded-lg bg-zinc-900/90 border border-white/15 px-3.5 py-1.5 text-xs font-semibold text-white hover:border-amber-500 transition-colors cursor-pointer"
                                >
                                    <span>Fechar (ESC)</span>
                                </button>
                                <img
                                    src="{{ $resolvedHeroImage }}"
                                    alt="Tela real do sistema AuroBarber ampliada"
                                    class="w-full max-h-[85vh] object-contain rounded-xl border border-white/10 shadow-2xl bg-zinc-950"
                                >
                            </div>
                        </div>
                    </template>
                </div>
            @endif
        </div>

        {{-- Faixa de Métricas com Contadores Animados (Alpine.js) e divisórias limpas --}}
        @if(!empty($metrics))
            <div
                x-data="abReveal(140)"
                :class="shown ? 'is-visible' : ''"
                class="ab-reveal mt-14 sm:mt-16 pt-8 border-t border-white/[0.08]"
            >
                <dl class="grid grid-cols-2 lg:grid-cols-4 gap-y-6 sm:gap-y-0 sm:divide-x divide-white/[0.08]">
                    @foreach($metrics as $metric)
                        @php $metricVal = (string) ($metric['value'] ?? ''); @endphp
                        <div class="sm:px-6 first:sm:pl-0 last:sm:pr-0">
                            <dt
                                x-data="abCounter(@js($metricVal))"
                                x-text="display"
                                class="text-xl sm:text-2xl font-extrabold text-amber-400 font-mono tracking-tight"
                            >{{ $metricVal }}</dt>
                            <dd class="text-xs text-zinc-400 font-medium mt-1 leading-snug">
                                {{ $metric['label'] ?? '' }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        @endif
    </div>
</section>
