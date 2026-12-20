<?php

declare(strict_types=1);

namespace App\Filament\Saas\Resources\SatisfactionSurveys\Pages;

use App\Filament\Saas\Resources\SatisfactionSurveys\SaasSatisfactionSurveyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSaasSatisfactionSurveys extends ManageRecords
{
    protected static string $resource = SaasSatisfactionSurveyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Nova Pesquisa de Satisfação')
                ->icon('heroicon-o-plus'),
        ];
    }
}
