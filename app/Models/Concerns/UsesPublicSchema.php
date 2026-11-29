<?php

declare(strict_types=1);

namespace App\Models\Concerns;

trait UsesPublicSchema
{
    /**
     * Qualifica a tabela no schema `public` em PostgreSQL mantendo uma única conexão (`pgsql`),
     * seguindo o padrão Aurosoft (sem segunda conexão `pgsql_public`).
     */
    public function getTable(): string
    {
        $table = parent::getTable();

        if (config('database.default') === 'pgsql' && ! str_contains($table, '.')) {
            return 'public.'.$table;
        }

        return $table;
    }
}
