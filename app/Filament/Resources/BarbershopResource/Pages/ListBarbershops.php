<?php

namespace App\Filament\Resources\BarbershopResource\Pages;

use App\Filament\Resources\BarbershopResource;
use App\Models\Barbershop;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListBarbershops extends ListRecords
{
    protected static string $resource = BarbershopResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $activeCount = Barbershop::query()->whereNull('deleted_at')->count();
        $trialCount = Barbershop::query()->whereNull('deleted_at')->where('license_status', 'trial')->count();
        $suspendedCount = Barbershop::query()->whereNull('deleted_at')->where('license_status', 'suspended')->count();
        $trashedCount = Barbershop::onlyTrashed()->count();

        return [
            'ativas' => Tab::make('Ativas')
                ->icon('heroicon-m-building-storefront')
                ->badge($activeCount)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutTrashed()),

            'trial' => Tab::make('Em Teste (Trial)')
                ->icon('heroicon-m-sparkles')
                ->badge($trialCount)
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutTrashed()->where('license_status', 'trial')),

            'suspensas' => Tab::make('Suspensas')
                ->icon('heroicon-m-no-symbol')
                ->badge($suspendedCount)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutTrashed()->where('license_status', 'suspended')),

            'lixeira' => Tab::make('Lixeira')
                ->icon('heroicon-m-trash')
                ->badge($trashedCount)
                ->badgeColor($trashedCount > 0 ? 'danger' : 'gray')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->onlyTrashed()),
        ];
    }
}
