<x-filament-panels::page>
    @php
        $shop = $this->barbershop;
        $status = $shop?->whatsapp_status ?? 'disconnected';
        $isConnected = $shop?->isWhatsAppConnected() ?? false;
    @endphp

    @if (! $this->isEvolutionConfigured)
        <x-filament::section>
            <div class="flex items-start gap-3 text-sm text-amber-600 dark:text-amber-400">
                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-5 w-5 shrink-0 mt-0.5" />
                <div>
                    <p class="font-semibold">Integração Evolution API ainda não configurada no servidor.</p>
                    <p class="mt-1 text-gray-600 dark:text-gray-400">
                        Defina as variáveis <code>EVOLUTION_API_URL</code> e <code>EVOLUTION_API_KEY</code> no ambiente para liberar a conexão via QR Code e os disparos automáticos.
                    </p>
                </div>
            </div>
        </x-filament::section>
    @elseif (! $this->canUseWhatsApp)
        <x-filament::section>
            <div class="flex items-start gap-3 text-sm text-amber-600 dark:text-amber-400">
                <x-filament::icon icon="heroicon-o-lock-closed" class="h-5 w-5 shrink-0 mt-0.5" />
                <div>
                    <p class="font-semibold">Automação de WhatsApp não inclusa no plano atual.</p>
                    <p class="mt-1 text-gray-600 dark:text-gray-400">
                        Faça upgrade na página <strong>Planos de licenciamento</strong> para conectar o WhatsApp da barbearia e enviar lembretes automáticos.
                    </p>
                </div>
            </div>
        </x-filament::section>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Conexão da Instância WhatsApp --}}
        <x-filament::section class="lg:col-span-1">
            <x-slot name="heading">
                Conexão do WhatsApp
            </x-slot>
            <x-slot name="description">
                Cada barbearia conecta seu próprio número via QR Code.
            </x-slot>

            <div class="space-y-4">
                <div class="flex items-center justify-between rounded-lg border border-gray-200 dark:border-white/10 p-3">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Status</span>
                    @if ($isConnected)
                        <x-filament::badge color="success">Conectado</x-filament::badge>
                    @elseif ($status === 'connecting')
                        <x-filament::badge color="warning">Aguardando QR Code</x-filament::badge>
                    @else
                        <x-filament::badge color="gray">Desconectado</x-filament::badge>
                    @endif
                </div>

                @if ($shop?->whatsapp_connected_at && $isConnected)
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Conectado desde {{ $shop->whatsapp_connected_at->format('d/m/Y H:i') }}
                    </p>
                @endif

                @if ($qrCodeBase64 && ! $isConnected)
                    <div class="flex flex-col items-center gap-3 rounded-xl border border-amber-500/30 bg-white p-4">
                        <img src="{{ $qrCodeBase64 }}" alt="QR Code WhatsApp" class="h-56 w-56 rounded-lg object-contain" />
                        @if ($pairingCode)
                            <p class="text-xs font-mono text-gray-700">
                                Código de pareamento: <strong>{{ $pairingCode }}</strong>
                            </p>
                        @endif
                        <p class="text-center text-xs text-gray-600">
                            No celular da barbearia, abra o WhatsApp &rarr; <strong>Dispositivos conectados</strong> &rarr; <strong>Conectar dispositivo</strong> e aponte a câmera.
                        </p>
                    </div>
                @endif

                <div class="flex flex-wrap gap-2">
                    @if (! $isConnected)
                        <x-filament::button
                            wire:click="connectWhatsApp"
                            wire:loading.attr="disabled"
                            :disabled="! $this->isEvolutionConfigured || ! $this->canUseWhatsApp"
                            icon="heroicon-o-qr-code"
                            color="primary"
                        >
                            {{ $qrCodeBase64 ? 'Gerar novo QR Code' : 'Conectar WhatsApp' }}
                        </x-filament::button>
                    @endif

                    <x-filament::button
                        wire:click="refreshConnectionStatus"
                        wire:loading.attr="disabled"
                        :disabled="! $this->isEvolutionConfigured || ! $this->canUseWhatsApp"
                        icon="heroicon-o-arrow-path"
                        color="gray"
                    >
                        Verificar status
                    </x-filament::button>

                    @if ($isConnected)
                        <x-filament::button
                            wire:click="disconnectWhatsApp"
                            wire:confirm="Deseja desconectar o WhatsApp desta barbearia?"
                            icon="heroicon-o-power"
                            color="danger"
                            outlined
                        >
                            Desconectar
                        </x-filament::button>
                    @endif
                </div>

                @if ($isConnected)
                    <div class="border-t border-gray-200 dark:border-white/10 pt-4 space-y-2">
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">
                            Enviar mensagem de teste
                        </label>
                        <div class="flex gap-2">
                            <input
                                type="text"
                                wire:model="testPhone"
                                placeholder="(11) 99999-9999"
                                class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                            />
                            <x-filament::button wire:click="sendTestMessage" size="sm" color="success">
                                Testar
                            </x-filament::button>
                        </div>
                        @error('testPhone')
                            <p class="text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>
        </x-filament::section>

        {{-- Regras de Automação e Templates --}}
        <x-filament::section class="lg:col-span-2">
            <x-slot name="heading">
                Disparos Automáticos e Autoatendimento
            </x-slot>
            <x-slot name="description">
                Configure o que será enviado automaticamente aos clientes e as regras para cancelamento/reagendamento pelo link.
            </x-slot>

            <form wire:submit="saveSettings" class="space-y-6">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="flex items-start gap-3 rounded-lg border border-gray-200 dark:border-white/10 p-3 cursor-pointer">
                        <input type="checkbox" wire:model="whatsappSendConfirmation" class="mt-1 rounded border-gray-300 text-amber-600 focus:ring-amber-500" />
                        <div>
                            <span class="block text-sm font-medium text-gray-900 dark:text-white">Confirmação ao agendar</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Envia mensagem imediata com o resumo e link do horário.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 rounded-lg border border-gray-200 dark:border-white/10 p-3 cursor-pointer">
                        <input type="checkbox" wire:model="whatsappSendReminder" class="mt-1 rounded border-gray-300 text-amber-600 focus:ring-amber-500" />
                        <div>
                            <span class="block text-sm font-medium text-gray-900 dark:text-white">Lembrete antes do horário</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Reduz faltas avisando o cliente antes do corte.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 rounded-lg border border-gray-200 dark:border-white/10 p-3 cursor-pointer">
                        <input type="checkbox" wire:model="whatsappSendRating" class="mt-1 rounded border-gray-300 text-amber-600 focus:ring-amber-500" />
                        <div>
                            <span class="block text-sm font-medium text-gray-900 dark:text-white">Avaliação pós-atendimento</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Envia link de 1 a 5 estrelas após concluir no checkout.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 rounded-lg border border-gray-200 dark:border-white/10 p-3 cursor-pointer">
                        <input type="checkbox" wire:model="allowClientSelfService" class="mt-1 rounded border-gray-300 text-amber-600 focus:ring-amber-500" />
                        <div>
                            <span class="block text-sm font-medium text-gray-900 dark:text-white">Cliente pode reagendar/cancelar</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Libera autoatendimento pelo link enviado no WhatsApp.</span>
                        </div>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Enviar lembrete com quantas horas de antecedência?
                        </label>
                        <select
                            wire:model="whatsappReminderHours"
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-gray-900 dark:text-white"
                        >
                            <option value="1">1 hora antes</option>
                            <option value="2">2 horas antes (Recomendado)</option>
                            <option value="3">3 horas antes</option>
                            <option value="4">4 horas antes</option>
                            <option value="12">12 horas antes</option>
                            <option value="24">24 horas antes</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Antecedência mínima para cliente cancelar/reagendar
                        </label>
                        <select
                            wire:model="clientCancelMinHours"
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-gray-900 dark:text-white"
                        >
                            <option value="0">Sem limite (até o horário)</option>
                            <option value="1">1 hora antes</option>
                            <option value="2">2 horas antes (Recomendado)</option>
                            <option value="4">4 horas antes</option>
                            <option value="12">12 horas antes</option>
                            <option value="24">24 horas antes</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-4 border-t border-gray-200 dark:border-white/10 pt-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Modelos de Mensagem</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Variáveis disponíveis: <code>{cliente}</code>, <code>{barbearia}</code>, <code>{servico}</code>, <code>{profissional}</code>, <code>{data}</code>, <code>{hora}</code>, <code>{link}</code>, <code>{link_avaliacao}</code>.
                            </p>
                        </div>
                        <x-filament::button type="button" wire:click="restoreDefaultTemplates" size="xs" color="gray" outlined>
                            Restaurar padrão
                        </x-filament::button>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Mensagem de Confirmação
                        </label>
                        <textarea
                            wire:model="confirmationTemplate"
                            rows="4"
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                        ></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Mensagem de Lembrete
                        </label>
                        <textarea
                            wire:model="reminderTemplate"
                            rows="4"
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                        ></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Mensagem de Avaliação Pós-Atendimento
                        </label>
                        <textarea
                            wire:model="ratingTemplate"
                            rows="3"
                            class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                        ></textarea>
                    </div>
                </div>

                <div class="flex justify-end">
                    <x-filament::button type="submit" icon="heroicon-o-check" color="primary">
                        Salvar configurações
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>
    </div>
</x-filament-panels::page>
