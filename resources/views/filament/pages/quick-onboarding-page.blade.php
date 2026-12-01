<x-filament-panels::page>
    <form wire:submit="saveProgress" class="space-y-6">
        {{ $this->form }}

        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-filament::button
                type="submit"
                color="gray"
                outlined
                icon="heroicon-m-bookmark"
            >
                Salvar alterações
            </x-filament::button>

            <x-filament::button
                type="button"
                wire:click="completeOnboarding"
                color="primary"
                icon="heroicon-m-check-circle"
            >
                Concluir e ir para a Agenda Diária
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
