@props([
    'data' => [],
    'plans' => collect(),
])

@php
    $badge = $data['section_badge'] ?? 'Planos transparentes';
    $title = $data['title'] ?? 'Escolha o plano ideal para o momento da sua barbearia';
    $subtitle = $data['subtitle'] ?? 'Todos os planos incluem página pública de agendamento, atalho PWA, cartão fidelidade e suporte direto.';
    $useDatabase = $data['use_database_plans'] ?? true;

    $saasPlans = $plans;
    if ($saasPlans->isEmpty() && !app()->runningUnitTests()) {
        try {
            $saasPlans = \App\Models\SaasPlan::query()->where('is_active', true)->orderBy('sort_order')->get();
        } catch (\Throwable) {
            $saasPlans = collect();
        }
    }
@endphp

<section id="planos" class="py-20 sm:py-28 bg-zinc-950 border-b border-white/[0.07]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div
            x-data="abReveal(0)"
            :class="shown ? 'is-visible' : ''"
            class="ab-reveal max-w-3xl mb-12 sm:mb-14"
        >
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
            <p class="mt-4 text-xs font-medium text-amber-400/90">
                Sem taxa por barbeiro adicional a partir do Plano Equipe — sem cobrança por corte ou Pix.
            </p>
        </div>

        @if($saasPlans->isNotEmpty())
            <div @class([
                'grid grid-cols-1 gap-5 items-stretch',
                'md:grid-cols-2 lg:grid-cols-4' => $saasPlans->count() >= 4,
                'md:grid-cols-3' => $saasPlans->count() < 4,
            ])>
                @foreach($saasPlans as $index => $plan)
                    @php
                        $isRecommended = (bool) $plan->is_featured || str_contains(mb_strtolower($plan->name), 'semestral');
                        $badgeText = $plan->badge ?: ($isRecommended ? 'Mais escolhido' : null);
                        $features = is_array($plan->features) ? $plan->features : [];
                    @endphp

                    <div
                        x-data="abReveal({{ ($index % 4) * 70 }})"
                        :class="shown ? 'is-visible' : ''"
                        @class([
                            'ab-reveal rounded-2xl p-6 sm:p-7 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 relative overflow-hidden',
                            'border border-amber-500/50 bg-zinc-900/90 shadow-2xl shadow-black/50' => $isRecommended,
                            'border border-white/[0.08] bg-zinc-900/45 hover:border-white/15' => !$isRecommended,
                        ])
                    >
                        @if($isRecommended)
                            <div class="absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-amber-600 via-amber-400 to-amber-600"></div>
                        @endif

                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <span @class([
                                    'text-[11px] font-semibold uppercase tracking-[0.12em]',
                                    'text-amber-400' => $isRecommended,
                                    'text-zinc-500' => !$isRecommended,
                                ])>
                                    {{ $badgeText ?: $plan->cycle_label }}
                                </span>
                            </div>

                            <h3 class="text-xl font-bold text-white">{{ $plan->name }}</h3>

                            <div class="flex items-baseline gap-1">
                                <span @class([
                                    'text-3xl font-extrabold font-mono tracking-tight',
                                    'text-amber-400' => $isRecommended,
                                    'text-white' => !$isRecommended,
                                ])>
                                    R$ {{ number_format((float) $plan->monthly_price, 2, ',', '.') }}
                                </span>
                                <span class="text-xs text-zinc-500">/mês</span>
                            </div>

                            @if(!empty($plan->description))
                                <p class="text-xs text-zinc-400 leading-relaxed">{{ $plan->description }}</p>
                            @endif

                            @if((int) $plan->billing_cycle_months > 1)
                                <div class="text-[11px] text-amber-400/85 font-medium">
                                    Cobrado R$ {{ number_format($plan->cycle_total, 2, ',', '.') }} a cada {{ $plan->billing_cycle_months }} meses
                                </div>
                            @endif

                            <ul class="space-y-2.5 text-xs text-zinc-300 pt-4 border-t border-white/[0.07]">
                                @if(!empty($plan->max_units))
                                    <li class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>Gestão de até <strong>{{ $plan->max_units }} {{ $plan->max_units === 1 ? 'unidade' : 'unidades' }}</strong></span>
                                    </li>
                                @endif

                                @forelse($features as $feature)
                                    <li class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @empty
                                    <li class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span><strong>Barbeiros & Cadeiras Ilimitados</strong></span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>Agendamentos Online Ilimitados</span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>Página White-Label + App PWA</span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>Comanda de Bar, Bebidas & Cosméticos</span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>Comissões + Recibo Jurídico</span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>Visão Restrita do Barbeiro no Celular</span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>Cartão Fidelidade Digital Automático</span>
                                    </li>
                                @endforelse
                            </ul>
                        </div>

                        <div class="mt-8 space-y-2">
                            <a
                                href="{{ route('trial.signup.show', ['plan' => $plan->id]) }}"
                                @class([
                                    'block w-full py-3 rounded-xl font-bold text-xs text-center transition-all active:scale-[0.98]',
                                    'bg-amber-500 hover:bg-amber-400 text-zinc-950 shadow-lg shadow-amber-500/15' => $isRecommended,
                                    'border border-white/12 hover:border-amber-400/50 bg-zinc-950/70 hover:bg-zinc-900 text-zinc-100 hover:text-amber-300' => !$isRecommended,
                                ])
                            >
                                Testar {{ $plan->name }} ({{ config('services.saas_master.trial_days', 14) }} dias grátis)
                            </a>
                            <button
                                type="button"
                                @click="selectedPlanName = '{{ $plan->name }} (R$ {{ number_format((float) $plan->monthly_price, 2, ',', '.') }}/mês)'; selectedPlanId = '{{ $plan->id }}'; leadModalOpen = true"
                                class="w-full py-1.5 text-[11px] font-medium text-zinc-500 hover:text-amber-400 transition-colors cursor-pointer"
                            >
                                Falar com consultor sobre este plano
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <p class="mt-8 text-xs text-zinc-500 max-w-3xl leading-relaxed">
                Todos os planos incluem {{ config('services.saas_master.trial_days', 14) }} dias de teste grátis sem cartão de crédito. Os descontos de ciclos estendidos são aplicados automaticamente conforme o plano selecionado.
            </p>
        @else
            <div class="text-center py-12 text-zinc-400">
                <p>Nenhum plano ativo cadastrado no momento.</p>
            </div>
        @endif
    </div>
</section>
