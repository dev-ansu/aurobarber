<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Barbershop;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Contracts\PermissionsTeamResolver;

class PermissionTeamResolver implements PermissionsTeamResolver
{
    protected int|string|null $teamId = null;

    public function getPermissionsTeamId(): int|string|null
    {
        if ($this->teamId !== null) {
            return $this->teamId;
        }

        if (function_exists('filament')) {
            try {
                $tenant = filament()->getTenant();
                if ($tenant instanceof Barbershop) {
                    return $tenant->getKey();
                }
            } catch (\Throwable) {
                // Filament ainda não inicializado no ciclo atual
            }
        }

        if (app()->bound('current_tenant_barbershop')) {
            $bound = app('current_tenant_barbershop');
            if ($bound instanceof Barbershop) {
                return $bound->getKey();
            }
        }

        return 0;
    }

    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        if ($id instanceof Model) {
            $id = $id->getKey();
        }

        $this->teamId = $id;
    }
}
