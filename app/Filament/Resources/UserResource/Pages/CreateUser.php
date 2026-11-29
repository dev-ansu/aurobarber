<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\Barbershop;
use App\Models\Professional;
use App\Services\TenantRoleService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $tenant = filament()->getTenant();
        abort_unless($tenant instanceof Barbershop, 403);

        if (auth()->user()?->role === 'master_admin') {
            abort(403);
        }

        if (($data['role'] ?? 'barber') === 'barber' && ! $tenant->canAddProfessional()) {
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

        $data['barbershop_id'] = $tenant->id;
        $data['role'] = $data['role'] ?? 'barber';
        $data['email_verified_at'] = now();

        return $data;
    }

    protected function afterCreate(): void
    {
        $tenant = filament()->getTenant();
        abort_unless($tenant instanceof Barbershop, 403);

        if ($this->record) {
            $tenant->users()->syncWithoutDetaching([
                $this->record->id => [
                    'role' => 'barber',
                    'is_primary' => true,
                ],
            ]);

            // Se não tiver nenhum cargo selecionado, atribui o cargo 'barber' isolado da barbearia por padrão
            if (method_exists($this->record, 'roles') && $this->record->roles()->count() === 0) {
                app(TenantRoleService::class)->assignRoleForBarbershop($this->record, $tenant, 'barber');
            }

            // Se for um barbeiro restrito, vincula ou cria automaticamente a ficha de Barbeiro (Professional)
            if ($this->record->isRestrictedBarber()) {
                $existingProf = Professional::where('barbershop_id', $tenant->id)
                    ->whereNull('user_id')
                    ->where(function ($q) {
                        $q->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($this->record->name))]);
                        if (! empty($this->record->phone)) {
                            $q->orWhere('phone', $this->record->phone);
                        }
                    })
                    ->first();

                if ($existingProf) {
                    $existingProf->update(['user_id' => $this->record->id]);
                } elseif ($tenant->canAddProfessional()) {
                    Professional::firstOrCreate(
                        [
                            'barbershop_id' => $tenant->id,
                            'user_id' => $this->record->id,
                        ],
                        [
                            'name' => $this->record->name,
                            'phone' => $this->record->phone,
                            'commission_rate' => 50.00,
                            'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
                            'work_start_time' => '08:00:00',
                            'work_end_time' => '19:00:00',
                            'is_active' => true,
                        ]
                    );
                }
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
