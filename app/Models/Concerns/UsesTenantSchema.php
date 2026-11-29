<?php

declare(strict_types=1);

namespace App\Models\Concerns;

trait UsesTenantSchema
{
    /**
     * Mantém o model operacional na conexão padrão (`pgsql`) usando tabela não qualificada,
     * resolvida dinamicamente pelo `search_path` do schema do tenant ativo.
     */
    public function getConnectionName(): ?string
    {
        return parent::getConnectionName();
    }
}
