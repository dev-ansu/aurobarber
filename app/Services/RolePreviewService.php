<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Barbershop;
use App\Models\Role;
use App\Models\User;

class RolePreviewService
{
    public const SESSION_ROLE_KEY = 'aurobarber.role_preview.role_id';

    public const SESSION_TENANT_KEY = 'aurobarber.role_preview.tenant_id';

    /** @var array<string, ?Role> */
    private array $resolvedCache = [];

    public function canUsePreview(?User $user, ?Barbershop $tenant = null): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($user->role === 'master_admin') {
            return true;
        }

        if ($user->role === 'owner') {
            return $tenant === null || $user->canAccessTenant($tenant);
        }

        return false;
    }

    public function start(User $user, Barbershop $tenant, Role $role): bool
    {
        if (! $this->canUsePreview($user, $tenant)) {
            return false;
        }

        if ((int) $role->barbershop_id !== (int) $tenant->getKey()) {
            return false;
        }

        if (in_array($role->name, ['super_admin', 'master_admin'], true)) {
            return false;
        }

        session()->put([
            self::SESSION_ROLE_KEY => (int) $role->getKey(),
            self::SESSION_TENANT_KEY => (int) $tenant->getKey(),
        ]);

        $this->resolvedCache = [];

        return true;
    }

    public function stop(): void
    {
        session()->forget([
            self::SESSION_ROLE_KEY,
            self::SESSION_TENANT_KEY,
        ]);

        $this->resolvedCache = [];
    }

    public function activeRole(?User $user = null, ?Barbershop $tenant = null): ?Role
    {
        if (! app()->bound('session') || ! session()->isStarted()) {
            return null;
        }

        $roleId = (int) session()->get(self::SESSION_ROLE_KEY, 0);
        $tenantId = (int) session()->get(self::SESSION_TENANT_KEY, 0);

        if ($roleId <= 0 || $tenantId <= 0) {
            return null;
        }

        $user ??= auth()->user();
        if (! $user instanceof User) {
            return null;
        }

        $tenant ??= filament()->getTenant();
        if (! $tenant instanceof Barbershop || (int) $tenant->getKey() !== $tenantId) {
            return null;
        }

        if (! $this->canUsePreview($user, $tenant)) {
            return null;
        }

        $cacheKey = "{$user->getKey()}:{$tenantId}:{$roleId}";
        if (array_key_exists($cacheKey, $this->resolvedCache)) {
            return $this->resolvedCache[$cacheKey];
        }

        $role = Role::query()
            ->with('permissions:id,name')
            ->whereKey($roleId)
            ->where('barbershop_id', $tenantId)
            ->whereNotIn('name', ['super_admin', 'master_admin'])
            ->first();

        return $this->resolvedCache[$cacheKey] = $role;
    }

    public function hasPermission(Role $role, string $ability): bool
    {
        return $role->permissions->contains('name', $ability);
    }
}
