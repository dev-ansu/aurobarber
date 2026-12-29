<?php

declare(strict_types=1);

namespace App\Filament\Saas\Resources\SaasCoupons\Pages;

use App\Filament\Saas\Resources\SaasCoupons\SaasCouponResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSaasCoupons extends ManageRecords
{
    protected static string $resource = SaasCouponResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo Cupom'),
        ];
    }
}
