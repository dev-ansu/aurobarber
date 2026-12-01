<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Barbershop;
use App\Models\Role;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class RolePolicy
{
    use HandlesAuthorization;

    private function belongsToCurrentTenant(Role $role): bool
    {
        $tenant = function_exists('filament') ? filament()->getTenant() : null;
        if (! $tenant instanceof Barbershop) {
            return false;
        }

        return $role->barbershop_id !== null
            && (int) $role->barbershop_id === (int) $tenant->getKey();
    }

    private function isMasterAdmin(AuthUser $authUser): bool
    {
        return ($authUser->role ?? null) === 'master_admin';
    }

    private function isTenantOwner(AuthUser $authUser): bool
    {
        $tenant = function_exists('filament') ? filament()->getTenant() : null;

        return ($authUser->role ?? null) === 'owner'
            && $tenant instanceof Barbershop
            && method_exists($authUser, 'canAccessTenant')
            && $authUser->canAccessTenant($tenant);
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return $this->isTenantOwner($authUser) || $authUser->can('ViewAny:Role');
    }

    public function view(AuthUser $authUser, Role $role): bool
    {
        if (! $this->isTenantOwner($authUser) && ! $authUser->can('View:Role')) {
            return false;
        }

        return $this->isMasterAdmin($authUser) || $this->belongsToCurrentTenant($role);
    }

    public function create(AuthUser $authUser): bool
    {
        return $this->isTenantOwner($authUser) || $authUser->can('Create:Role');
    }

    public function update(AuthUser $authUser, Role $role): bool
    {
        if (! $this->isTenantOwner($authUser) && ! $authUser->can('Update:Role')) {
            return false;
        }

        if (in_array($role->name, ['super_admin', 'master_admin'], true)) {
            return false;
        }

        return $this->isMasterAdmin($authUser) || $this->belongsToCurrentTenant($role);
    }

    public function delete(AuthUser $authUser, Role $role): bool
    {
        if (! $this->isTenantOwner($authUser) && ! $authUser->can('Delete:Role')) {
            return false;
        }

        if (in_array($role->name, Role::PROTECTED_ROLE_NAMES, true)) {
            return false;
        }

        return $this->isMasterAdmin($authUser) || $this->belongsToCurrentTenant($role);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $this->isTenantOwner($authUser) || $authUser->can('DeleteAny:Role');
    }

    public function restore(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('Restore:Role')
            && ($this->isMasterAdmin($authUser) || $this->belongsToCurrentTenant($role));
    }

    public function forceDelete(AuthUser $authUser, Role $role): bool
    {
        if (in_array($role->name, Role::PROTECTED_ROLE_NAMES, true)) {
            return false;
        }

        return $authUser->can('ForceDelete:Role')
            && ($this->isMasterAdmin($authUser) || $this->belongsToCurrentTenant($role));
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Role');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Role');
    }

    public function replicate(AuthUser $authUser, Role $role): bool
    {
        return $authUser->can('Replicate:Role')
            && ($this->isMasterAdmin($authUser) || $this->belongsToCurrentTenant($role));
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Role');
    }
}
