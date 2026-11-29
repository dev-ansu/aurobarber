<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Models\Barbershop;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Override;

class CreateRole extends CreateRecord
{
    public Collection $permissions;

    protected static string $resource = RoleResource::class;

    #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->permissions = collect($data)
            ->filter(fn (mixed $permission, string $key): bool => ! in_array($key, ['name', 'guard_name', 'description', 'select_all', Utils::getTenantModelForeignKey()], true))
            ->values()
            ->flatten()
            ->filter(fn (mixed $permission): bool => is_string($permission) && filled($permission))
            ->unique();

        $tenant = filament()->getTenant();
        abort_unless($tenant instanceof Barbershop, 403);

        $roleName = strtolower(trim((string) ($data['name'] ?? '')));
        if (in_array($roleName, ['super_admin', 'master_admin'], true)) {
            abort(403, 'Nome de cargo reservado pelo sistema.');
        }

        $result = Arr::only($data, ['name', 'guard_name', 'description']);
        $result[Utils::getTenantModelForeignKey()] = $tenant->getKey();

        return $result;
    }

    protected function afterCreate(): void
    {
        $permissionModels = collect();
        $guardName = $this->data['guard_name'] ?? Utils::getFilamentAuthGuard();

        $this->permissions->each(function (string $permission) use ($permissionModels, $guardName): void {
            $permissionModels->push(Utils::getPermissionModel()::firstOrCreate([
                'name' => $permission,
                'guard_name' => $guardName,
            ]));
        });

        $this->record->syncPermissions($permissionModels);
    }
}
