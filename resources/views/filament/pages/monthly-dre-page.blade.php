<x-filament-panels::page>
    @php
        $dre = $this->dre;
        $prev = $dre['previous'];
        $gross = (float) $dre['gross_revenue'];
        $money = fn ($value): string => 'R$ ' . number_format((float) $value, 2, ',', '.');
        $pct = fn ($value): string => number_format((float) $value, 1, ',', '.') . '%';
        $share = fn ($value): string => $gross > 0 ? $pct(((float) $value / $gross) * 100) : '0,0%';
    @endphp

    <div class="space-y-6">
        {{-- 1. Seletor de Competência --}}
        <x-filament::section class="print:hidden">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <x-filament::button size="sm" color="gray" icon="heroicon-m-chevron-left" wire:click="previousMonth">
                        Mês Anterior
                    </x-filament::button>

                    <input
                        type="month"
                        wire:model.live="selectedMonth"
                        aria-label="Selecionar mês de competência"
                        class="block h-9 rounded-lg border border-gray-300 bg-white px-3 text-sm font-medium text-gray-950 shadow-sm outline-none transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-white/5 dark:text-white"
                    />

                    <x-filament::button size="sm" color="gray" icon="heroicon-m-chevron-right" icon-position="after" wire:click="nextMonth">
                        Próximo Mês
                    </x-filament::button>

                    <x-filament::button size="sm" color="primary" wire:click="setCurrentMonth">
                        Mês Atual
                    </x-filament::button>
                </div>

                @php
                    $tenantSlug = filament()->getTenant()?->slug;
                    $drePrintUrl = $tenantSlug
                        ? route('reports.monthly-dre.print', [
                            'slug' => $tenantSlug,
                            'month' => $selectedMonth ?: now()->format('Y-m'),
                        ])
                        : '#';
                @endphp
                <x-filament::button
                    tag="a"
                    :href="$drePrintUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    size="sm"
                    color="gray"
                    icon="heroicon-o-printer"
                >
                    Imprimir / PDF
                </x-filament::button>
            </div>
        </x-filament::section>

        {{-- Cabeçalho de impressão --}}
        <div class="hidden print:block">
            <h2 class="text-lg font-bold text-gray-950">DRE Mensal Simplificado — {{ $dre['period_label'] }}</h2>
            <p class="text-xs text-gray-600">
                Período: {{ \Carbon\Carbon::parse($dre['start_date'])->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($dre['end_date'])->format('d/m/Y') }}
            </p>
        </div>

        {{-- 2. Cards de Resumo --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-filament::section>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Receita Bruta</p>
                <p class="mt-2 text-2xl font-bold text-success-600 dark:text-success-400">
                    {{ $money($dre['gross_revenue']) }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    @if ($dre['gross_revenue_delta_pct'] !== null)
                        <span class="{{ $dre['gross_revenue_delta_pct'] >= 0 ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }} font-semibold">
                            {{ $dre['gross_revenue_delta_pct'] >= 0 ? '+' : '' }}{{ $pct($dre['gross_revenue_delta_pct']) }}
                        </span>
                        vs. {{ $prev['label'] }}
                    @else
                        Competência {{ $dre['period_label'] }}
                    @endif
                </p>
            </x-filament::section>

            <x-filament::section>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Margem de Contribuição</p>
                <p class="mt-2 text-2xl font-bold text-gray-950 dark:text-white">
                    {{ $money($dre['contribution_margin']) }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $pct($dre['contribution_margin_pct']) }} da receita (após comissões e CMV)
                </p>
            </x-filament::section>

            <x-filament::section>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Despesas Operacionais</p>
                <p class="mt-2 text-2xl font-bold text-danger-600 dark:text-danger-400">
                    {{ $money($dre['operating_expenses_total']) }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $dre['paid_payables_count'] }} conta(s) paga(s) · {{ $share($dre['operating_expenses_total']) }} da receita
                </p>
            </x-filament::section>

            <x-filament::section>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Lucro Líquido Real</p>
                <p class="mt-2 text-2xl font-bold {{ $dre['net_profit'] >= 0 ? 'text-primary-600 dark:text-primary-400' : 'text-danger-600 dark:text-danger-400' }}">
                    {{ $money($dre['net_profit']) }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Margem líquida {{ $pct($dre['net_margin_pct']) }}
                    @if ($dre['net_profit_delta_pct'] !== null)
                        · <span class="{{ $dre['net_profit_delta_pct'] >= 0 ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }} font-semibold">
                            {{ $dre['net_profit_delta_pct'] >= 0 ? '+' : '' }}{{ $pct($dre['net_profit_delta_pct']) }}
                        </span>
                    @endif
                </p>
            </x-filament::section>
        </section>

        {{-- 3. Tabela DRE Estruturada --}}
        <section class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 p-5 dark:border-white/10">
                <div>
                    <h3 class="font-semibold text-gray-950 dark:text-white">
                        Demonstrativo de Resultado — {{ $dre['period_label'] }}
                    </h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Visão gerencial consolidada por competência mensal (recebimentos, comissões, CMV e despesas pagas por categoria contábil).
                    </p>
                </div>
                @if ($prev)
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        Comparativo: {{ $prev['label'] }}
                    </span>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-gray-200 text-left text-sm dark:divide-white/10">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500 dark:bg-white/5 dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3 font-medium">Descrição</th>
                            <th class="px-5 py-3 text-right font-medium">{{ $dre['period_label'] }}</th>
                            <th class="px-5 py-3 text-right font-medium">% Receita</th>
                            @if ($prev)
                                <th class="px-5 py-3 text-right font-medium">{{ $prev['label'] }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        {{-- Receita Bruta --}}
                        <tr class="bg-success-50/40 font-semibold dark:bg-success-500/5">
                            <td class="px-5 py-3 text-gray-950 dark:text-white">(+) Receita Bruta Total</td>
                            <td class="px-5 py-3 text-right text-success-600 dark:text-success-400">{{ $money($dre['gross_revenue']) }}</td>
                            <td class="px-5 py-3 text-right text-gray-600 dark:text-gray-300">100,0%</td>
                            @if ($prev)
                                <td class="px-5 py-3 text-right text-gray-600 dark:text-gray-400">{{ $money($prev['gross_revenue']) }}</td>
                            @endif
                        </tr>
                        <tr class="text-xs text-gray-600 dark:text-gray-400">
                            <td class="px-5 py-2 pl-10">Atendimentos (Serviços + Produtos consumidos)</td>
                            <td class="px-5 py-2 text-right">{{ $money($dre['revenue_by_origin']['appointment'] ?? 0) }}</td>
                            <td class="px-5 py-2 text-right">{{ $share($dre['revenue_by_origin']['appointment'] ?? 0) }}</td>
                            @if ($prev)
                                <td class="px-5 py-2 text-right">—</td>
                            @endif
                        </tr>
                        <tr class="text-xs text-gray-600 dark:text-gray-400">
                            <td class="px-5 py-2 pl-10">Produtos (Vendas de Balcão)</td>
                            <td class="px-5 py-2 text-right">{{ $money($dre['revenue_by_origin']['product'] ?? 0) }}</td>
                            <td class="px-5 py-2 text-right">{{ $share($dre['revenue_by_origin']['product'] ?? 0) }}</td>
                            @if ($prev)
                                <td class="px-5 py-2 text-right">—</td>
                            @endif
                        </tr>
                        <tr class="text-xs text-gray-600 dark:text-gray-400">
                            <td class="px-5 py-2 pl-10">Clube de Assinatura</td>
                            <td class="px-5 py-2 text-right">{{ $money($dre['revenue_by_origin']['club'] ?? 0) }}</td>
                            <td class="px-5 py-2 text-right">{{ $share($dre['revenue_by_origin']['club'] ?? 0) }}</td>
                            @if ($prev)
                                <td class="px-5 py-2 text-right">—</td>
                            @endif
                        </tr>
                        <tr class="text-xs text-gray-600 dark:text-gray-400">
                            <td class="px-5 py-2 pl-10">Entradas Avulsas</td>
                            <td class="px-5 py-2 text-right">{{ $money($dre['revenue_by_origin']['manual'] ?? 0) }}</td>
                            <td class="px-5 py-2 text-right">{{ $share($dre['revenue_by_origin']['manual'] ?? 0) }}</td>
                            @if ($prev)
                                <td class="px-5 py-2 text-right">—</td>
                            @endif
                        </tr>

                        {{-- Custos Variáveis --}}
                        <tr>
                            <td class="px-5 py-3 font-medium text-gray-900 dark:text-gray-100">(−) Comissões da Equipe</td>
                            <td class="px-5 py-3 text-right font-medium text-warning-600 dark:text-warning-400">− {{ $money($dre['commissions_total']) }}</td>
                            <td class="px-5 py-3 text-right text-gray-600 dark:text-gray-300">{{ $share($dre['commissions_total']) }}</td>
                            @if ($prev)
                                <td class="px-5 py-3 text-right text-gray-600 dark:text-gray-400">− {{ $money($prev['commissions_total']) }}</td>
                            @endif
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-gray-900 dark:text-gray-100">(−) Custo de Produtos Vendidos (CMV)</td>
                            <td class="px-5 py-3 text-right font-medium text-warning-600 dark:text-warning-400">− {{ $money($dre['cmv_total']) }}</td>
                            <td class="px-5 py-3 text-right text-gray-600 dark:text-gray-300">{{ $share($dre['cmv_total']) }}</td>
                            @if ($prev)
                                <td class="px-5 py-3 text-right text-gray-600 dark:text-gray-400">− {{ $money($prev['cmv_total']) }}</td>
                            @endif
                        </tr>

                        {{-- Margem de Contribuição --}}
                        <tr class="bg-gray-50 font-semibold dark:bg-white/5">
                            <td class="px-5 py-3 text-gray-950 dark:text-white">(=) Margem de Contribuição</td>
                            <td class="px-5 py-3 text-right text-gray-950 dark:text-white">{{ $money($dre['contribution_margin']) }}</td>
                            <td class="px-5 py-3 text-right text-gray-700 dark:text-gray-300">{{ $pct($dre['contribution_margin_pct']) }}</td>
                            @if ($prev)
                                <td class="px-5 py-3 text-right text-gray-600 dark:text-gray-400">
                                    {{ $money($prev['gross_revenue'] - $prev['commissions_total'] - $prev['cmv_total']) }}
                                </td>
                            @endif
                        </tr>

                        {{-- Despesas Operacionais --}}
                        <tr class="bg-danger-50/40 font-semibold dark:bg-danger-500/5">
                            <td class="px-5 py-3 text-gray-950 dark:text-white">(−) Despesas Operacionais (Contas Pagas)</td>
                            <td class="px-5 py-3 text-right text-danger-600 dark:text-danger-400">− {{ $money($dre['operating_expenses_total']) }}</td>
                            <td class="px-5 py-3 text-right text-gray-600 dark:text-gray-300">{{ $share($dre['operating_expenses_total']) }}</td>
                            @if ($prev)
                                <td class="px-5 py-3 text-right text-gray-600 dark:text-gray-400">− {{ $money($prev['operating_expenses_total']) }}</td>
                            @endif
                        </tr>
                        @forelse ($dre['expenses_by_category'] as $row)
                            <tr class="text-xs text-gray-600 dark:text-gray-400">
                                <td class="px-5 py-2 pl-10">
                                    {{ $row['category'] }}
                                    <span class="text-gray-400">({{ $row['count'] }} conta{{ $row['count'] > 1 ? 's' : '' }})</span>
                                </td>
                                <td class="px-5 py-2 text-right">− {{ $money($row['total']) }}</td>
                                <td class="px-5 py-2 text-right">{{ $pct($row['share_of_revenue_pct']) }}</td>
                                @if ($prev)
                                    <td class="px-5 py-2 text-right">—</td>
                                @endif
                            </tr>
                        @empty
                            <tr class="text-xs text-gray-500 dark:text-gray-400">
                                <td colspan="{{ $prev ? 4 : 3 }}" class="px-5 py-2 pl-10 italic">
                                    Nenhuma despesa operacional paga registrada nesta competência.
                                </td>
                            </tr>
                        @endforelse

                        {{-- Lucro Líquido Real --}}
                        <tr class="bg-primary-50/60 text-base font-bold dark:bg-primary-500/10">
                            <td class="px-5 py-4 text-gray-950 dark:text-white">(=) Lucro Líquido Real</td>
                            <td class="px-5 py-4 text-right {{ $dre['net_profit'] >= 0 ? 'text-primary-600 dark:text-primary-400' : 'text-danger-600 dark:text-danger-400' }}">
                                {{ $money($dre['net_profit']) }}
                            </td>
                            <td class="px-5 py-4 text-right text-gray-700 dark:text-gray-200">{{ $pct($dre['net_margin_pct']) }}</td>
                            @if ($prev)
                                <td class="px-5 py-4 text-right text-gray-600 dark:text-gray-300">{{ $money($prev['net_profit']) }}</td>
                            @endif
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
