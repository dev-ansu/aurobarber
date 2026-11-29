<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Barbershop;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class SyncTenantHealthCommand extends Command
{
    protected $signature = 'aurobarber:sync-tenant-health
                            {--tenant= : Slug ou schema_name específico (ex: marinho ou tenant_marinho)}
                            {--dry-run : Apenas audita contagens e sequences sem alterar nada}';

    protected $description = 'Audita registros e ressincroniza sequences PostgreSQL dos schemas de barbearias sem alterar dados.';

    /**
     * @var list<string>
     */
    private const TENANT_TABLES = [
        'appointments',
        'barbershop_clients',
        'cash_movements',
        'commission_payouts',
        'financial_types',
        'payables',
        'products',
        'product_sales',
        'professionals',
        'services',
    ];

    public function handle(TenantService $tenantService): int
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->warn('Este comando é específico para PostgreSQL.');

            return self::SUCCESS;
        }

        $isDryRun = (bool) $this->option('dry-run');
        $specific = $this->option('tenant');

        $schemas = $this->resolveSchemas($tenantService, is_string($specific) ? $specific : null);

        if (empty($schemas)) {
            $this->info('Nenhum schema de tenant encontrado para verificação.');

            return self::SUCCESS;
        }

        $hasError = false;

        foreach ($schemas as $schema) {
            $this->info("=== Schema: {$schema} ===");

            try {
                $tenantService->switchToTenant($schema);

                foreach (self::TENANT_TABLES as $table) {
                    $exists = DB::selectOne(
                        'SELECT 1 FROM information_schema.tables WHERE table_schema = ? AND table_name = ?',
                        [$schema, $table]
                    ) !== null;

                    if (! $exists) {
                        continue;
                    }

                    $stats = DB::selectOne("SELECT COUNT(*) AS total, COALESCE(MAX(id), 0) AS max_id FROM \"{$schema}\".\"{$table}\"");
                    $total = (int) ($stats->total ?? 0);
                    $maxId = (int) ($stats->max_id ?? 0);

                    $seqRow = DB::selectOne("SELECT pg_get_serial_sequence('\"{$schema}\".\"{$table}\"', 'id') AS seq");
                    $seqName = $seqRow?->seq;

                    if (! $seqName) {
                        $this->line("  • {$table}: {$total} registro(s)");

                        continue;
                    }

                    if ($isDryRun) {
                        $this->line("  • {$table}: {$total} registro(s), max_id={$maxId}, sequence={$seqName} [dry-run]");
                    } else {
                        DB::selectOne('SELECT setval(?, ?, ?)', [$seqName, max(1, $maxId), $maxId > 0]);
                        $this->line("  • {$table}: {$total} registro(s), sequence sincronizada para ".max(1, $maxId));
                    }
                }
            } catch (Throwable $e) {
                $hasError = true;
                $this->error("  ✗ Erro ao processar {$schema}: {$e->getMessage()}");
            } finally {
                $tenantService->switchToPublic();
            }
        }

        return $hasError ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function resolveSchemas(TenantService $tenantService, ?string $specific): array
    {
        if (filled($specific)) {
            $barbershop = Barbershop::query()
                ->where('slug', $specific)
                ->orWhere('schema_name', $specific)
                ->first();

            $schema = $barbershop?->schema_name ?: $tenantService->sanitizeSchemaName($specific);

            return [$schema];
        }

        return array_values(array_map(
            static fn (array $tenant): string => (string) $tenant['name'],
            $tenantService->listTenants()
        ));
    }
}
