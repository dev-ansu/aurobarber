<x-filament-panels::page>
    @php
        $shop = $this->barbershop;
        $inactiveClients = $this->inactiveClients;
        $birthdays = $this->upcomingBirthdays;
        $isWhatsAppConnected = $shop?->isWhatsAppConnected() ?? false;
    @endphp

    <div x-data="{ activeTab: @entangle('activeTab') }" class="space-y-6">
        {{-- Navegação em Abas (Design System AuroBarber — Mobile-First deslizável) --}}
        <div class="auro-no-scrollbar -mx-1 flex items-center overflow-x-auto border-b border-gray-200 px-1 dark:border-gray-800 sm:mx-0 sm:px-0">
            <button
                type="button"
                x-on:click="activeTab = 'sumidos'"
                :class="activeTab === 'sumidos'
                    ? 'border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400'
                    : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                class="flex shrink-0 cursor-pointer items-center gap-1.5 whitespace-nowrap border-b-2 px-3.5 py-2.5 text-xs font-semibold transition sm:gap-2 sm:px-5 sm:py-3 sm:text-sm"
            >
                <x-filament::icon icon="heroicon-m-clock" class="h-4 w-4 sm:h-5 sm:w-5" />
                <span>Clientes Sumidos</span>
                <span class="rounded-full bg-warning-100 px-2 py-0.5 text-[11px] font-bold text-warning-700 dark:bg-warning-950 dark:text-warning-300">
                    {{ $inactiveClients->count() }}
                </span>
            </button>

            <button
                type="button"
                x-on:click="activeTab = 'aniversariantes'"
                :class="activeTab === 'aniversariantes'
                    ? 'border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400'
                    : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                class="flex shrink-0 cursor-pointer items-center gap-1.5 whitespace-nowrap border-b-2 px-3.5 py-2.5 text-xs font-semibold transition sm:gap-2 sm:px-5 sm:py-3 sm:text-sm"
            >
                <x-filament::icon icon="heroicon-m-cake" class="h-4 w-4 sm:h-5 sm:w-5" />
                <span>Aniversariantes (7d)</span>
                <span class="rounded-full bg-success-100 px-2 py-0.5 text-[11px] font-bold text-success-700 dark:bg-success-950 dark:text-success-300">
                    {{ $birthdays->count() }}
                </span>
            </button>
        </div>

        {{-- ABA 1: CLIENTES SUMIDOS --}}
        <div x-show="activeTab === 'sumidos'" class="space-y-4">
            <x-filament::section>
                <x-slot name="heading">Reativação de Clientes</x-slot>
                <x-slot name="description">
                    Traga de volta clientes que não cortam há bastante tempo enviando um convite direto no WhatsApp com o link de agendamento.
                </x-slot>

                <div class="mb-4 max-w-xs">
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Sem visita há pelo menos:</label>
                    <select
                        wire:model.live="inactiveDays"
                        class="fi-input block h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-base text-gray-900 dark:border-white/10 dark:bg-gray-900 dark:text-white sm:h-9 sm:rounded-lg sm:text-sm"
                    >
                        <option value="15">15 dias</option>
                        <option value="20">20 dias</option>
                        <option value="30">30 dias (Recomendado)</option>
                        <option value="45">45 dias</option>
                        <option value="60">60 dias</option>
                    </select>
                </div>

                @if ($inactiveClients->isEmpty())
                    <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                        Nenhum cliente sumido há mais de {{ $inactiveDays }} dias no momento.
                    </p>
                @else
                    <div class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($inactiveClients as $client)
                            @php
                                $daysAgo = $client->last_visit_at ? (int) $client->last_visit_at->diffInDays(now()) : 0;
                                $canOpenManualWhatsApp = $this->canViewSensitiveContacts() && filled($client->phone);
                            @endphp
                            <div class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">{{ $client->name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $this->maskPhone($client->phone) }}
                                        • Última visita há <strong>{{ $daysAgo }} dias</strong> ({{ $client->last_visit_at?->format('d/m/Y') }})
                                        • {{ $client->total_visits }} visita(s)
                                        @if ($client->last_retention_contact_at)
                                            • Contatado em {{ $client->last_retention_contact_at->format('d/m') }}
                                        @endif
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($isWhatsAppConnected)
                                        <x-filament::button
                                            type="button"
                                            size="xs"
                                            color="success"
                                            wire:click="sendRetentionWhatsApp({{ $client->id }}, 'reactivation')"
                                            icon="heroicon-m-paper-airplane"
                                        >
                                            Enviar no WhatsApp
                                        </x-filament::button>
                                    @endif

                                    @if ($canOpenManualWhatsApp)
                                        <x-filament::button
                                            type="button"
                                            wire:click="openManualWhatsApp({{ $client->id }}, 'reactivation')"
                                            size="xs"
                                            color="gray"
                                            outlined
                                            icon="heroicon-m-arrow-top-right-on-square"
                                        >
                                            Abrir WhatsApp
                                        </x-filament::button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        </div>

        {{-- ABA 2: ANIVERSARIANTES --}}
        <div x-show="activeTab === 'aniversariantes'" x-cloak class="space-y-4">
            <x-filament::section>
                <x-slot name="heading">Aniversariantes dos Próximos 7 Dias</x-slot>
                <x-slot name="description">
                    Fidelize seus clientes mandando os parabéns com o link para agendar um corte especial.
                </x-slot>

                @if ($birthdays->isEmpty())
                    <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                        Nenhum aniversariante nos próximos 7 dias.
                    </p>
                @else
                    <div class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($birthdays as $client)
                            @php
                                $isToday = $client->birth_date?->format('m-d') === now()->format('m-d');
                                $canOpenManualWhatsApp = $this->canViewSensitiveContacts() && filled($client->phone);
                            @endphp
                            <div class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-gray-900 dark:text-white">{{ $client->name }}</span>
                                        @if ($isToday)
                                            <x-filament::badge color="success">Aniversariante de Hoje!</x-filament::badge>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $this->maskPhone($client->phone) }}
                                        • Data: <strong>{{ $client->birth_date?->format('d/m') }}</strong>
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($isWhatsAppConnected)
                                        <x-filament::button
                                            type="button"
                                            size="xs"
                                            color="success"
                                            wire:click="sendRetentionWhatsApp({{ $client->id }}, 'birthday')"
                                            icon="heroicon-m-paper-airplane"
                                        >
                                            Parabenizar no WhatsApp
                                        </x-filament::button>
                                    @endif

                                    @if ($canOpenManualWhatsApp)
                                        <x-filament::button
                                            type="button"
                                            wire:click="openManualWhatsApp({{ $client->id }}, 'birthday')"
                                            size="xs"
                                            color="gray"
                                            outlined
                                            icon="heroicon-m-arrow-top-right-on-square"
                                        >
                                            Abrir WhatsApp
                                        </x-filament::button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
