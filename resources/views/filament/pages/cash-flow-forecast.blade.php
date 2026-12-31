<x-filament-panels::page>
    <div class="space-y-4 sm:space-y-6">
        <x-filament::section>
            <div class="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-base font-bold text-gray-950 dark:text-white">Projeção do caixa</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 sm:text-sm">
                        Agendamentos previstos versus contas pendentes com vencimento no período.
                    </p>
                </div>
                <div class="auro-no-scrollbar -mx-1 flex items-center gap-1.5 overflow-x-auto px-1 pb-0.5 sm:mx-0 sm:flex-wrap">
                    @foreach ([
                        'next_15_days' => '15 dias',
                        'next_30_days' => '30 dias',
                        'next_60_days' => '60 dias',
                        'next_90_days' => '90 dias',
                        'this_month' => 'Este mês',
                        'next_month' => 'Próximo mês',
                    ] as $period => $label)
                        <x-filament::button size="xs" color="gray" class="shrink-0" wire:click="setQuickPeriod('{{ $period }}')">
                            {{ $label }}
                        </x-filament::button>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="grid grid-cols-2 gap-2 sm:flex sm:items-end sm:gap-3">
                    <label class="text-xs sm:text-sm">
                        <span class="mb-1 block font-medium text-gray-700 dark:text-gray-300">De</span>
                        <input
                            type="date"
                            wire:model="periodStart"
                            class="block h-10 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-base text-gray-950 shadow-sm outline-none transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-white/5 dark:text-white sm:h-9 sm:rounded-lg sm:px-3 sm:text-sm"
                        />
                    </label>
                    <label class="text-xs sm:text-sm">
                        <span class="mb-1 block font-medium text-gray-700 dark:text-gray-300">Até</span>
                        <input
                            type="date"
                            wire:model="periodEnd"
                            class="block h-10 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-base text-gray-950 shadow-sm outline-none transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-white/5 dark:text-white sm:h-9 sm:rounded-lg sm:px-3 sm:text-sm"
                        />
                    </label>
                </div>
                <x-filament::button wire:click="loadReport" class="w-full justify-center sm:w-auto">Atualizar projeção</x-filament::button>
                @if ($generatedAt)
                    <span class="text-xs text-gray-500 dark:text-gray-400">Atualizado em {{ $generatedAt }}</span>
                @endif
            </div>
        </x-filament::section>

        @if ($report)
            @php
                $money = fn ($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');
            @endphp

            <section class="grid grid-cols-2 gap-2.5 sm:gap-4 xl:grid-cols-5">
                <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                    <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Saldo acumulado</p>
                    <p class="mt-1 text-lg font-black text-gray-950 dark:text-white sm:mt-2 sm:text-xl">{{ $money($report['current_liquid_balance']) }}</p>
                </div>
                <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                    <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Entradas previstas</p>
                    <p class="mt-1 text-lg font-black text-success-600 dark:text-success-400 sm:mt-2 sm:text-xl">{{ $money($report['total_projected_inflow']) }}</p>
                    <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400 sm:text-xs">{{ $report['total_appointments_count'] }} agendamento(s)</p>
                </div>
                <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                    <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Contas previstas</p>
                    <p class="mt-1 text-lg font-black text-danger-600 dark:text-danger-400 sm:mt-2 sm:text-xl">{{ $money($report['total_projected_outflow']) }}</p>
                    <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400 sm:text-xs">{{ $report['total_payables_count'] }} conta(s)</p>
                </div>
                <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                    <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Resultado projetado</p>
                    <p class="mt-1 text-lg font-black {{ $report['projected_net_result'] >= 0 ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }} sm:mt-2 sm:text-xl">
                        {{ $money($report['projected_net_result']) }}
                    </p>
                </div>
                <div class="col-span-2 rounded-2xl bg-primary-50/60 p-3.5 shadow-sm ring-1 ring-primary-500/20 dark:bg-primary-500/10 sm:p-5 xl:col-span-1">
                    <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 sm:text-xs">Saldo final estimado</p>
                    <p class="mt-1 text-xl font-black {{ $report['projected_final_balance'] >= 0 ? 'text-primary-600 dark:text-primary-400' : 'text-danger-600 dark:text-danger-400' }} sm:mt-2">
                        {{ $money($report['projected_final_balance']) }}
                    </p>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="border-b border-gray-200 p-4 dark:border-white/10 sm:p-5">
                    <h3 class="text-sm font-bold text-gray-950 dark:text-white sm:text-base">Movimentações previstas por dia</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 sm:text-sm">Entradas estimadas por agendamentos ainda não pagos e saídas por contas pendentes.</p>
                </div>

                {{-- Cartões Mobile-First --}}
                <div class="divide-y divide-gray-200 dark:divide-white/10 sm:hidden">
                    @forelse ($report['timeline'] as $day)
                        <article class="space-y-2 p-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <span class="text-sm font-bold text-gray-950 dark:text-white">{{ $day['formatted_date'] }}</span>
                                    <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">{{ $day['day_of_week'] }}</span>
                                </div>
                                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                    Saldo: <strong class="text-gray-950 dark:text-white">{{ $money($day['running_balance']) }}</strong>
                                </span>
                            </div>

                            <div class="grid grid-cols-3 gap-2 rounded-xl bg-gray-50 p-2.5 text-xs dark:bg-white/5">
                                <div>
                                    <p class="text-[10px] font-semibold uppercase text-gray-400">Entradas</p>
                                    <p class="mt-0.5 font-bold text-success-600 dark:text-success-400">
                                        {{ $day['inflow'] > 0 ? $money($day['inflow']) : '—' }}
                                    </p>
                                    @if ($day['appointments_count'])
                                        <p class="text-[10px] text-gray-500 dark:text-gray-400">{{ $day['appointments_count'] }} agend.</p>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold uppercase text-gray-400">Saídas</p>
                                    <p class="mt-0.5 font-bold text-danger-600 dark:text-danger-400">
                                        {{ $day['outflow'] > 0 ? $money($day['outflow']) : '—' }}
                                    </p>
                                    @if ($day['payables_count'])
                                        <p class="text-[10px] text-gray-500 dark:text-gray-400">{{ $day['payables_count'] }} conta(s)</p>
                                    @endif
                                </div>
                                <div class="text-right">
                                    <p class="text-[10px] font-semibold uppercase text-gray-400">Dia</p>
                                    <p class="mt-0.5 font-bold text-gray-950 dark:text-white">{{ $money($day['day_net']) }}</p>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                            Nenhum agendamento ou vencimento previsto neste período.
                        </div>
                    @endforelse
                </div>

                {{-- Tabela completa Desktop --}}
                <div class="hidden overflow-x-auto sm:block">
                    <table class="w-full divide-y divide-gray-200 text-left text-sm dark:divide-white/5">
                        <thead class="bg-gray-50 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Data</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Entradas</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Saídas</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Resultado do dia</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Saldo acumulado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @forelse ($report['timeline'] as $day)
                                <tr class="transition hover:bg-gray-50 dark:hover:bg-white/5">
                                    <td class="px-4 py-3">
                                        <span class="font-medium text-gray-950 dark:text-white">{{ $day['formatted_date'] }}</span>
                                        <span class="ml-1 text-gray-500 dark:text-gray-400">{{ $day['day_of_week'] }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right text-success-600 dark:text-success-400">
                                        {{ $day['inflow'] > 0 ? $money($day['inflow']) : '—' }}
                                        @if ($day['appointments_count'])
                                            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $day['appointments_count'] }} agendamento(s)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right text-danger-600 dark:text-danger-400">
                                        {{ $day['outflow'] > 0 ? $money($day['outflow']) : '—' }}
                                        @if ($day['payables_count'])
                                            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $day['payables_count'] }} conta(s)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium text-gray-950 dark:text-white">{{ $money($day['day_net']) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-950 dark:text-white">{{ $money($day['running_balance']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                        Nenhum agendamento ou vencimento previsto neste período.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <p class="text-xs text-gray-500 dark:text-gray-400">
                Estimativa gerencial: o saldo acumulado considera atendimentos concluídos e pagos, contas registradas como pagas e movimentações de caixa. A projeção não substitui conciliação bancária e considera apenas receitas e despesas lançadas no sistema.
            </p>
        @endif
    </div>
</x-filament-panels::page>
