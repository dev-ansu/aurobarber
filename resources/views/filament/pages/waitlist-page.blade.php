<x-filament-panels::page>
    @php
        $entries = $this->entries;
    @endphp

    <div class="space-y-6">
        <x-filament::section>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">Clientes aguardando vaga</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Quando um horário abrir por cancelamento, avise o próximo cliente da fila em 1 clique.
                    </p>
                </div>

                <div class="inline-flex flex-wrap items-center gap-1 rounded-lg bg-gray-100 p-1 dark:bg-white/5">
                    @foreach ([
                        'waiting' => 'Aguardando',
                        'notified' => 'Avisados',
                        'booked' => 'Agendados',
                        'all' => 'Todos',
                    ] as $key => $label)
                        <x-filament::button
                            size="xs"
                            :color="$statusFilter === $key ? 'primary' : 'gray'"
                            wire:click="$set('statusFilter', '{{ $key }}')"
                        >
                            {{ $label }}
                        </x-filament::button>
                    @endforeach
                </div>
            </div>
        </x-filament::section>

        <section class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="overflow-x-auto">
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
