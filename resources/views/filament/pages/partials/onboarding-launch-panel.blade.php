@php
    $shop = $this->barbershop;
    $publicUrl = $shop ? url('/'.$shop->slug) : url('/');
    $whatsappPageUrl = $shop ? url('/admin/'.$shop->slug.'/whatsapp-automacoes') : '#';
@endphp

<div x-data="{ copied: false }" class="space-y-5">
    <div class="rounded-xl border border-primary-500/30 bg-primary-500/10 p-5 space-y-3">
        <p class="text-xs font-semibold uppercase tracking-wider text-primary-600 dark:text-primary-400">
            Link exclusivo da sua barbearia
        </p>
        <p class="break-all font-mono text-base font-bold text-gray-900 dark:text-white">
            {{ $publicUrl }}
        </p>
        <div class="flex flex-wrap items-center gap-3 pt-1">
            <x-filament::button
                type="button"
                color="primary"
                icon="heroicon-m-clipboard-document"
                x-on:click="navigator.clipboard.writeText(@js($publicUrl)); copied = true; setTimeout(() => copied = false, 2500)"
            >
                <span x-show="!copied">Copiar link para a bio do Instagram</span>
                <span x-show="copied" x-cloak>Link copiado!</span>
            </x-filament::button>

            <x-filament::button
                tag="a"
                href="{{ $publicUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                color="gray"
                outlined
                icon="heroicon-m-arrow-top-right-on-square"
            >
                Testar página de agendamento
            </x-filament::button>
        </div>
    </div>

    <div class="rounded-xl border border-gray-200 p-5 dark:border-white/10 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">Próximo passo recomendado: Conectar WhatsApp</p>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Escaneie o QR Code do WhatsApp da barbearia para enviar confirmações e lembretes automáticos e reduzir faltas.
                </p>
            </div>
            <x-filament::button
                tag="a"
                href="{{ $whatsappPageUrl }}"
                color="success"
                icon="heroicon-m-chat-bubble-left-right"
            >
                Conectar WhatsApp
            </x-filament::button>
        </div>
    </div>
</div>
