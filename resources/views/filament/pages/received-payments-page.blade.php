<x-filament-panels::page>
    @php
        $report = $this->report;
        $money = fn ($value): string => 'R$ ' . number_format((float) $value, 2, ',', '.');
        $totalReceived = (float) $report['total_received'];
        $methodCards = [
            'pix' => ['label' => 'PIX', 'color' => 'text-emerald-600 dark:text-emerald-400'],
            'dinheiro' => ['label' => 'Dinheiro', 'color' => 'text-amber-600 dark:text-amber-400'],
            'debito' => ['label' => 'Débito', 'color' => 'text-sky-600 dark:text-sky-400'],
            'credito' => ['label' => 'Crédito', 'color' => 'text-indigo-600 dark:text-indigo-400'],
            'outros' => ['label' => 'Outros', 'color' => 'text-gray-600 dark:text-gray-400'],
        ];
    @endphp

    <div class="space-y-4 sm:space-y-6">
        {{-- 1. Barra de Filtros (Mobile-First com filtros avançados recolhíveis) --}}
        @php
            $activeExtraFilters = ($originFilter !== 'all' ? 1 : 0)
                + ($methodFilter !== 'all' ? 1 : 0)
                + ($professionalId ? 1 : 0);
        @endphp
        <x-filament::section class="print:hidden" x-data="{ showFilters: {{ $activeExtraFilters > 0 ? 'true' : 'false' }} }">
            <div class="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center lg:justify-between">
                <div class="auro-no-scrollbar -mx-1 flex items-center gap-1 overflow-x-auto px-1 pb-0.5 sm:mx-0 sm:inline-flex sm:flex-wrap sm:rounded-lg sm:bg-gray-100 sm:p-1 sm:dark:bg-white/5">
                    @foreach ([
                        'month' => 'Mês Atual',
                        'week' => 'Semana',
                        'today' => 'Hoje',
                        'last_month' => 'Mês Ant.',
                    ] as $preset => $label)
                        <x-filament::button
                            size="xs"
                            class="shrink-0"
                            :color="$periodPreset === $preset ? 'primary' : 'gray'"
                            wire:click="applyPreset('{{ $preset }}')"
                        >
                            {{ $label }}
                        </x-filament::button>
                    @endforeach
                </div>

                <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                    <x-filament::button
                        size="sm"
                        color="gray"
                        icon="heroicon-o-funnel"
                        class="justify-center sm:hidden"
                        x-on:click="showFilters = !showFilters"
                    >
                        Filtros{{ $activeExtraFilters > 0 ? " ({$activeExtraFilters})" : '' }}
                    </x-filament::button>

                    @php
                        $tenantSlug = filament()->getTenant()?->slug;
                        $printUrl = $tenantSlug
                            ? route('reports.received-payments.print', array_filter([
                                'slug' => $tenantSlug,
                                'start_date' => $report['start_date'],
                                'end_date' => $report['end_date'],
                                'origin' => $originFilter !== 'all' ? $originFilter : null,
                                'method' => $methodFilter !== 'all' ? $methodFilter : null,
                                'professional_id' => $professionalId ?: null,
                            ]))
                            : '#';
                    @endphp
                    <x-filament::button
                        tag="a"
                        :href="$printUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        size="sm"
                        color="gray"
                        icon="heroicon-o-printer"
                        class="justify-center"
                    >
                        Imprimir / PDF
                    </x-filament::button>
                </div>
            </div>

            <div class="mt-3 grid grid-cols-2 gap-2.5 sm:mt-4 sm:grid-cols-2 lg:grid-cols-5" x-bind:class="showFilters ? 'grid' : 'hidden sm:grid'">
                <label class="text-xs">
                    <span class="mb-1 block font-medium text-gray-600 dark:text-gray-400">De</span>
                    <input
                        type="date"
                        wire:model.live="startDate"
                        class="block h-10 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-base text-gray-950 shadow-sm outline-none transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-white/5 dark:text-white sm:h-9 sm:rounded-lg sm:px-3 sm:text-sm"
                    />
                </label>

                <label class="text-xs">
                    <span class="mb-1 block font-medium text-gray-600 dark:text-gray-400">Até</span>
                    <input
                        type="date"
                        wire:model.live="endDate"
                        class="block h-10 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-base text-gray-950 shadow-sm outline-none transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-white/5 dark:text-white sm:h-9 sm:rounded-lg sm:px-3 sm:text-sm"
                    />
                </label>

                <label class="col-span-2 text-xs sm:col-span-1">
                    <span class="mb-1 block font-medium text-gray-600 dark:text-gray-400">Origem</span>
                    <select
                        wire:model.live="originFilter"
                        class="block h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-base text-gray-950 shadow-sm outline-none transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-gray-950 dark:text-white sm:h-9 sm:rounded-lg sm:text-sm"
                    >
                        <option value="all">Todas as origens</option>
                        <option value="appointment">Atendimentos</option>
                        <option value="product">Produtos (Balcão)</option>
                        <option value="club">Clube de Assinatura</option>
                        <option value="manual">Entradas Avulsas</option>
                    </select>
                </label>

                <label class="text-xs">
                    <span class="mb-1 block font-medium text-gray-600 dark:text-gray-400">Forma</span>
                    <select
                        wire:model.live="methodFilter"
                        class="block h-10 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-base text-gray-950 shadow-sm outline-none transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-gray-950 dark:text-white sm:h-9 sm:rounded-lg sm:px-3 sm:text-sm"
                    >
                        <option value="all">Todas as formas</option>
                        <option value="pix">PIX</option>
                        <option value="dinheiro">Dinheiro</option>
                        <option value="debito">Débito</option>
                        <option value="credito">Crédito</option>
                        <option value="outros">Outros</option>
                    </select>
                </label>

                <label class="text-xs">
                    <span class="mb-1 block font-medium text-gray-600 dark:text-gray-400">Profissional</span>
                    <select
                        wire:model.live="professionalId"
                        class="block h-10 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-base text-gray-950 shadow-sm outline-none transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-gray-950 dark:text-white sm:h-9 sm:rounded-lg sm:px-3 sm:text-sm"
                    >
                        <option value="">Todos</option>
                        @foreach ($this->professionals as $pro)
                            <option value="{{ $pro->id }}">{{ $pro->display_name ?? $pro->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </x-filament::section>

        {{-- Cabeçalho de impressão --}}
        <div class="hidden print:block">
            <h2 class="text-lg font-bold text-gray-950">Relatório de Contas Recebidas</h2>
            <p class="text-xs text-gray-600">
                Período: {{ \Carbon\Carbon::parse($report['start_date'])->format('d/m/Y') }} até {{ \Carbon\Carbon::parse($report['end_date'])->format('d/m/Y') }}
            </p>
        </div>

        {{-- 2. Cards Principais (2x2 no mobile, 4 colunas no desktop) --}}
        <section class="grid grid-cols-2 gap-2.5 sm:gap-4 xl:grid-cols-4">
            <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Total Recebido</p>
                <p class="mt-1 text-lg font-black text-success-600 dark:text-success-400 sm:mt-2 sm:text-2xl">
                    {{ $money($report['total_received']) }}
                </p>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 sm:text-xs">
                    {{ $report['entries_count'] }} reg. · Ticket {{ $money($report['average_ticket']) }}
                </p>
            </div>

            <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Saldo Líquido</p>
                <p class="mt-1 text-lg font-black {{ $report['net_result'] >= 0 ? 'text-primary-600 dark:text-primary-400' : 'text-danger-600 dark:text-danger-400' }} sm:mt-2 sm:text-2xl">
                    {{ $money($report['net_result']) }}
                </p>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 sm:text-xs">
                    Recebido − Comissões − Pagas
                </p>
            </div>

            <div class="col-span-2 rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:col-span-1 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Por Origem</p>
                <div class="mt-2 space-y-1 text-xs text-gray-700 dark:text-gray-300">
                    <div class="flex items-center justify-between">
                        <span>Atendimentos</span>
                        <span class="font-semibold">{{ $money($report['by_origin']['appointment'] ?? 0) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Produtos (Balcão)</span>
                        <span class="font-semibold">{{ $money($report['by_origin']['product'] ?? 0) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Clube / Avulsos</span>
                        <span class="font-semibold">
                            {{ $money(($report['by_origin']['club'] ?? 0) + ($report['by_origin']['manual'] ?? 0)) }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-span-2 rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:col-span-1 sm:p-5">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Comissões & Contas Pagas</p>
                <div class="mt-2 space-y-1 text-xs text-gray-700 dark:text-gray-300">
                    <div class="flex items-center justify-between">
                        <span>Comissões da equipe</span>
                        <span class="font-semibold text-warning-600 dark:text-warning-400">
                            − {{ $money($report['commissions_total']) }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Contas pagas ({{ $report['paid_payables_count'] }})</span>
                        <span class="font-semibold text-danger-600 dark:text-danger-400">
                            − {{ $money($report['paid_payables_total']) }}
                        </span>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3. Distribuição por Forma de Pagamento --}}
        <x-filament::section>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Recebido por Forma de Pagamento</h3>
                <span class="text-xs text-gray-500 dark:text-gray-400">
                    {{ \Carbon\Carbon::parse($report['start_date'])->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($report['end_date'])->format('d/m/Y') }}
                </span>
            </div>
            <div class="grid grid-cols-2 gap-2.5 sm:gap-3 lg:grid-cols-5">
                @foreach ($methodCards as $key => $meta)
                    @php
                        $val = (float) ($report['by_method'][$key] ?? 0.0);
                        $pct = $totalReceived > 0 ? round(($val / $totalReceived) * 100, 1) : 0.0;
                    @endphp
                    <div class="rounded-lg border border-gray-200 bg-gray-50/60 p-3 dark:border-white/10 dark:bg-white/5">
                        <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                            <span>{{ $meta['label'] }}</span>
                            <span>{{ number_format($pct, 1, ',', '.') }}%</span>
                        </div>
                        <p class="mt-1 text-base font-bold {{ $meta['color'] }}">
                            {{ $money($val) }}
                        </p>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- 4. Extrato Detalhado --}}
        <section class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 p-5 dark:border-white/10">
                <div>
                    <h3 class="font-semibold text-gray-950 dark:text-white">Extrato de Recebimentos</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Consolidação automática de atendimentos pagos, vendas de balcão, Clube de Assinatura e entradas avulsas.
                    </p>
                </div>
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                    {{ $report['entries_count'] }} registro(s)
                </span>
            </div>

            {{-- Extrato Mobile-First estilo app bancário --}}
            <div class="divide-y divide-gray-200 dark:divide-white/10 sm:hidden">
                @forelse ($report['entries'] as $entry)
                    <div class="space-y-1.5 p-3.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-gray-950 dark:text-white">{{ $entry['client_or_source'] }}</p>
                                <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                                    {{ $entry['date_formatted'] }} · {{ $entry['description'] }}
                                </p>
                            </div>
                            <span class="shrink-0 text-sm font-black text-success-600 dark:text-success-400">
                                {{ $money($entry['amount']) }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-1.5 pt-0.5">
                            <div class="flex items-center gap-1.5">
                                <x-filament::badge :color="$entry['origin_color']">{{ $entry['origin_label'] }}</x-filament::badge>
                                <x-filament::badge color="gray">{{ $entry['payment_method_label'] }}</x-filament::badge>
                            </div>
                            @if (! empty($entry['professional_name']) && $entry['professional_name'] !== '—')
                                <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ $entry['professional_name'] }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                        Nenhum recebimento encontrado para os filtros selecionados neste período.
                    </div>
                @endforelse

                @if ($report['entries_count'] > 0)
                    <div class="flex items-center justify-between bg-gray-50 px-4 py-3 dark:bg-white/5">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300">Total do Período</span>
                        <span class="text-base font-black text-success-600 dark:text-success-400">{{ $money($report['total_received']) }}</span>
                    </div>
                @endif
            </div>

            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full divide-y divide-gray-200 text-left text-sm dark:divide-white/10">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500 dark:bg-white/5 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3 font-medium">Data</th>
                            <th class="px-4 py-3 font-medium">Origem</th>
                            <th class="px-4 py-3 font-medium">Cliente / Fonte</th>
                            <th class="px-4 py-3 font-medium">Descrição</th>
                            <th class="px-4 py-3 font-medium">Profissional</th>
                            <th class="px-4 py-3 font-medium">Pagamento</th>
                            <th class="px-4 py-3 text-right font-medium">Valor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @forelse ($report['entries'] as $entry)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/5">
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $entry['date_formatted'] }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-filament::badge :color="$entry['origin_color']">
                                        {{ $entry['origin_label'] }}
                                    </x-filament::badge>
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-950 dark:text-white">
                                    {{ $entry['client_or_source'] }}
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $entry['description'] }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $entry['professional_name'] }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-filament::badge color="gray">
                                        {{ $entry['payment_method_label'] }}
                                    </x-filament::badge>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-success-600 dark:text-success-400">
                                    {{ $money($entry['amount']) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Nenhum recebimento encontrado para os filtros selecionados neste período.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($report['entries_count'] > 0)
                        <tfoot class="bg-gray-50 font-semibold dark:bg-white/5">
                            <tr>
                                <td colspan="6" class="px-4 py-3 text-right text-gray-700 dark:text-gray-200">
                                    Total do Período
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-base text-success-600 dark:text-success-400">
                                    {{ $money($report['total_received']) }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
