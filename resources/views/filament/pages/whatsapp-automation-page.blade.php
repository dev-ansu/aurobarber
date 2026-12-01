<x-filament-panels::page>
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
</x-filament-panels::page>
