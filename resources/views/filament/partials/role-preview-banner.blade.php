@php
    $previewRole = app(\App\Services\RolePreviewService::class)->activeRole();
@endphp

@if ($previewRole)
    <div style="margin-bottom: 1rem;">
        <x-filament::section icon="heroicon-o-eye" icon-color="warning" compact>
            <x-slot name="heading">
                Modo Preview Ativo: {{ $previewRole->getFriendlyName() }}
            </x-slot>
            <x-slot name="description">
                Você está navegando no sistema exatamente como um usuário com este cargo ({{ $previewRole->permissions->count() }} {{ $previewRole->permissions->count() === 1 ? 'permissão ativa' : 'permissões ativas' }}). Seu usuário real não foi alterado.
            </x-slot>
            <x-slot name="afterHeader">
                <form method="POST" action="{{ route('admin.role-preview.stop') }}">
                    @csrf
                    <x-filament::button type="submit" color="warning" size="sm" icon="heroicon-o-arrow-uturn-left">
                        Sair do Preview
                    </x-filament::button>
                </form>
            </x-slot>
        </x-filament::section>
    </div>
@endif
