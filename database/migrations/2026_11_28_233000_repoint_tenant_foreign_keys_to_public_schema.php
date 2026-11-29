<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Em schemas isolados de tenant (PostgreSQL), reaponta FKs das tabelas operacionais
     * que referenciavam `tenant_xxx.barbershops` ou `tenant_xxx.users` para `public.barbershops`
     * e `public.users`, sem alterar ou apagar nenhum dado existente.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $currentSchema = (string) (DB::selectOne('SELECT current_schema() AS schema')?->schema ?? 'public');
        if ($currentSchema === '' || $currentSchema === 'public') {
            return;
        }

        $tenantTables = [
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

        $placeholders = implode(',', array_fill(0, count($tenantTables), '?'));

        $constraints = DB::select("
            SELECT
                c.conname AS constraint_name,
                src_tbl.relname AS source_table,
                src_col.attname AS source_column,
                ref_tbl.relname AS referenced_table,
                ref_ns.nspname AS referenced_schema,
                c.confdeltype AS on_delete
            FROM pg_constraint c
            JOIN pg_class src_tbl ON src_tbl.oid = c.conrelid
            JOIN pg_namespace src_ns ON src_ns.oid = src_tbl.relnamespace
            JOIN pg_class ref_tbl ON ref_tbl.oid = c.confrelid
            JOIN pg_namespace ref_ns ON ref_ns.oid = ref_tbl.relnamespace
            JOIN pg_attribute src_col ON src_col.attrelid = c.conrelid AND src_col.attnum = c.conkey[1]
            WHERE c.contype = 'f'
              AND src_ns.nspname = ?
              AND src_tbl.relname IN ({$placeholders})
              AND ref_tbl.relname IN ('barbershops', 'users')
              AND ref_ns.nspname <> 'public'
        ", array_merge([$currentSchema], $tenantTables));

        foreach ($constraints as $fk) {
            $onDeleteClause = match ($fk->on_delete) {
                'c' => 'ON DELETE CASCADE',
                'n' => 'ON DELETE SET NULL',
                'r' => 'ON DELETE RESTRICT',
                default => '',
            };

            $schemaIdent = '"'.str_replace('"', '""', $currentSchema).'"';
            $tableIdent = '"'.str_replace('"', '""', (string) $fk->source_table).'"';
            $colIdent = '"'.str_replace('"', '""', (string) $fk->source_column).'"';
            $conIdent = '"'.str_replace('"', '""', (string) $fk->constraint_name).'"';
            $refTable = (string) $fk->referenced_table;

            DB::statement("ALTER TABLE {$schemaIdent}.{$tableIdent} DROP CONSTRAINT IF EXISTS {$conIdent}");
            DB::statement("ALTER TABLE {$schemaIdent}.{$tableIdent} ADD CONSTRAINT {$conIdent} FOREIGN KEY ({$colIdent}) REFERENCES public.{$refTable}(id) {$onDeleteClause} NOT VALID");
        }
    }

    public function down(): void
    {
        // Operação intencionalmente irreversível para não restaurar FKs quebradas para tabelas vazias no schema do tenant.
    }
};
