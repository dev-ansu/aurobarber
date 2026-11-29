<?php

namespace App\Filament\Resources\ProfessionalResource\Pages;

use App\Filament\Resources\ProfessionalResource;
use App\Models\Barbershop;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateProfessional extends CreateRecord
{
    protected static string $resource = ProfessionalResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $tenant = filament()->getTenant();
        abort_unless(
            $tenant instanceof Barbershop && auth()->user()?->canAccessTenant($tenant),
            403,
        );

        if (! $tenant->canAddProfessional()) {
            $allowed = $tenant->getAllowedProfessionals();
            $message = "O plano atual permite no máximo {$allowed} ".($allowed === 1 ? 'profissional' : 'profissionais').'. Faça upgrade para o Plano Equipe (barbeiros ilimitados) em Planos de licenciamento.';

            Notification::make()
                ->title('Limite de Profissionais Atingido')
                ->body($message)
                ->danger()
                ->persistent()
                ->send();

            throw ValidationException::withMessages([
                'name' => $message,
            ]);
        }

        $data['barbershop_id'] = $tenant->getKey();

        return $data;
    }
}
