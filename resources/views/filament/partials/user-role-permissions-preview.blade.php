@if ($roles->isEmpty())
    <p class="fi-fo-field-wrp-helper-text text-sm text-gray-500 dark:text-gray-400">
        Selecione um ou mais cargos acima para visualizar o resumo de acessos incluídos.
    </p>
@else
    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
        @foreach ($roles as $role)
            @php
                $perms = $role->permissions->pluck('name')->sort()->values();
                $permCount = $perms->count();
            @endphp
            <x-filament::section compact>
                <x-slot name="heading">
                    {{ $role->getFriendlyName() }}
                </x-slot>
                <x-slot name="description">
                    {{ $role->getDescriptionForHumans() }}
                </x-slot>
                <x-slot name="afterHeader">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <x-filament::badge color="warning">
                            {{ $role->getAccessLevelBadge() }}
                        </x-filament::badge>
                        <x-filament::badge color="gray">
                            {{ $permCount }} {{ $permCount === 1 ? 'permissão' : 'permissões' }}
                        </x-filament::badge>
                    </div>
                </x-slot>

                @if ($perms->isEmpty())
                    <p class="text-sm text-gray-500 dark:text-gray-400">Nenhuma permissão vinculada a este cargo.</p>
                @else
                    <div style="display: flex; flex-wrap: wrap; gap: 0.375rem;">
                        @foreach ($perms as $perm)
                            <x-filament::badge color="gray" size="sm">
                                {{ ucwords(str_replace(['_', '-', ':'], ' ', (string) $perm)) }}
                            </x-filament::badge>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        @endforeach
    </div>
@endif
