<x-filament-panels::page>
    @php
        $shop = $this->barbershop;
        $plans = $this->plans;
        $subscriptions = $this->subscriptions;
        $clients = $this->clients;
        $services = $this->services;

        $activeSubscriptions = $subscriptions->filter(fn ($sub) => $sub->isCurrentlyActive());
        $mrr = $activeSubscriptions->sum(fn ($sub) => (float) ($sub->plan?->monthly_price ?? 0));
        $expiringSoon = $activeSubscriptions->filter(fn ($sub) => $sub->expires_at && $sub->expires_at->lte(now()->addDays(7)))->count();
    @endphp

    <div x-data="{ activeTab: @entangle('activeTab') }" class="space-y-6">
        @if (! $this->canUseClub)
            <div class="rounded-2xl border border-amber-500/40 bg-amber-500/10 p-5 text-sm text-amber-200 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-bold text-amber-100">Clube de Assinatura disponível a partir do Plano Equipe</p>
                    <p class="text-xs text-amber-200/80 mt-1">
                        Sua unidade está no Plano Solo. Faça upgrade para o Plano Equipe, Semestral Pro ou Anual VIP para criar planos recorrentes de corte/barba e aumentar sua receita previsível.
                    </p>
                </div>
                @if ($shop)
                    <a
                        href="{{ $shop->panelUrl('planos-de-licenciamento') }}"
                        class="inline-flex shrink-0 items-center justify-center rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-slate-950 hover:bg-amber-400 transition"
                    >
                        Ver Planos de Upgrade →
                    </a>
                @endif
            </div>
        @endif

        {{-- Navegação em Abas (Design System AuroBarber — Mobile-First deslizável) --}}
        <div class="auro-no-scrollbar -mx-1 flex items-center overflow-x-auto border-b border-gray-200 px-1 dark:border-gray-800 sm:mx-0 sm:px-0">
            <button
                type="button"
                x-on:click="activeTab = 'assinantes'"
                :class="activeTab === 'assinantes'
                    ? 'border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400'
                    : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                class="flex shrink-0 cursor-pointer items-center gap-1.5 whitespace-nowrap border-b-2 px-3.5 py-2.5 text-xs font-semibold transition sm:gap-2 sm:px-5 sm:py-3 sm:text-sm"
            >
                <x-filament::icon icon="heroicon-m-users" class="h-4 w-4 sm:h-5 sm:w-5" />
                <span>Assinantes</span>
                <span class="rounded-full bg-primary-100 px-2 py-0.5 text-[11px] font-bold text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                    {{ $activeSubscriptions->count() }}
                </span>
            </button>

            <button
                type="button"
                x-on:click="activeTab = 'novo_assinante'"
                :class="activeTab === 'novo_assinante'
                    ? 'border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400'
                    : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                class="flex shrink-0 cursor-pointer items-center gap-1.5 whitespace-nowrap border-b-2 px-3.5 py-2.5 text-xs font-semibold transition sm:gap-2 sm:px-5 sm:py-3 sm:text-sm"
            >
                <x-filament::icon icon="heroicon-m-user-plus" class="h-4 w-4 sm:h-5 sm:w-5" />
                <span>Novo Assinante</span>
            </button>

            <button
                type="button"
                x-on:click="activeTab = 'planos'"
                :class="activeTab === 'planos'
                    ? 'border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400'
                    : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                class="flex shrink-0 cursor-pointer items-center gap-1.5 whitespace-nowrap border-b-2 px-3.5 py-2.5 text-xs font-semibold transition sm:gap-2 sm:px-5 sm:py-3 sm:text-sm"
            >
                <x-filament::icon icon="heroicon-m-sparkles" class="h-4 w-4 sm:h-5 sm:w-5" />
                <span>Planos ({{ $plans->count() }})</span>
            </button>
        </div>

        {{-- ABA 1: ASSINANTES --}}
        <div x-show="activeTab === 'assinantes'" class="space-y-4 sm:space-y-6">
            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-4">
                <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                    <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Ativos</p>
                    <p class="mt-1 text-xl font-black text-gray-950 dark:text-white sm:text-2xl">{{ $activeSubscriptions->count() }}</p>
                </div>
                <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                    <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Receita Mensal</p>
                    <p class="mt-1 text-xl font-black text-emerald-600 dark:text-emerald-400 sm:text-2xl">R$ {{ number_format($mrr, 2, ',', '.') }}</p>
                </div>
                <div class="col-span-2 rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:col-span-1 sm:p-5">
                    <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Vencendo em 7 dias</p>
                    <p class="mt-1 text-xl font-black text-amber-600 dark:text-amber-400 sm:text-2xl">{{ $expiringSoon }}</p>
                </div>
            </div>

            <x-filament::section>
                <x-slot name="heading">Clientes no Clube</x-slot>
                <x-slot name="description">
                    Clientes com assinatura ativa têm o valor do serviço zerado automaticamente no checkout, mantendo a comissão do barbeiro.
                </x-slot>

                @if ($subscriptions->isEmpty())
                    <div class="py-8 text-center text-sm text-gray-500 dark:text-gray-400 space-y-3">
                        <p>Nenhum cliente vinculado ao Clube de Assinatura ainda.</p>
                        <div class="flex justify-center gap-2">
                            <x-filament::button type="button" x-on:click="activeTab = 'planos'" color="gray" outlined>
                                1. Criar Plano do Clube
                            </x-filament::button>
                            <x-filament::button type="button" x-on:click="activeTab = 'novo_assinante'" color="primary">
                                2. Vincular Assinante
                            </x-filament::button>
                        </div>
                    </div>
                @else
                    <div class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($subscriptions as $sub)
                            @php
                                $activeNow = $sub->isCurrentlyActive();
                                $expired = $sub->status === 'active' && ! $activeNow;
                            @endphp
                            <div class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-gray-900 dark:text-white">
                                            {{ $sub->client?->name ?? 'Cliente removido' }}
                                        </span>
                                        @if ($activeNow)
                                            <x-filament::badge color="success">Ativo</x-filament::badge>
                                        @elseif ($expired)
                                            <x-filament::badge color="warning">Vencido</x-filament::badge>
                                        @else
                                            <x-filament::badge color="gray">Cancelado</x-filament::badge>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        <strong>{{ $sub->plan?->name }}</strong>
                                        • R$ {{ number_format((float) ($sub->plan?->monthly_price ?? 0), 2, ',', '.') }}
                                        • Vence em <strong>{{ $sub->expires_at?->format('d/m/Y') }}</strong>
                                        @if ($sub->plan?->monthly_limit)
                                            • Usos no ciclo: {{ $sub->usedVisitsInCurrentCycle() }}/{{ $sub->plan->monthly_limit }}
                                        @endif
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <x-filament::button
                                        type="button"
                                        size="xs"
                                        color="success"
                                        wire:click="renewSubscription({{ $sub->id }})"
                                        icon="heroicon-m-arrow-path"
                                    >
                                        Renovar (+{{ $sub->plan?->billing_cycle_days ?: 30 }}d)
                                    </x-filament::button>

                                    @if ($shop?->isWhatsAppConnected())
                                        <x-filament::button
                                            type="button"
                                            size="xs"
                                            color="info"
                                            outlined
                                            wire:click="sendRenewalReminder({{ $sub->id }})"
                                            icon="heroicon-m-chat-bubble-left-right"
                                        >
                                            Avisar WhatsApp
                                        </x-filament::button>
                                    @endif

                                    @if ($sub->status !== 'cancelled')
                                        <x-filament::button
                                            type="button"
                                            size="xs"
                                            color="danger"
                                            outlined
                                            wire:click="cancelSubscription({{ $sub->id }})"
                                            wire:confirm="Cancelar a assinatura deste cliente?"
                                        >
                                            Cancelar
                                        </x-filament::button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        </div>

        {{-- ABA 2: NOVO ASSINANTE --}}
        <div x-show="activeTab === 'novo_assinante'" x-cloak>
            <x-filament::section>
                <x-slot name="heading">Vincular Cliente ao Clube</x-slot>
                <x-slot name="description">
                    Selecione um cliente da barbearia e o plano contratado. O valor pode ser lançado automaticamente no caixa do dia.
                </x-slot>

                <form wire:submit="createSubscription" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Cliente</label>
                        <select
                            wire:model="selectedClientId"
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-gray-900 dark:text-white"
                            required
                        >
                            <option value="">Selecione um cliente...</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->name }}</option>
                            @endforeach
                        </select>
                        @error('selectedClientId') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Plano do Clube</label>
                        <select
                            wire:model="selectedPlanId"
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-gray-900 dark:text-white"
                            required
                        >
                            <option value="">Selecione um plano...</option>
                            @foreach ($plans->where('is_active', true) as $plan)
                                <option value="{{ $plan->id }}">
                                    {{ $plan->name }} — R$ {{ number_format((float) $plan->monthly_price, 2, ',', '.') }} ({{ $plan->limit_label }})
                                </option>
                            @endforeach
                        </select>
                        @error('selectedPlanId') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Forma de Pagamento</label>
                        <select
                            wire:model="subscriptionPaymentMethod"
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-gray-900 dark:text-white"
                        >
                            <option value="pix">Pix</option>
                            <option value="card">Cartão</option>
                            <option value="cash">Dinheiro</option>
                        </select>
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                        <input type="checkbox" wire:model="registerCashInflow" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" />
                        <span>Lançar entrada da mensalidade no Caixa de hoje automaticamente</span>
                    </label>

                    <div class="flex justify-end pt-2">
                        <x-filament::button type="submit" icon="heroicon-m-check">
                            Ativar Assinatura
                        </x-filament::button>
                    </div>
                </form>
            </x-filament::section>
        </div>

        {{-- ABA 3: PLANOS DO CLUBE --}}
        <div x-show="activeTab === 'planos'" x-cloak class="space-y-6">
            <x-filament::section>
                <x-slot name="heading">Criar Novo Plano do Clube</x-slot>
                <x-slot name="description">
                    Ex.: "Plano Corte Ilimitado" (R$ 99,90/mês) ou "Plano Corte + Barba" (R$ 159,90/mês).
                </x-slot>

                <form wire:submit="createPlan" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nome do Plano</label>
                        <input
                            type="text"
                            wire:model="planName"
                            placeholder="Ex: Clube Corte Ilimitado"
                            required
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                        />
                        @error('planName') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Valor Mensal (R$)</label>
                        <input
                            type="number"
                            step="0.01"
                            wire:model="planMonthlyPrice"
                            placeholder="99.90"
                            required
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                        />
                        @error('planMonthlyPrice') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ciclo (em dias)</label>
                        <input
                            type="number"
                            wire:model="planCycleDays"
                            min="7"
                            max="365"
                            required
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Limite de atendimentos por ciclo (opcional)</label>
                        <input
                            type="number"
                            wire:model="planMonthlyLimit"
                            min="1"
                            placeholder="Deixe vazio para ilimitado"
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                        />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Base de cálculo para comissão do barbeiro por atendimento (opcional)</label>
                        <input
                            type="number"
                            step="0.01"
                            wire:model="planCommissionValue"
                            placeholder="Se vazio, usa o preço normal do serviço"
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                        />
                    </div>

                    @if ($services->isNotEmpty())
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Serviços inclusos (deixe desmarcado para cobrir todos)</label>
                            <div class="space-y-2 rounded-lg border border-gray-200 p-3 dark:border-white/10">
                                @foreach ($services as $srv)
                                    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                                        <input type="checkbox" value="{{ $srv->id }}" wire:model="planIncludedServiceIds" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" />
                                        <span>{{ $srv->name }} (R$ {{ number_format((float) $srv->price, 2, ',', '.') }})</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Descrição (opcional)</label>
                        <textarea
                            wire:model="planDescription"
                            rows="2"
                            placeholder="Ex: Corte quantas vezes quiser durante o mês."
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                        ></textarea>
                    </div>

                    <div class="flex justify-end pt-2">
                        <x-filament::button type="submit" icon="heroicon-m-plus">
                            Criar Plano
                        </x-filament::button>
                    </div>
                </form>
            </x-filament::section>

            @if ($plans->isNotEmpty())
                <x-filament::section>
                    <x-slot name="heading">Planos Cadastrados</x-slot>
                    <div class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($plans as $plan)
                            <div class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-gray-900 dark:text-white">{{ $plan->name }}</span>
                                        <x-filament::badge :color="$plan->is_active ? 'success' : 'gray'">
                                            {{ $plan->is_active ? 'Ativo' : 'Pausado' }}
                                        </x-filament::badge>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        R$ {{ number_format((float) $plan->monthly_price, 2, ',', '.') }} / {{ $plan->billing_cycle_days }} dias • {{ $plan->limit_label }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-filament::button type="button" size="xs" color="gray" outlined wire:click="togglePlanStatus({{ $plan->id }})">
                                        {{ $plan->is_active ? 'Pausar' : 'Reativar' }}
                                    </x-filament::button>
                                    <x-filament::button
                                        type="button"
                                        size="xs"
                                        color="danger"
                                        outlined
                                        icon="heroicon-m-trash"
                                        wire:click="deletePlan({{ $plan->id }})"
                                        wire:confirm="Tem certeza que deseja excluir o plano '{{ $plan->name }}'?"
                                    >
                                        Excluir
                                    </x-filament::button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endif
        </div>
    </div>
</x-filament-panels::page>
