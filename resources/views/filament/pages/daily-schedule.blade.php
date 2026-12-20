<x-filament-panels::page>
    @php
        $carbonDate = \Carbon\Carbon::parse($selectedDate)->locale('pt_BR');
        $dateFormatted = $carbonDate->translatedFormat('l, d \\d\\e F \\d\\e Y');
        $isToday = $selectedDate === now()->format('Y-m-d');
        $stats = $this->dayStats;
        $professionals = $this->professionals;
        $byBarber = $this->appointmentsByBarber;
        $isRestrictedBarber = auth()->user()?->isRestrictedBarber();

        // Faixa rápida de 7 dias (Ontem, Hoje e próximos 5 dias) para seleção 1-toque no mobile
        $quickDays = collect(range(-1, 5))->map(function (int $offset): array {
            $d = now()->copy()->addDays($offset)->locale('pt_BR');
            return [
                'iso' => $d->format('Y-m-d'),
                'weekday' => match ($offset) {
                    -1 => 'Ontem',
                    0 => 'Hoje',
                    1 => 'Amanhã',
                    default => ucfirst(rtrim($d->translatedFormat('D'), '.')),
                },
                'day' => $d->format('d'),
                'month' => ucfirst(rtrim($d->translatedFormat('M'), '.')),
            ];
        });
    @endphp

    <div x-data="{ selectedBarber: 'all' }" class="space-y-4 sm:space-y-6">
        <x-filament::section>
            <div class="flex flex-col gap-4 sm:gap-5">
                {{-- Controles de data + Novo encaixe --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-filament::icon-button
                            icon="heroicon-o-chevron-left"
                            color="gray"
                            label="Dia anterior"
                            wire:click="previousDay"
                        />
                        <x-filament::button
                            size="sm"
                            :color="$isToday ? 'warning' : 'gray'"
                            wire:click="setToday"
                        >
                            Hoje
                        </x-filament::button>
                        <x-filament::icon-button
                            icon="heroicon-o-chevron-right"
                            color="gray"
                            label="Próximo dia"
                            wire:click="nextDay"
                        />
                        <input
                            type="date"
                            wire:model.live="selectedDate"
                            aria-label="Selecionar data da agenda"
                            class="fi-input block h-9 rounded-lg border-gray-300 bg-white px-2.5 text-sm text-gray-950 shadow-sm outline-none transition duration-75 focus:border-primary-500 focus:ring-1 focus:ring-inset focus:ring-primary-500 disabled:text-gray-500 dark:border-white/10 dark:bg-white/5 dark:text-white dark:focus:border-primary-500"
                        />
                        <span class="hidden text-sm font-medium capitalize text-gray-600 dark:text-gray-300 sm:inline">{{ $dateFormatted }}</span>
                    </div>

                    <div class="hidden sm:block">
                        <x-filament::button
                            icon="heroicon-o-plus"
                            color="warning"
                            wire:click="mountAction('quickAppointment')"
                        >
                            Novo encaixe
                        </x-filament::button>
                    </div>
                </div>

                {{-- Faixa horizontal deslizável de dias (estilo App Nativo no mobile) --}}
                <div class="auro-no-scrollbar -mx-1 flex gap-2 overflow-x-auto px-1 pb-0.5 sm:hidden">
                    @foreach ($quickDays as $qd)
                        @php $isSelected = $selectedDate === $qd['iso']; @endphp
                        <button
                            type="button"
                            wire:click="$set('selectedDate', '{{ $qd['iso'] }}')"
                            data-haptic
                            @class([
                                'flex shrink-0 flex-col items-center justify-center rounded-2xl border px-3.5 py-2 text-center transition active:scale-95',
                                'border-primary-500 bg-primary-500 text-slate-950 shadow-sm shadow-primary-500/30' => $isSelected,
                                'border-gray-200 bg-gray-50 text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-200' => ! $isSelected,
                            ])
                        >
                            <span @class([
                                'text-[10px] font-bold uppercase tracking-wide',
                                'text-slate-900' => $isSelected,
                                'text-gray-500 dark:text-gray-400' => ! $isSelected,
                            ])>{{ $qd['weekday'] }}</span>
                            <span class="mt-0.5 text-base font-black leading-none">{{ $qd['day'] }}</span>
                            <span @class([
                                'mt-0.5 text-[10px] font-semibold',
                                'text-slate-900/80' => $isSelected,
                                'text-gray-400 dark:text-gray-500' => ! $isSelected,
                            ])>{{ $qd['month'] }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- KPIs compactos 2x2 no celular / 4 colunas no desktop --}}
                <div class="grid grid-cols-2 gap-2.5 border-t border-gray-200 pt-4 dark:border-white/10 sm:gap-3 md:grid-cols-4">
                    <div class="rounded-xl bg-gray-50 p-3 dark:bg-white/5 sm:p-4">
                        <p class="text-[11px] font-medium text-gray-500 dark:text-gray-400 sm:text-xs">Total agendado</p>
                        <p class="mt-0.5 text-lg font-bold text-gray-950 dark:text-white sm:mt-1 sm:text-xl">{{ $stats['total_count'] }} <span class="text-xs font-normal text-gray-500 sm:text-sm">clientes</span></p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3 dark:bg-white/5 sm:p-4">
                        <p class="text-[11px] font-medium text-gray-500 dark:text-gray-400 sm:text-xs">Em atendimento</p>
                        <p class="mt-0.5 text-lg font-bold text-warning-600 dark:text-warning-400 sm:mt-1 sm:text-xl">{{ $stats['in_progress_count'] }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3 dark:bg-white/5 sm:p-4">
                        <p class="text-[11px] font-medium text-gray-500 dark:text-gray-400 sm:text-xs">Concluídos</p>
                        <p class="mt-0.5 text-lg font-bold text-success-600 dark:text-success-400 sm:mt-1 sm:text-xl">{{ $stats['completed_count'] }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-3 dark:bg-white/5 sm:p-4">
                        <p class="text-[11px] font-medium text-gray-500 dark:text-gray-400 sm:text-xs">Previsto</p>
                        <p class="mt-0.5 text-lg font-bold text-gray-950 dark:text-white sm:mt-1 sm:text-xl">R$ {{ number_format($stats['total_revenue'], 2, ',', '.') }}</p>
                    </div>
                </div>
            </div>
        </x-filament::section>

        {{-- Chips de filtro rápido por barbeiro no mobile quando há múltiplos profissionais --}}
        @if (! $isRestrictedBarber && $professionals->count() > 1)
            <div class="auro-no-scrollbar -mx-1 flex items-center gap-2 overflow-x-auto px-1 pb-0.5 lg:hidden">
                <button
                    type="button"
                    data-haptic
                    @click="selectedBarber = 'all'"
                    :class="selectedBarber === 'all'
                        ? 'border-primary-500 bg-primary-500 text-slate-950 shadow-sm'
                        : 'border-gray-200 bg-white text-gray-700 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200'"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-bold transition active:scale-95"
                >
                    <span>Todos</span>
                    <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px] dark:bg-white/10">{{ $stats['total_count'] }}</span>
                </button>

                @foreach ($professionals as $pro)
                    @php $proCount = ($byBarber[$pro->id] ?? collect())->count(); @endphp
                    <button
                        type="button"
                        data-haptic
                        @click="selectedBarber = {{ $pro->id }}"
                        :class="selectedBarber === {{ $pro->id }}
                            ? 'border-primary-500 bg-primary-500 text-slate-950 shadow-sm'
                            : 'border-gray-200 bg-white text-gray-700 dark:border-white/10 dark:bg-gray-900 dark:text-gray-200'"
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-bold transition active:scale-95"
                    >
                        <span>{{ $pro->display_name }}</span>
                        <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px] dark:bg-white/10">{{ $proCount }}</span>
                    </button>
                @endforeach
            </div>
        @endif

        @if ($professionals->isEmpty())
            <x-filament::section>
                <div class="py-10 text-center">
                    <x-filament::icon icon="heroicon-o-calendar-days" class="mx-auto h-8 w-8 text-gray-400" />
                    <p class="mt-3 text-sm font-medium text-gray-600 dark:text-gray-300">
                        {{ $isRestrictedBarber ? 'Não foi encontrado um perfil profissional vinculado à sua conta.' : 'Nenhum barbeiro ativo cadastrado nesta unidade.' }}
                    </p>
                    @if (! $isRestrictedBarber)
                        <a
                            href="{{ filament()->getTenant()->panelUrl('professionals/create') }}"
                            class="mt-3 inline-block text-sm font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400"
                        >
                            Cadastrar primeiro barbeiro
                        </a>
                    @endif
                </div>
            </x-filament::section>
        @else
            <div @class([
                'grid items-start gap-4 sm:gap-5',
                'grid-cols-1' => $isRestrictedBarber,
                'grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4' => ! $isRestrictedBarber,
            ])>
                @foreach ($professionals as $pro)
                    @php
                        $appts = $byBarber[$pro->id] ?? collect();
                        $barberRevenue = $appts->whereNotIn('status', ['cancelled', 'no_show'])->sum('service_price');
                    @endphp

                    <div
                        x-show="selectedBarber === 'all' || selectedBarber === {{ $pro->id }} || window.innerWidth >= 1024"
                        class="min-w-0"
                    >
                        <x-filament::section>
                            <x-slot name="heading">{{ $pro->display_name }}</x-slot>
                            <x-slot name="description">
                                {{ $appts->count() }} atendimento(s) · R$ {{ number_format($barberRevenue, 2, ',', '.') }}
                            </x-slot>
                            <x-slot name="afterHeader">
                                <x-filament::icon-button
                                    icon="heroicon-o-plus"
                                    color="warning"
                                    label="Encaixar cliente para {{ $pro->display_name }}"
                                    wire:click="mountAction('quickAppointment', { professionalId: {{ $pro->id }} })"
                                />
                            </x-slot>

                            <div class="space-y-3">
                                @forelse ($appts as $appt)
                                    <article class="space-y-3 rounded-2xl border border-gray-200 bg-white p-3.5 shadow-sm dark:border-white/10 dark:bg-gray-950/40 sm:p-4">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex items-baseline gap-1.5">
                                                <span class="text-base font-bold tracking-tight text-gray-950 dark:text-white">{{ $appt->scheduled_at->format('H:i') }}</span>
                                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">até {{ $appt->ends_at->format('H:i') }}</span>
                                            </div>
                                            <x-filament::badge :color="$appt->status_color">
                                                {{ $appt->status_label }}
                                            </x-filament::badge>
                                        </div>

                                        <div class="flex items-center justify-between gap-3">
                                            <p class="truncate text-sm font-bold text-gray-800 dark:text-gray-100">{{ $appt->client_name }}</p>
                                            @if ($appt->client_phone)
                                                @if (app(\App\Services\SensitiveClientDataAccess::class)->canView())
                                                    @php
                                                        app(\App\Services\SensitiveClientDataAccess::class)->record($appt, ['client_phone']);
                                                        $cleanPhone = preg_replace('/\\D/', '', $appt->client_phone);
                                                        $phone55 = str_starts_with($cleanPhone, '55') ? $cleanPhone : '55' . $cleanPhone;
                                                    @endphp
                                                    <a
                                                        href="https://api.whatsapp.com/send?phone={{ $phone55 }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="inline-flex shrink-0 items-center rounded-lg bg-success-500/10 px-2.5 py-1 text-xs font-bold text-success-700 hover:bg-success-500/20 dark:text-success-400"
                                                        title="Conversar no WhatsApp"
                                                    >
                                                        WhatsApp
                                                    </a>
                                                @else
                                                    <span class="text-xs text-gray-500">{{ \App\Services\SensitiveClientData::maskPhone($appt->client_phone) }}</span>
                                                @endif
                                            @endif
                                        </div>

                                        <div class="flex items-center justify-between gap-3 border-t border-gray-100 pt-2.5 text-xs dark:border-white/10 sm:text-sm">
                                            <span class="truncate text-gray-500 dark:text-gray-400" title="{{ $appt->services_summary }}">{{ $appt->services_summary }}</span>
                                            <span class="shrink-0 font-bold text-gray-900 dark:text-gray-100">R$ {{ number_format($appt->service_price, 2, ',', '.') }}</span>
                                        </div>

                                        @if (! in_array($appt->status, ['completed', 'cancelled', 'no_show'], true))
                                            <div class="flex flex-wrap gap-2 border-t border-gray-100 pt-3 dark:border-white/10">
                                                @if ($appt->status !== 'in_progress')
                                                    <x-filament::button size="xs" color="info" wire:click="updateStatus({{ $appt->id }}, 'in_progress')">
                                                        Atender
                                                    </x-filament::button>
                                                @else
                                                    <x-filament::badge color="info">Em atendimento</x-filament::badge>
                                                @endif
                                                @php
                                                    $tabCount = count((array) ($appt->tab_product_ids ?? []));
                                                @endphp
                                                <x-filament::button size="xs" color="info" icon="heroicon-o-clipboard-document-list" wire:click="mountAction('manageTab', { appointmentId: {{ $appt->id }} })">
                                                    Comanda{{ $tabCount > 0 ? " ({$tabCount})" : '' }}
                                                </x-filament::button>
                                                <x-filament::button size="xs" color="success" icon="heroicon-o-check" wire:click="mountAction('completeAppointment', { appointmentId: {{ $appt->id }} })">
                                                    Concluir
                                                </x-filament::button>
                                                <x-filament::button size="xs" color="gray" wire:click="updateStatus({{ $appt->id }}, 'no_show')">
                                                    Faltou
                                                </x-filament::button>
                                                <x-filament::button size="xs" color="gray" outlined wire:click="mountAction('editAppointment', { appointmentId: {{ $appt->id }} })">
                                                    Editar / reagendar
                                                </x-filament::button>
                                                <x-filament::button size="xs" color="danger" outlined wire:click="mountAction('cancelAppointment', { appointmentId: {{ $appt->id }} })">
                                                    Cancelar
                                                </x-filament::button>
                                            </div>
                                        @endif
                                    </article>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-gray-300 px-4 py-8 text-center dark:border-white/15">
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Sem agendamentos para este barbeiro.</p>
                                        <x-filament::button
                                            class="mt-3"
                                            size="sm"
                                            color="warning"
                                            icon="heroicon-o-plus"
                                            wire:click="mountAction('quickAppointment', { professionalId: {{ $pro->id }} })"
                                        >
                                            Encaixar cliente
                                        </x-filament::button>
                                    </div>
                                @endforelse
                            </div>
                        </x-filament::section>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Botão Flutuante (FAB) Mobile para Novo Encaixe em 1 toque --}}
    <button
        type="button"
        wire:click="mountAction('quickAppointment')"
        data-haptic
        class="auro-mobile-fab fixed right-4 z-30 inline-flex items-center gap-2 rounded-full bg-gradient-to-br from-amber-400 to-amber-600 px-4 py-3 text-xs font-extrabold text-slate-950 shadow-xl shadow-amber-500/35 transition active:scale-95 sm:hidden"
        style="bottom: calc(5.1rem + env(safe-area-inset-bottom, 0px));"
        aria-label="Novo encaixe"
    >
        <x-filament::icon icon="heroicon-m-plus" class="h-4 w-4 shrink-0" />
        <span>Novo encaixe</span>
    </button>

    <x-filament-actions::modals />
</x-filament-panels::page>
