@props([
    'data' => [],
])

@php
    $title = $data['title'] ?? 'Pronto para profissionalizar a gestão da sua barbearia?';
    $subtitle = $data['subtitle'] ?? 'Ative seu ambiente em menos de 3 minutos e teste agenda, caixa, WhatsApp e comissões sem cartão de crédito.';
    $buttonText = $data['button_text'] ?? 'Começar teste grátis agora';
    $secondaryButtonText = $data['secondary_button_text'] ?? 'Falar com um consultor';
    $secondaryButtonUrl = $data['secondary_button_url'] ?? null;
@endphp

<section class="py-20 sm:py-28 bg-zinc-950 relative overflow-hidden border-b border-white/[0.07]">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div
            x-data="abReveal(0)"
            :class="shown ? 'is-visible' : ''"
            class="ab-reveal rounded-2xl border border-amber-500/25 bg-zinc-900/70 p-8 sm:p-12 lg:p-14 relative overflow-hidden"
        >
            <div class="absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-transparent via-amber-400/80 to-transparent"></div>

            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-8">
                <div class="max-w-2xl space-y-3">
                    <h2 class="text-2xl sm:text-4xl font-extrabold text-white tracking-[-0.025em] leading-tight">
                        {!! nl2br(e($title)) !!}
                    </h2>
                    @if(!empty($subtitle))
                        <p class="text-sm sm:text-base text-zinc-400 leading-relaxed">
                            {!! nl2br(e($subtitle)) !!}
                        </p>
                    @endif
                </div>

                <div class="flex flex-col sm:flex-row lg:flex-col gap-3 shrink-0">
                    <a
                        href="{{ route('trial.signup.show') }}"
                        class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-zinc-950 font-bold text-sm tracking-tight transition-all shadow-lg shadow-amber-500/15 active:scale-[0.98] group whitespace-nowrap"
                    >
                        <span>{{ $buttonText }}</span>
                        <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <path d="M3.5 8h9m0 0-3.5-3.5M12.5 8 9 11.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>

                    @if(!empty($secondaryButtonUrl))
                        <a
                            href="{{ $secondaryButtonUrl }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl border border-white/12 hover:border-amber-400/50 bg-zinc-950/70 hover:bg-zinc-900 text-zinc-200 hover:text-white font-semibold text-sm transition-all active:scale-[0.98] whitespace-nowrap"
                        >
                            <span>{{ $secondaryButtonText }}</span>
                        </a>
                    @else
                        <button
                            type="button"
                            @click="leadModalOpen = true"
                            class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl border border-white/12 hover:border-amber-400/50 bg-zinc-950/70 hover:bg-zinc-900 text-zinc-200 hover:text-white font-semibold text-sm transition-all active:scale-[0.98] cursor-pointer whitespace-nowrap"
                        >
                            <span>{{ $secondaryButtonText }}</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
