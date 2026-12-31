<x-filament-panels::page>
    @php
        $entitlement = $this->entitlement;
        $shop = $this->barbershop;
        $priceFormatted = number_format($this->whatsAppModulePrice, 2, ',', '.');
    @endphp

    @if (! $this->canUseWhatsApp && ! $this->isDemoBarbershop)
        <div class="rounded-2xl border border-amber-500/30 bg-amber-500/5 p-6 sm:p-8 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-2 rounded-full bg-amber-500/15 px-3 py-1 text-xs font-semibold text-amber-600 dark:text-amber-300">
                        Módulo Adicional • WhatsApp & Automações
                    </div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                        Ative o Módulo WhatsApp na sua barbearia
                    </h2>
                    <p class="max-w-2xl text-sm text-gray-600 dark:text-gray-300">
                        O módulo de WhatsApp é <strong>incluso por padrão no Plano Pro</strong> e pode ser contratado à parte nos demais planos por
                        <strong>R$ {{ $priceFormatted }}/mês</strong>.
                    </p>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 text-sm text-gray-700 dark:text-gray-200">
                <div class="rounded-xl border border-gray-200/80 dark:border-white/10 bg-white/70 dark:bg-white/5 p-3.5">
                    <p class="font-semibold">Confirmação & Lembrete Anti-Falta</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Envio automático com o número próprio da sua barbearia via QR Code.</p>
                </div>
                <div class="rounded-xl border border-gray-200/80 dark:border-white/10 bg-white/70 dark:bg-white/5 p-3.5">
                    <p class="font-semibold">Avaliação 5★ & Aniversariantes</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Coleta automática de avaliações pós-atendimento e parabéns às 09h.</p>
                </div>
                <div class="rounded-xl border border-gray-200/80 dark:border-white/10 bg-white/70 dark:bg-white/5 p-3.5">
                    <p class="font-semibold">Resumo Diário & Alertas do Dono</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Fechamento diário às 21h, contas a vencer às 08h e OTP no Portal do Cliente.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <x-filament::button
                    type="button"
                    wire:click="requestWhatsAppModule"
                    wire:loading.attr="disabled"
                    :disabled="$this->hasRequestedWhatsAppModule"
                    color="primary"
                    icon="heroicon-m-plus-circle"
                >
                    {{ $this->hasRequestedWhatsAppModule ? 'Solicitação enviada' : 'Solicitar Módulo WhatsApp (R$ '.$priceFormatted.'/mês)' }}
                </x-filament::button>

                @if ($this->whatsAppRequestSupportUrl)
                    <x-filament::button
                        tag="a"
                        :href="$this->whatsAppRequestSupportUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        color="success"
                        outlined
                        icon="heroicon-m-chat-bubble-left-right"
                    >
                        Falar no WhatsApp
                    </x-filament::button>
                @endif

                @if ($shop)
                    <x-filament::button
                        tag="a"
                        :href="url('/'.$shop->id.'/planos-de-licenciamento')"
                        color="gray"
                        outlined
                        icon="heroicon-m-sparkles"
                    >
                        Ver Planos / Upgrade para o Pro
                    </x-filament::button>
                @endif
            </div>
        </div>
    @else
        @if ($this->canUseWhatsApp && ! $this->isDemoBarbershop)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-500/25 bg-emerald-500/5 px-4 py-3 text-xs text-emerald-700 dark:text-emerald-300">
                <span>
                    <strong>Módulo WhatsApp ativo:</strong> {{ $entitlement['reason'] ?? 'Liberado.' }}
                </span>
                @if (! empty($entitlement['expires_at']))
                    <span class="font-medium">
                        Válido até {{ $entitlement['expires_at']->format('d/m/Y') }}
                    </span>
                @endif
            </div>
        @endif

        <form wire:submit="saveSettings" class="space-y-6">
            {{ $this->form }}

            <div class="flex flex-wrap items-center justify-between gap-3">
                <x-filament::button
                    type="button"
                    wire:click="restoreDefaultTemplates"
                    color="gray"
                    outlined
                    icon="heroicon-m-arrow-uturn-left"
                >
                    Restaurar modelos padrão
                </x-filament::button>

                <x-filament::button type="submit" icon="heroicon-m-check">
                    Salvar configurações
                </x-filament::button>
            </div>
        </form>
    @endif
</x-filament-panels::page>
