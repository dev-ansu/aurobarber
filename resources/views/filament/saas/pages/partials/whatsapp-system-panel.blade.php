@php
    $status = $this->connectionStatus;
    $isConnected = $status === 'open';
    $qrCodeBase64 = $this->qrCodeBase64;
    $pairingCode = $this->pairingCode;
@endphp

<div class="space-y-5">
    @if (! $this->isEvolutionConfigured)
        <div class="rounded-xl border border-warning-300 bg-warning-50 p-4 text-sm text-warning-900 dark:border-warning-700/60 dark:bg-warning-950/30 dark:text-warning-200">
            <p class="font-semibold">Evolution API não configurada no servidor.</p>
            <p class="mt-1 opacity-90">
                Configure <code>EVOLUTION_API_URL</code> e <code>EVOLUTION_API_KEY</code> no <code>.env</code> para conectar.
            </p>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 p-4 dark:border-white/10">
        <div>
            <p class="text-sm font-semibold text-gray-900 dark:text-white">Status da Instância Global</p>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Salva automaticamente no banco (sem precisar editar <code>EVOLUTION_SYSTEM_INSTANCE</code> no <code>.env</code>).
            </p>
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
            <img src="{{ $qrCodeBase64 }}" alt="QR Code WhatsApp do Sistema" class="h-60 w-60 rounded-lg object-contain" />
            @if ($pairingCode)
                <p class="text-xs font-mono text-gray-700">
                    Código de pareamento: <strong>{{ $pairingCode }}</strong>
                </p>
            @endif
            <p class="max-w-md text-center text-xs text-gray-600">
                Abra o WhatsApp comercial da Aurosoft &rarr; <strong>Dispositivos conectados</strong> &rarr; <strong>Conectar dispositivo</strong> e escaneie o código.
            </p>
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-3">
        @if (! $isConnected)
            <x-filament::button
                type="submit"
                wire:loading.attr="disabled"
                :disabled="! $this->isEvolutionConfigured"
                icon="heroicon-m-qr-code"
                color="primary"
            >
                {{ $qrCodeBase64 ? 'Gerar novo QR Code' : 'Conectar WhatsApp do Sistema' }}
            </x-filament::button>
        @endif

        <x-filament::button
            type="button"
            wire:click="refreshStatus"
            wire:loading.attr="disabled"
            :disabled="! $this->isEvolutionConfigured"
            icon="heroicon-m-arrow-path"
            color="gray"
        >
            Verificar status
        </x-filament::button>

        @if ($isConnected)
            <x-filament::button
                type="button"
                wire:click="disconnectSystemWhatsApp"
                wire:confirm="Deseja desconectar o WhatsApp global do sistema?"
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
            <label for="saas-whatsapp-test-phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                Enviar mensagem de teste
            </label>
            <div class="flex flex-col gap-2 sm:flex-row">
                <input
                    id="saas-whatsapp-test-phone"
                    type="text"
                    wire:model="testPhone"
                    placeholder="(85) 99999-9999"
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
