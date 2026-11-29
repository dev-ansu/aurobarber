<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\BarbershopClient;
use Illuminate\Auth\Access\HandlesAuthorization;

class BarbershopClientPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:BarbershopClient');
    }

    public function view(AuthUser $authUser, BarbershopClient $barbershopClient): bool
    {
        return $authUser->can('View:BarbershopClient');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:BarbershopClient');
    }

    public function update(AuthUser $authUser, BarbershopClient $barbershopClient): bool
    {
        return $authUser->can('Update:BarbershopClient');
    }

    public function delete(AuthUser $authUser, BarbershopClient $barbershopClient): bool
    {
        return $authUser->can('Delete:BarbershopClient');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:BarbershopClient');
    }

    public function restore(AuthUser $authUser, BarbershopClient $barbershopClient): bool
    {
        return $authUser->can('Restore:BarbershopClient');
    }

    public function forceDelete(AuthUser $authUser, BarbershopClient $barbershopClient): bool
    {
        return $authUser->can('ForceDelete:BarbershopClient');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:BarbershopClient');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:BarbershopClient');
    }

    public function replicate(AuthUser $authUser, BarbershopClient $barbershopClient): bool
    {
        return $authUser->can('Replicate:BarbershopClient');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:BarbershopClient');
    }

}