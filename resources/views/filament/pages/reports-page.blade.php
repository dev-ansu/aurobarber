<x-filament-panels::page>
    @php
        $ranking = $this->barbersRanking;
        $services = $this->topServices;
        $absent = $this->absentClients;
    @endphp

    <div class="space-y-4 sm:space-y-6">
        {{-- TOOLBAR (Mobile-First) --}}
        <x-filament::section>
            <div class="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center lg:justify-between">
                <div class="flex flex-col gap-2.5 lg:flex-row lg:flex-wrap lg:items-center lg:gap-3">
                    <div class="grid w-full grid-cols-3 gap-1 rounded-xl bg-gray-100 p-1 dark:bg-white/5 lg:inline-flex lg:w-auto lg:rounded-lg">
                        <x-filament::button
                            size="xs"
                            class="justify-center"
                            :color="$periodPreset === 'month' ? 'primary' : 'gray'"
                            wire:click="applyPreset('month')"
                        >
                            Este Mês
                        </x-filament::button>
                        <x-filament::button
                            size="xs"
                            class="justify-center"
                            :color="$periodPreset === '30days' ? 'primary' : 'gray'"
                            wire:click="applyPreset('30days')"
                        >
                            30 Dias
                        </x-filament::button>
                        <x-filament::button
                            size="xs"
                            class="justify-center"
                            :color="$periodPreset === 'year' ? 'primary' : 'gray'"
                            wire:click="applyPreset('year')"
                        >
                            Este Ano
                        </x-filament::button>
                    </div>

                    <div class="grid w-full grid-cols-2 gap-2 lg:flex lg:w-auto lg:items-center">
                        <input
                            type="date"
                            wire:model.live="startDate"
                            aria-label="Data inicial"
                            class="block h-10 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-base font-medium text-gray-950 shadow-sm outline-none transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-white/5 dark:text-white lg:h-9 lg:w-auto lg:rounded-lg lg:px-3 lg:text-sm"
                        />
                        <span class="hidden text-xs text-gray-500 dark:text-gray-400 lg:inline">até</span>
                        <input
                            type="date"
                            wire:model.live="endDate"
                            aria-label="Data final"
                            class="block h-10 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-base font-medium text-gray-950 shadow-sm outline-none transition focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-white/10 dark:bg-white/5 dark:text-white lg:h-9 lg:w-auto lg:rounded-lg lg:px-3 lg:text-sm"
                        />
                    </div>
                </div>

                <div class="text-xs text-gray-500 dark:text-gray-400">
                    Período:
                    <strong class="font-semibold text-gray-950 dark:text-white">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}</strong>
                    a
                    <strong class="font-semibold text-gray-950 dark:text-white">{{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</strong>
                </div>
            </div>
        </x-filament::section>

        {{-- ABAS (faixa horizontal deslizável no mobile) --}}
        <div class="auro-no-scrollbar -mx-1 flex items-center gap-1 overflow-x-auto border-b border-gray-200 px-1 dark:border-white/10 sm:mx-0 sm:gap-2 sm:px-0">
            <button
                type="button"
                wire:click="$set('activeTab', 'ranking')"
                @class([
                    'shrink-0 whitespace-nowrap border-b-2 px-3.5 py-2.5 text-xs font-semibold transition sm:px-4 sm:text-sm',
                    'border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $activeTab === 'ranking',
                    'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200' => $activeTab !== 'ranking',
                ])
            >
                🏆 Ranking da Equipe
            </button>
            <button
                type="button"
                wire:click="$set('activeTab', 'services')"
                @class([
                    'shrink-0 whitespace-nowrap border-b-2 px-3.5 py-2.5 text-xs font-semibold transition sm:px-4 sm:text-sm',
                    'border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $activeTab === 'services',
                    'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200' => $activeTab !== 'services',
                ])
            >
                ✂️ Serviços Mais Lucrativos
            </button>
            <button
                type="button"
                wire:click="$set('activeTab', 'absent')"
                @class([
                    'shrink-0 whitespace-nowrap border-b-2 px-3.5 py-2.5 text-xs font-semibold transition sm:px-4 sm:text-sm',
                    'border-primary-600 text-primary-600 dark:border-primary-400 dark:text-primary-400' => $activeTab === 'absent',
                    'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200' => $activeTab !== 'absent',
                ])
            >
                📱 Clientes Ausentes
            </button>
        </div>

        {{-- ABA 1: RANKING DA EQUIPE --}}
        @if ($activeTab === 'ranking')
            <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                @if ($ranking->isEmpty())
                    <div class="flex flex-col items-center justify-center gap-2 px-6 py-14 text-center">
                        <span class="text-3xl">💈</span>
                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Nenhum atendimento apurado para este período.</p>
                    </div>
                @else
                    {{-- Cartões Mobile-First --}}
                    <div class="divide-y divide-gray-200 dark:divide-white/10 sm:hidden">
                        @foreach ($ranking as $index => $item)
                            @php
                                $rankNum = $index + 1;
                                $rankBadgeClass = match ($rankNum) {
                                    1 => 'bg-primary-500 text-gray-950 shadow-sm',
                                    2 => 'bg-gray-300 text-gray-950 dark:bg-gray-400',
                                    3 => 'bg-amber-700 text-white',
                                    default => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300',
                                };
                                $medal = match ($rankNum) {
                                    1 => '🥇',
                                    2 => '🥈',
                                    3 => '🥉',
                                    default => '#' . $rankNum,
                                };
                            @endphp
                            <article class="space-y-2.5 p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $rankBadgeClass }}">
                                            {{ $medal }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-gray-950 dark:text-white">{{ $item['professional']->display_name }}</p>
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400">Comissão de {{ number_format($item['professional']->commission_rate, 0) }}%</p>
                                        </div>
                                    </div>
                                    <span class="shrink-0 text-sm font-black text-primary-600 dark:text-primary-400">
                                        R$ {{ number_format($item['total_gross'], 2, ',', '.') }}
                                    </span>
                                </div>
                                <div class="grid grid-cols-3 gap-2 rounded-xl bg-gray-50 p-2.5 text-xs dark:bg-white/5">
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase text-gray-400">Cortes</p>
                                        <p class="mt-0.5 font-bold text-gray-950 dark:text-white">{{ $item['count'] }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase text-gray-400">Comissão</p>
                                        <p class="mt-0.5 font-bold text-success-600 dark:text-success-400">R$ {{ number_format($item['total_commission'], 2, ',', '.') }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-[10px] font-semibold uppercase text-gray-400">Ticket</p>
                                        <p class="mt-0.5 font-bold text-gray-700 dark:text-gray-200">R$ {{ number_format($item['avg_ticket'], 2, ',', '.') }}</p>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    {{-- Tabela Desktop --}}
                    <div class="hidden overflow-x-auto sm:block">
                        <table class="w-full divide-y divide-gray-200 text-left text-sm dark:divide-white/5">
                            <thead class="bg-gray-50 dark:bg-white/5">
                                <tr>
                                    <th class="w-20 px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Posição</th>
                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Profissional</th>
                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Cortes Realizados</th>
                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Faturamento Bruto</th>
                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Comissão Gerada</th>
                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Ticket Médio</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                                @foreach ($ranking as $index => $item)
                                    @php
                                        $rankNum = $index + 1;
                                        $rankBadgeClass = match ($rankNum) {
                                            1 => 'bg-primary-500 text-gray-950 shadow-sm',
                                            2 => 'bg-gray-300 text-gray-950 dark:bg-gray-400',
                                            3 => 'bg-amber-700 text-white',
                                            default => 'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300',
                                        };
                                        $medal = match ($rankNum) {
                                            1 => '🥇',
                                            2 => '🥈',
                                            3 => '🥉',
                                            default => '#' . $rankNum,
                                        };
                                    @endphp
                                    <tr class="transition hover:bg-gray-50 dark:hover:bg-white/5">
                                        <td class="px-4 py-3">
                                            <span class="inline-flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold {{ $rankBadgeClass }}">
                                                {{ $medal }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-gray-950 dark:text-white">{{ $item['professional']->display_name }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">Comissão de {{ number_format($item['professional']->commission_rate, 0) }}%</div>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 font-semibold text-gray-950 dark:text-white">
                                            {{ $item['count'] }} corte(s)
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-base font-bold text-primary-600 dark:text-primary-400">
                                            R$ {{ number_format($item['total_gross'], 2, ',', '.') }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 font-semibold text-success-600 dark:text-success-400">
                                            R$ {{ number_format($item['total_commission'], 2, ',', '.') }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-gray-600 dark:text-gray-300">
                                            R$ {{ number_format($item['avg_ticket'], 2, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @elseif ($activeTab === 'services')
            {{-- ABA 2: SERVIÇOS MAIS LUCRATIVOS --}}
            <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                @if ($services->isEmpty())
                    <div class="flex flex-col items-center justify-center gap-2 px-6 py-14 text-center">
                        <span class="text-3xl">✂️</span>
                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Nenhum serviço registrado neste período.</p>
                    </div>
                @else
                    {{-- Cartões Mobile-First --}}
                    <div class="divide-y divide-gray-200 dark:divide-white/10 sm:hidden">
                        @foreach ($services as $s)
                            <article class="flex items-center justify-between gap-3 p-3.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-gray-950 dark:text-white">{{ $s['name'] }}</p>
                                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                        {{ $s['count'] }} vez(es) · Média R$ {{ number_format($s['avg_price'], 2, ',', '.') }}
                                    </p>
                                </div>
                                <span class="shrink-0 text-sm font-black text-primary-600 dark:text-primary-400">
                                    R$ {{ number_format($s['total_revenue'], 2, ',', '.') }}
                                </span>
                            </article>
                        @endforeach
                    </div>

                    {{-- Tabela Desktop --}}
                    <div class="hidden overflow-x-auto sm:block">
                        <table class="w-full divide-y divide-gray-200 text-left text-sm dark:divide-white/5">
                            <thead class="bg-gray-50 dark:bg-white/5">
                                <tr>
                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Serviço</th>
                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Quantidade Realizada</th>
                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Faturamento Total</th>
                                    <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Preço Médio</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                                @foreach ($services as $s)
                                    <tr class="transition hover:bg-gray-50 dark:hover:bg-white/5">
                                        <td class="px-4 py-3 font-semibold text-gray-950 dark:text-white">
                                            {{ $s['name'] }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-950 dark:text-white">
                                            {{ $s['count'] }} vez(es)
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-base font-bold text-primary-600 dark:text-primary-400">
                                            R$ {{ number_format($s['total_revenue'], 2, ',', '.') }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-gray-600 dark:text-gray-300">
                                            R$ {{ number_format($s['avg_price'], 2, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @else
            {{-- ABA 3: RECUPERAÇÃO DE CLIENTES (CLIENTES AUSENTES) --}}
            <div class="space-y-4">
                <div class="rounded-xl border border-warning-500/30 bg-warning-50 px-4 py-3 text-sm text-warning-900 dark:bg-warning-500/10 dark:text-warning-200">
                    💡 <strong>Oportunidade de Receita:</strong> Estes clientes já conhecem seu trabalho, mas não cortam o cabelo há mais de <strong>{{ $absentDays }} dias</strong>. Clique no botão de WhatsApp para enviar uma mensagem personalizada de retorno com 1 clique!
                </div>

                <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    @if ($absent->isEmpty())
                        <div class="flex flex-col items-center justify-center gap-2 px-6 py-14 text-center">
                            <span class="text-3xl">🎉</span>
                            <p class="text-sm font-semibold text-success-600 dark:text-success-400">Excelente! Nenhum cliente ausente há mais de {{ $absentDays }} dias.</p>
                        </div>
                    @else
                        {{-- Cartões Mobile-First --}}
                        <div class="divide-y divide-gray-200 dark:divide-white/10 sm:hidden">
                            @foreach ($absent as $c)
                                <article class="space-y-2.5 p-3.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-gray-950 dark:text-white">{{ $c['client_name'] }}</p>
                                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                                {{ $c['client_phone'] }} · {{ $c['total_cuts'] }} corte(s)
                                            </p>
                                        </div>
                                        <x-filament::badge color="danger" class="shrink-0">
                                            {{ $c['days_away'] }}d ausente
                                        </x-filament::badge>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                                        <span>Último: <strong class="text-gray-800 dark:text-gray-200">{{ $c['last_appointment']->format('d/m/Y') }}</strong></span>
                                        @if ($c['whatsapp_url'])
                                            <x-filament::button
                                                tag="a"
                                                href="{{ $c['whatsapp_url'] }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                size="xs"
                                                color="success"
                                                icon="heroicon-o-chat-bubble-left-right"
                                            >
                                                Chamar no WhatsApp
                                            </x-filament::button>
                                        @else
                                            <span class="text-[11px] text-gray-400">Contato protegido</span>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        {{-- Tabela Desktop --}}
                        <div class="hidden overflow-x-auto sm:block">
                            <table class="w-full divide-y divide-gray-200 text-left text-sm dark:divide-white/5">
                                <thead class="bg-gray-50 dark:bg-white/5">
                                    <tr>
                                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Cliente</th>
                                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Último Atendimento</th>
                                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Tempo Ausente</th>
                                        <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Total de Visitas Anteriores</th>
                                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">Ação no WhatsApp</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                                    @foreach ($absent as $c)
                                        <tr class="transition hover:bg-gray-50 dark:hover:bg-white/5">
                                            <td class="px-4 py-3">
                                                <div class="font-semibold text-gray-950 dark:text-white">{{ $c['client_name'] }}</div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $c['client_phone'] }}</div>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-700 dark:text-gray-200">
                                                {{ $c['last_appointment']->format('d/m/Y') }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3">
                                                <x-filament::badge color="danger">
                                                    ⚠️ {{ $c['days_away'] }} dias sem vir
                                                </x-filament::badge>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-gray-500 dark:text-gray-400">
                                                {{ $c['total_cuts'] }} corte(s) histórico(s)
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                                @if ($c['whatsapp_url'])
                                                    <x-filament::button
                                                        tag="a"
                                                        href="{{ $c['whatsapp_url'] }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        size="xs"
                                                        color="success"
                                                        icon="heroicon-o-chat-bubble-left-right"
                                                    >
                                                        Chamar no WhatsApp
                                                    </x-filament::button>
                                                @else
                                                    <span class="text-xs text-gray-500 dark:text-gray-400">Contato protegido</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
