<x-filament-panels::page>
    @php
        $dre = $this->dre;
        $prev = $dre['previous'];
        $gross = (float) $dre['gross_revenue'];
        $money = fn ($value): string => 'R$ ' . number_format((float) $value, 2, ',', '.');
        $pct = fn ($value): string => number_format((float) $value, 1, ',', '.') . '%';
        $share = fn ($value): string => $gross > 0 ? $pct(((float) $value / $gross) * 100) : '0,0%';
    @endphp

    <div class="space-y-4 sm:space-y-6">
        {{-- 1. Seletor de Competência (Mobile-First) --}}
        <x-filament::section class="print:hidden">
            @php
                $tenantSlug = filament()->getTenant()?->slug;
                $drePrintUrl = $tenantSlug
                    ? route('reports.monthly-dre.print', [
                        'slug' => $tenantSlug,
                        'month' => $selectedMonth ?: now()->format('Y-m'),
                    ])
                    : '#';
            @endphp

            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                {{-- Navegação de mês compacta em linha única no mobile --}}
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <x-filament::button
                        size="sm"
                        color="gray"
                        icon="heroicon-m-chevron-left"
                        wire:click="previousMonth"
                        aria-label="Mês Anterior"
                        class="shrink-0"
                    >
                        <span class="hidden sm:inline">Mês Anterior</span>
                    </x-filament::button>

                    <input
                        type="month"
                        wire:model.live="selectedMonth"
                        aria-label="Selecionar mês de competência"
                        class="block h-10 min-w-0 flex-1 rounded-xl border border-gray-300 bg-white px-3 text-base font-semibold text-gray-950 shadow-sm outline-none transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-white/5 dark:text-white sm:h-9 sm:w-auto sm:flex-none sm:rounded-lg sm:text-sm"
                    />

                    <x-filament::button
                        size="sm"
                        color="gray"
                        icon="heroicon-m-chevron-right"
                        icon-position="after"
                        wire:click="nextMonth"
                        aria-label="Próximo Mês"
                        class="shrink-0"
                    >
                        <span class="hidden sm:inline">Próximo Mês</span>
                    </x-filament::button>
                </div>

                {{-- Ações secundárias (2 colunas no mobile / inline no desktop) --}}
                <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                    <x-filament::button size="sm" color="primary" wire:click="setCurrentMonth" class="justify-center">
                        Mês Atual
                    </x-filament::button>

                    <x-filament::button
                        tag="a"
                        :href="$drePrintUrl"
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
        </x-filament::section>

        {{-- Cabeçalho de impressão --}}
        <div class="hidden print:block">
            <h2 class="text-lg font-bold text-gray-950">DRE Mensal Simplificado — {{ $dre['period_label'] }}</h2>
            <p class="text-xs text-gray-600">
                Período: {{ \Carbon\Carbon::parse($dre['start_date'])->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($dre['end_date'])->format('d/m/Y') }}
            </p>
        </div>

        {{-- 2. Cards de Resumo (2x2 no mobile, 4 colunas no desktop) --}}
        <section class="grid grid-cols-2 gap-2.5 sm:gap-4 xl:grid-cols-4">
            <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Receita Bruta</p>
                <p class="mt-1 text-lg font-black text-success-600 dark:text-success-400 sm:mt-2 sm:text-2xl">
                    {{ $money($dre['gross_revenue']) }}
                </p>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 sm:text-xs">
                    @if ($dre['gross_revenue_delta_pct'] !== null)
                        <span class="{{ $dre['gross_revenue_delta_pct'] >= 0 ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }} font-semibold">
                            {{ $dre['gross_revenue_delta_pct'] >= 0 ? '+' : '' }}{{ $pct($dre['gross_revenue_delta_pct']) }}
                        </span>
                        vs. {{ $prev['label'] }}
                    @else
                        {{ $dre['period_label'] }}
                    @endif
                </p>
            </div>

            <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Margem Contrib.</p>
                <p class="mt-1 text-lg font-black text-gray-950 dark:text-white sm:mt-2 sm:text-2xl">
                    {{ $money($dre['contribution_margin']) }}
                </p>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 sm:text-xs">
                    {{ $pct($dre['contribution_margin_pct']) }} da receita
                </p>
            </div>

            <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Despesas Oper.</p>
                <p class="mt-1 text-lg font-black text-danger-600 dark:text-danger-400 sm:mt-2 sm:text-2xl">
                    {{ $money($dre['operating_expenses_total']) }}
                </p>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 sm:text-xs">
                    {{ $dre['paid_payables_count'] }} paga(s) · {{ $share($dre['operating_expenses_total']) }}
                </p>
            </div>

            <div class="rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-5">
                <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 sm:text-xs">Lucro Líquido</p>
                <p class="mt-1 text-lg font-black {{ $dre['net_profit'] >= 0 ? 'text-primary-600 dark:text-primary-400' : 'text-danger-600 dark:text-danger-400' }} sm:mt-2 sm:text-2xl">
                    {{ $money($dre['net_profit']) }}
                </p>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 sm:text-xs">
                    Margem {{ $pct($dre['net_margin_pct']) }}
                    @if ($dre['net_profit_delta_pct'] !== null)
                        · <span class="{{ $dre['net_profit_delta_pct'] >= 0 ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }} font-semibold">
                            {{ $dre['net_profit_delta_pct'] >= 0 ? '+' : '' }}{{ $pct($dre['net_profit_delta_pct']) }}
                        </span>
                    @endif
                </p>
            </div>
        </section>

        {{-- 3. Demonstrativo de Resultado (Cartões Hierárquicos Mobile + Tabela Desktop) --}}
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 p-4 dark:border-white/10 sm:p-5">
                <div>
                    <h3 class="text-sm font-bold text-gray-950 dark:text-white sm:text-base">
                        Demonstrativo de Resultado — {{ $dre['period_label'] }}
                    </h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Visão gerencial consolidada por competência mensal.
                    </p>
                </div>
                @if ($prev)
                    <span class="rounded-full bg-gray-100 px-2.5 py-1 text-[11px] font-medium text-gray-600 dark:bg-white/5 dark:text-gray-400">
                        Comparativo: {{ $prev['label'] }}
                    </span>
                @endif
            </div>

            {{-- Visão Mobile-First (Cartões expansíveis sem scroll horizontal) --}}
            <div class="divide-y divide-gray-200 dark:divide-white/10 sm:hidden print:hidden">
                {{-- (+) Receita Bruta Total --}}
                <div x-data="{ open: false }" class="bg-success-50/40 dark:bg-success-500/5">
                    <button
                        type="button"
                        @click="open = !open"
                        class="flex w-full items-center justify-between gap-3 p-4 text-left"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-gray-950 dark:text-white">(+) Receita Bruta Total</p>
                            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                                100,0% da receita
                                @if ($prev)
                                    · Ant: {{ $money($prev['gross_revenue']) }}
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="text-sm font-black text-success-600 dark:text-success-400">{{ $money($dre['gross_revenue']) }}</span>
                            <x-filament::icon
                                icon="heroicon-m-chevron-down"
                                class="h-4 w-4 text-gray-400 transition-transform"
                                x-bind:class="open ? 'rotate-180' : ''"
                            />
                        </div>
                    </button>
                    <div x-show="open" x-cloak class="space-y-2 border-t border-gray-200/70 bg-white/70 px-4 py-3 text-xs dark:border-white/5 dark:bg-gray-950/40">
                        @foreach ([
                            'Atendimentos (Serviços + Produtos)' => $dre['revenue_by_origin']['appointment'] ?? 0,
                            'Produtos (Vendas de Balcão)' => $dre['revenue_by_origin']['product'] ?? 0,
                            'Clube de Assinatura' => $dre['revenue_by_origin']['club'] ?? 0,
                            'Entradas Avulsas' => $dre['revenue_by_origin']['manual'] ?? 0,
                        ] as $originLabel => $originVal)
                            <div class="flex items-center justify-between gap-2 text-gray-600 dark:text-gray-300">
                                <span class="truncate">{{ $originLabel }}</span>
                                <span class="shrink-0 font-semibold">
                                    {{ $money($originVal) }}
                                    <span class="font-normal text-gray-400">({{ $share($originVal) }})</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- (−) Comissões da Equipe --}}
                <div class="flex items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">(−) Comissões da Equipe</p>
                        <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                            {{ $share($dre['commissions_total']) }}
                            @if ($prev)
                                · Ant: − {{ $money($prev['commissions_total']) }}
                            @endif
                        </p>
                    </div>
                    <span class="shrink-0 text-sm font-bold text-warning-600 dark:text-warning-400">− {{ $money($dre['commissions_total']) }}</span>
                </div>

                {{-- (−) CMV --}}
                <div class="flex items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">(−) Custo de Produtos (CMV)</p>
                        <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                            {{ $share($dre['cmv_total']) }}
                            @if ($prev)
                                · Ant: − {{ $money($prev['cmv_total']) }}
                            @endif
                        </p>
                    </div>
                    <span class="shrink-0 text-sm font-bold text-warning-600 dark:text-warning-400">− {{ $money($dre['cmv_total']) }}</span>
                </div>

                {{-- (=) Margem de Contribuição --}}
                <div class="flex items-center justify-between gap-3 bg-gray-50 p-4 dark:bg-white/5">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-gray-950 dark:text-white">(=) Margem de Contribuição</p>
                        <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                            {{ $pct($dre['contribution_margin_pct']) }}
                            @if ($prev)
                                · Ant: {{ $money($prev['gross_revenue'] - $prev['commissions_total'] - $prev['cmv_total']) }}
                            @endif
                        </p>
                    </div>
                    <span class="shrink-0 text-sm font-black text-gray-950 dark:text-white">{{ $money($dre['contribution_margin']) }}</span>
                </div>

                {{-- (−) Despesas Operacionais --}}
                <div x-data="{ open: false }" class="bg-danger-50/40 dark:bg-danger-500/5">
                    <button
                        type="button"
                        @click="open = !open"
                        class="flex w-full items-center justify-between gap-3 p-4 text-left"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-gray-950 dark:text-white">(−) Despesas Operacionais</p>
                            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                                {{ $share($dre['operating_expenses_total']) }} · {{ $dre['paid_payables_count'] }} paga(s)
                                @if ($prev)
                                    · Ant: − {{ $money($prev['operating_expenses_total']) }}
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="text-sm font-black text-danger-600 dark:text-danger-400">− {{ $money($dre['operating_expenses_total']) }}</span>
                            <x-filament::icon
                                icon="heroicon-m-chevron-down"
                                class="h-4 w-4 text-gray-400 transition-transform"
                                x-bind:class="open ? 'rotate-180' : ''"
                            />
                        </div>
                    </button>
                    <div x-show="open" x-cloak class="space-y-2 border-t border-gray-200/70 bg-white/70 px-4 py-3 text-xs dark:border-white/5 dark:bg-gray-950/40">
                        @forelse ($dre['expenses_by_category'] as $row)
                            <div class="flex items-center justify-between gap-2 text-gray-600 dark:text-gray-300">
                                <span class="truncate">
                                    {{ $row['category'] }}
                                    <span class="text-gray-400">({{ $row['count'] }})</span>
                                </span>
                                <span class="shrink-0 font-semibold">
                                    − {{ $money($row['total']) }}
                                    <span class="font-normal text-gray-400">({{ $pct($row['share_of_revenue_pct']) }})</span>
                                </span>
                            </div>
                        @empty
                            <p class="italic text-gray-500 dark:text-gray-400">
                                Nenhuma despesa operacional paga registrada nesta competência.
                            </p>
                        @endforelse
                    </div>
                </div>

                {{-- (=) Lucro Líquido Real --}}
                <div class="flex items-center justify-between gap-3 bg-primary-50/60 p-4 dark:bg-primary-500/10">
                    <div class="min-w-0">
                        <p class="text-sm font-black text-gray-950 dark:text-white">(=) Lucro Líquido Real</p>
                        <p class="mt-0.5 text-[11px] text-gray-600 dark:text-gray-300">
                            Margem {{ $pct($dre['net_margin_pct']) }}
                            @if ($prev)
                                · Ant: {{ $money($prev['net_profit']) }}
                            @endif
                        </p>
                    </div>
                    <span class="shrink-0 text-base font-black {{ $dre['net_profit'] >= 0 ? 'text-primary-600 dark:text-primary-400' : 'text-danger-600 dark:text-danger-400' }}">
                        {{ $money($dre['net_profit']) }}
                    </span>
                </div>
            </div>

            {{-- Visão Desktop / Impressão --}}
            <div class="hidden overflow-x-auto sm:block print:block">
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
