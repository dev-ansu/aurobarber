<?php

declare(strict_types=1);

namespace App\Models\Concerns;

trait UsesTenantSchema
{
    /**
     * Garante que models de tenant nunca herdem a conexão `pgsql_public`
     * quando acessados por relacionamentos a partir de `Barbershop` ou `User`.
     */
    public function getConnectionName(): ?string
    {
        return parent::getConnectionName() ?? (config('database.default') === 'pgsql' ? 'pgsql' : null);
    }
}
