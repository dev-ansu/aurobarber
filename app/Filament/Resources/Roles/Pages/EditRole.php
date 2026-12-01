<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Models\Barbershop;
use App\Models\Role;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Override;

class EditRole extends EditRecord
{
    public Collection $permissions;

    protected static string $resource = RoleResource::class;

    protected function getActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->permissions = collect($data)
            ->filter(fn (mixed $permission, string $key): bool => ! in_array($key, ['name', 'guard_name', 'description', 'select_all', Utils::getTenantModelForeignKey()], true))
            ->values()
            ->flatten()
            ->filter(fn (mixed $permission): bool => is_string($permission) && filled($permission))
            ->unique();

        $tenant = filament()->getTenant();
        abort_unless($tenant instanceof Barbershop, 403);
        abort_unless((int) $this->record->barbershop_id === (int) $tenant->getKey(), 403);

        $result = Arr::only($data, ['name', 'guard_name', 'description']);
        $result[Utils::getTenantModelForeignKey()] = $tenant->getKey();

        // Impede renomear cargos protegidos do sistema mesmo via manipulação de payload
        if (in_array($this->record->name, Role::PROTECTED_ROLE_NAMES, true)) {
            $result['name'] = $this->record->name;
        } elseif (in_array(strtolower(trim((string) ($result['name'] ?? ''))), ['super_admin', 'master_admin'], true)) {
            abort(403, 'Nome de cargo reservado pelo sistema.');
        }

        return $result;
    }

    protected function afterSave(): void
    {
        $permissionModels = collect();
        $guardName = $this->data['guard_name'] ?? Utils::getFilamentAuthGuard();

        $this->permissions->each(function (string $permission) use ($permissionModels, $guardName): void {
            $permissionModels->push(Utils::getPermissionModel()::firstOrCreate([
                'name' => $permission,
                'guard_name' => $guardName,
            ]));
        });

        // @phpstan-ignore-next-line
        $this->record->syncPermissions($permissionModels);
    }
}
