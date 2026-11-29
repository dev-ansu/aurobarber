<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Barbershop;
use App\Models\Role;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class TenantRoleService
{
    /**
     * Cargos padrão provisionados para cada barbearia (escopo isolado por barbershop_id).
     *
     * @var array<int, string>
     */
    public const DEFAULT_TENANT_ROLES = [
        'barbershop_owner',
        'barbershop_manager',
        'barber',
        'receptionist',
        'panel_user',
    ];

    /**
     * Garante que os cargos padrão existam para a barbearia informada,
     * clonando as permissões dos templates globais (barbershop_id = null) quando disponíveis.
     */
    public function ensureDefaultRoles(Barbershop $barbershop): void
    {
        foreach (self::DEFAULT_TENANT_ROLES as $roleName) {
            $tenantRole = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
                'barbershop_id' => $barbershop->getKey(),
            ]);

            if ($tenantRole->wasRecentlyCreated) {
                $template = Role::query()
                    ->where('name', $roleName)
                    ->where('guard_name', 'web')
                    ->whereNull('barbershop_id')
                    ->with('permissions')
                    ->first();

                if ($template && $template->permissions->isNotEmpty()) {
                    $tenantRole->syncPermissions($template->permissions);
                }
            }
        }
    }

    /**
     * Atribui um cargo isolado do tenant ao usuário no contexto de team da barbearia.
     */
    public function assignRoleForBarbershop(User $user, Barbershop $barbershop, string $roleName): Role
    {
        $this->ensureDefaultRoles($barbershop);

        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
            'barbershop_id' => $barbershop->getKey(),
        ]);

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($barbershop->getKey());

        try {
            $user->unsetRelation('roles');
            if (! $user->hasRole($role)) {
                $user->assignRole($role);
            }
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $user->unsetRelation('roles');
        }

        return $role;
    }
}
