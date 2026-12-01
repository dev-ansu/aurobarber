@php
    $shop = $this->barbershop;
    $status = $shop?->whatsapp_status ?? 'disconnected';
    $isConnected = $shop?->isWhatsAppConnected() ?? false;
    $qrCodeBase64 = $this->qrCodeBase64;
    $pairingCode = $this->pairingCode;
@endphp

<div class="space-y-5">
    @if ($this->isDemoBarbershop)
        <div class="rounded-xl border border-amber-400/40 bg-amber-500/10 p-4 text-sm text-amber-200">
            <p class="font-semibold text-amber-300">Modo Demonstração — WhatsApp Simulado</p>
            <p class="mt-1 opacity-90">
                Você pode explorar as regras de automação e editar os modelos de mensagem, mas a conexão via QR Code e os disparos reais de WhatsApp ficam bloqueados neste ambiente para evitar abusos.
                <a href="{{ url('/comecar') }}" target="_blank" class="underline font-semibold text-amber-300 hover:text-amber-200">Crie seu teste grátis de 14 dias</a> para conectar o número da sua barbearia.
            </p>
        </div>
    @elseif (! $this->isEvolutionConfigured)
        <div class="rounded-xl border border-warning-300 bg-warning-50 p-4 text-sm text-warning-900 dark:border-warning-700/60 dark:bg-warning-950/30 dark:text-warning-200">
            <p class="font-semibold">Integração Evolution API ainda não configurada no servidor.</p>
            <p class="mt-1 opacity-90">
                Defina <code>EVOLUTION_API_URL</code> e <code>EVOLUTION_API_KEY</code> no ambiente para liberar a conexão via QR Code e os disparos automáticos.
            </p>
        </div>
    @elseif (! $this->canUseWhatsApp)
        <div class="rounded-xl border border-warning-300 bg-warning-50 p-4 text-sm text-warning-900 dark:border-warning-700/60 dark:bg-warning-950/30 dark:text-warning-200">
            <p class="font-semibold">Automação de WhatsApp não inclusa no plano atual.</p>
            <p class="mt-1 opacity-90">
                Faça upgrade na página <strong>Planos de licenciamento</strong> para conectar o WhatsApp da barbearia e enviar lembretes automáticos.
            </p>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 p-4 dark:border-white/10">
        <div>
            <p class="text-sm font-semibold text-gray-900 dark:text-white">Status da conexão</p>
            @if ($shop?->whatsapp_connected_at && $isConnected)
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Conectado desde {{ $shop->whatsapp_connected_at->format('d/m/Y H:i') }}
                </p>
            @else
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Escaneie o QR Code com o WhatsApp da barbearia para ativar os envios automáticos.
                </p>
            @endif
        </div>

        @if ($isConnected)
            <x-filament::badge color="success" size="lg">Conectado</x-filament::badge>
        @elseif ($status === 'connecting')
            <x-filament::badge color="warning" size="lg">Aguardando QR Code</x-filament::badge>
        @else
            <x-filament::badge color="gray" size="lg">Desconectado</x-filament::badge>
        @endif
    </div>

    @if ($qrCodeBase64 && ! $isConnected)
        <div class="flex flex-col items-center gap-3 rounded-xl border border-primary-500/30 bg-white p-6">
            <img src="{{ $qrCodeBase64 }}" alt="QR Code WhatsApp" class="h-60 w-60 rounded-lg object-contain" />
            @if ($pairingCode)
                <p class="text-xs font-mono text-gray-700">
                    Código de pareamento: <strong>{{ $pairingCode }}</strong>
                </p>
            @endif
            <p class="max-w-md text-center text-xs text-gray-600">
                No celular da barbearia, abra o WhatsApp &rarr; <strong>Dispositivos conectados</strong> &rarr; <strong>Conectar dispositivo</strong> e aponte a câmera.
            </p>
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-3">
        @if (! $isConnected)
            <x-filament::button
                type="button"
                wire:click="connectWhatsApp"
                wire:loading.attr="disabled"
                :disabled="! $this->isEvolutionConfigured || ! $this->canUseWhatsApp"
                icon="heroicon-m-qr-code"
                color="primary"
            >
                {{ $qrCodeBase64 ? 'Gerar novo QR Code' : 'Conectar WhatsApp' }}
            </x-filament::button>
        @endif

        <x-filament::button
            type="button"
            wire:click="refreshConnectionStatus"
            wire:loading.attr="disabled"
            :disabled="! $this->isEvolutionConfigured || ! $this->canUseWhatsApp"
            icon="heroicon-m-arrow-path"
            color="gray"
        >
            Verificar status
        </x-filament::button>

        @if ($isConnected)
            <x-filament::button
                type="button"
                wire:click="disconnectWhatsApp"
                wire:confirm="Deseja desconectar o WhatsApp desta barbearia?"
                icon="heroicon-m-power"
                color="danger"
                outlined
            >
                Desconectar
            </x-filament::button>
        @endif
    </div>

    @if ($isConnected)
        <div class="space-y-2 border-t border-gray-200 pt-4 dark:border-white/10">
            <label for="whatsapp-test-phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                Enviar mensagem de teste
            </label>
            <div class="flex flex-col gap-2 sm:flex-row">
                <input
                    id="whatsapp-test-phone"
                    type="text"
                    wire:model="testPhone"
                    placeholder="(11) 99999-9999"
                    class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                />
                <x-filament::button type="button" wire:click="sendTestMessage" color="success" icon="heroicon-m-paper-airplane">
                    Enviar teste
                </x-filament::button>
            </div>
            @error('testPhone')
                <p class="text-xs text-danger-600">{{ $message }}</p>
            @enderror
        </div>
    @endif
</div>
