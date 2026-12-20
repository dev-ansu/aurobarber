<x-filament-panels::page>
    @php
        $entries = $this->entries;
    @endphp

    <div class="space-y-4 sm:space-y-6">
        <x-filament::section>
            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:gap-4">
                <div>
                    <h2 class="text-base font-bold text-gray-950 dark:text-white">Clientes aguardando vaga</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 sm:text-sm">
                        Quando um horário abrir por cancelamento, avise o próximo cliente da fila em 1 clique.
                    </p>
                </div>

                <div class="auro-no-scrollbar -mx-1 flex items-center gap-1.5 overflow-x-auto px-1 pb-0.5 sm:mx-0 sm:rounded-lg sm:bg-gray-100 sm:p-1 sm:dark:bg-white/5">
                    @foreach ([
                        'waiting' => 'Aguardando',
                        'notified' => 'Avisados',
                        'booked' => 'Agendados',
                        'all' => 'Todos',
                    ] as $key => $label)
                        <x-filament::button
                            size="xs"
                            class="shrink-0"
                            :color="$statusFilter === $key ? 'primary' : 'gray'"
                            wire:click="$set('statusFilter', '{{ $key }}')"
                        >
                            {{ $label }}
                        </x-filament::button>
                    @endforeach
                </div>
            </div>
        </x-filament::section>

        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            {{-- Cartões Mobile-First sem rolagem horizontal --}}
            <div class="divide-y divide-gray-200 dark:divide-white/10 sm:hidden">
                @forelse ($entries as $entry)
                    @php
                        $statusColor = match ($entry->status) {
                            'waiting' => 'warning',
                            'notified' => 'info',
                            'booked' => 'success',
                            default => 'gray',
                        };
                        $statusLabel = match ($entry->status) {
                            'waiting' => 'Aguardando',
                            'notified' => 'Avisado',
                            'booked' => 'Agendado',
                            'cancelled' => 'Cancelado',
                            default => ucfirst((string) $entry->status),
                        };
                    @endphp
                    <article class="space-y-2.5 p-3.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-gray-950 dark:text-white">{{ $entry->client_name }}</p>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $entry->desired_date?->format('d/m/Y') }} · {{ $entry->periodLabel() }} · {{ $entry->maskedPhone() }}
                                </p>
                            </div>
                            <x-filament::badge :color="$statusColor">{{ $statusLabel }}</x-filament::badge>
                        </div>

                        <div class="text-xs text-gray-600 dark:text-gray-300">
                            <span class="font-medium">{{ $entry->professional?->display_name ?? 'Qualquer profissional' }}</span>
                            @if ($entry->service)
                                <span class="text-gray-400"> · {{ $entry->service->name }}</span>
                            @endif
                        </div>

                        @if (in_array($entry->status, ['waiting', 'notified'], true))
                            <div class="grid grid-cols-3 gap-1.5 border-t border-gray-100 pt-2.5 dark:border-white/10">
                                <x-filament::button
                                    size="xs"
                                    color="success"
                                    icon="heroicon-m-chat-bubble-left-right"
                                    class="justify-center"
                                    wire:click="notifyEntry({{ $entry->id }})"
                                >
                                    Avisar
                                </x-filament::button>
                                <x-filament::button
                                    size="xs"
                                    color="primary"
                                    class="justify-center"
                                    wire:click="markBooked({{ $entry->id }})"
                                >
                                    Agendou
                                </x-filament::button>
                                <x-filament::button
                                    size="xs"
                                    color="gray"
                                    class="justify-center"
                                    wire:click="cancelEntry({{ $entry->id }})"
                                >
                                    Remover
                                </x-filament::button>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                        Nenhum cliente na lista de espera para o filtro selecionado.
                    </div>
                @endforelse
            </div>

            {{-- Tabela completa Desktop --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full divide-y divide-gray-200 text-left text-sm dark:divide-white/10">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500 dark:bg-white/5 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3 font-medium">Data desejada</th>
                            <th class="px-4 py-3 font-medium">Turno</th>
                            <th class="px-4 py-3 font-medium">Cliente</th>
                            <th class="px-4 py-3 font-medium">Telefone</th>
                            <th class="px-4 py-3 font-medium">Profissional / Serviço</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 text-right font-medium">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @forelse ($entries as $entry)
                            @php
                                $statusColor = match ($entry->status) {
                                    'waiting' => 'warning',
                                    'notified' => 'info',
                                    'booked' => 'success',
                                    default => 'gray',
                                };
                                $statusLabel = match ($entry->status) {
                                    'waiting' => 'Aguardando',
                                    'notified' => 'Avisado',
                                    'booked' => 'Agendado',
                                    'cancelled' => 'Cancelado',
                                    default => ucfirst((string) $entry->status),
                                };
                            @endphp
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/5">
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-950 dark:text-white">
                                    {{ $entry->desired_date?->format('d/m/Y') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $entry->periodLabel() }}
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-950 dark:text-white">
                                    {{ $entry->client_name }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $entry->maskedPhone() }}
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                    <div>{{ $entry->professional?->display_name ?? 'Qualquer profissional' }}</div>
                                    @if ($entry->service)
                                        <div class="text-xs text-gray-400">{{ $entry->service->name }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <x-filament::badge :color="$statusColor">{{ $statusLabel }}</x-filament::badge>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if (in_array($entry->status, ['waiting', 'notified'], true))
                                            <x-filament::button
                                                size="xs"
                                                color="success"
                                                icon="heroicon-m-chat-bubble-left-right"
                                                wire:click="notifyEntry({{ $entry->id }})"
                                            >
                                                Avisar
                                            </x-filament::button>
                                            <x-filament::button
                                                size="xs"
                                                color="primary"
                                                wire:click="markBooked({{ $entry->id }})"
                                            >
                                                Agendou
                                            </x-filament::button>
                                            <x-filament::button
                                                size="xs"
                                                color="gray"
                                                wire:click="cancelEntry({{ $entry->id }})"
                                            >
                                                Remover
                                            </x-filament::button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Nenhum cliente na lista de espera para o filtro selecionado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
