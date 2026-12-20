@props([
    'data' => [],
])

@php
    $badge = $data['section_badge'] ?? 'Simulador financeiro';
    $title = $data['title'] ?? 'Quanto sua barbearia pode faturar a mais por ano?';
    $subtitle = $data['subtitle'] ?? 'Ajuste a média de atendimentos diários e o ticket médio para estimar o ganho com menos faltas, retorno de clientes e venda de produtos.';
    $defaultCuts = (int) ($data['default_cuts_day'] ?? 25);
    $defaultTicket = (int) ($data['default_ticket'] ?? 50);
@endphp

<section
    id="calculadora"
    class="py-20 sm:py-28 bg-zinc-900/40 border-b border-white/[0.07]"
    x-data="abRoiCalculator({{ $defaultCuts }}, {{ $defaultTicket }})"
>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div
            x-data="abReveal(0)"
            :class="shown ? 'is-visible' : ''"
            class="ab-reveal rounded-2xl border border-white/[0.08] bg-zinc-950 p-7 sm:p-11 shadow-2xl shadow-black/50 space-y-9 relative overflow-hidden"
        >
            <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-amber-500/50 to-transparent"></div>

            <div class="max-w-2xl space-y-2.5">
                <div class="inline-flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.16em] text-amber-400/90">
                    <span class="h-px w-6 bg-amber-400/80" aria-hidden="true"></span>
                    <span>{{ $badge }}</span>
                </div>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-white tracking-[-0.025em]">{{ $title }}</h2>
                <p class="text-xs sm:text-sm text-zinc-400 leading-relaxed">
                    {{ $subtitle }}
                </p>
            </div>

            {{-- Sliders Interativos --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="space-y-3 bg-zinc-900/70 p-5 rounded-xl border border-white/[0.07]">
                    <div class="flex items-center justify-between text-xs font-medium">
                        <span class="text-zinc-400">Atendimentos por dia</span>
                        <span class="text-lg font-extrabold text-amber-400 font-mono" x-text="cutsPerDay + ' cortes/dia'"></span>
                    </div>
                    <input
                        type="range"
                        min="5"
                        max="80"
                        step="1"
                        x-model.number="cutsPerDay"
                        aria-label="Atendimentos por dia"
                        class="w-full h-2 bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-amber-500"
                    />
                    <div class="flex justify-between text-[10px] text-zinc-500 font-mono">
                        <span>5/dia</span>
                        <span>25/dia</span>
                        <span>50/dia</span>
                        <span>80/dia</span>
                    </div>
                </div>

                <div class="space-y-3 bg-zinc-900/70 p-5 rounded-xl border border-white/[0.07]">
                    <div class="flex items-center justify-between text-xs font-medium">
                        <span class="text-zinc-400">Ticket médio atual</span>
                        <span class="text-lg font-extrabold text-white font-mono" x-text="'R$ ' + avgTicket"></span>
                    </div>
                    <input
                        type="range"
                        min="25"
                        max="120"
                        step="5"
                        x-model.number="avgTicket"
                        aria-label="Ticket médio atual"
                        class="w-full h-2 bg-zinc-800 rounded-lg appearance-none cursor-pointer accent-amber-500"
                    />
                    <div class="flex justify-between text-[10px] text-zinc-500 font-mono">
                        <span>R$ 25</span>
                        <span>R$ 50</span>
                        <span>R$ 85</span>
                        <span>R$ 120</span>
                    </div>
                </div>
            </div>

            {{-- Resultados Animados --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-white/[0.07] rounded-xl border border-white/[0.07] bg-zinc-900/40">
                <div class="p-5">
                    <span class="text-xs text-zinc-400 font-medium block">Tempo poupado no WhatsApp</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-white font-mono mt-1.5 tracking-tight" x-text="displayHours + 'h / mês'"></div>
                    <span class="text-[11px] text-zinc-500 mt-1 block">Com agendamento online automático</span>
                </div>

                <div class="p-5">
                    <span class="text-xs text-zinc-400 font-medium block">Receita extra estimada</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-amber-400 font-mono mt-1.5 tracking-tight" x-text="'+ R$ ' + formatBrl(displayMonthly) + ' / mês'"></div>
                    <span class="text-[11px] text-zinc-500 mt-1 block">Retorno de clientes + comanda de bar</span>
                </div>

                <div class="p-5">
                    <span class="text-xs text-zinc-400 font-medium block">Impacto anual estimado</span>
                    <div class="text-2xl sm:text-3xl font-extrabold text-amber-300 font-mono mt-1.5 tracking-tight" x-text="'+ R$ ' + formatBrl(displayAnnual) + ' / ano'"></div>
                    <span class="text-[11px] text-zinc-500 mt-1 block">Lucro retido sem taxa por corte</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pt-1">
                <p class="text-[11px] text-zinc-500">
                    Estimativa conservadora baseada em 26 dias úteis/mês e 16% de ganho combinado entre redução de faltas e produtos.
                </p>
                <button
                    type="button"
                    @click="leadModalOpen = true"
                    class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-zinc-950 font-bold text-xs transition-all active:scale-[0.98] cursor-pointer shrink-0 group"
                >
                    <span>Quero simular na minha barbearia</span>
                    <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover:translate-x-1" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M3.5 8h9m0 0-3.5-3.5M12.5 8 9 11.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</section>
