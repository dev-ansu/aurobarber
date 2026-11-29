<?php

declare(strict_types=1);

use App\Models\Barbershop;
use App\Models\Role;
use App\Models\User;
use App\Services\TenantRoleService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $teamKey = $columnNames['team_foreign_key'] ?? 'barbershop_id';
        $pivotRole = $columnNames['role_pivot_key'] ?? 'role_id';
        $pivotPermission = $columnNames['permission_pivot_key'] ?? 'permission_id';
        $morphKey = $columnNames['model_morph_key'] ?? 'model_id';

        $rolesTable = $tableNames['roles'];
        $modelHasRolesTable = $tableNames['model_has_roles'];
        $modelHasPermissionsTable = $tableNames['model_has_permissions'];

        // Em ambientes PostgreSQL já migrados antes de teams=true, adiciona barbershop_id sem perda de dados
        $driver = DB::connection()->getDriverName();

        if (! Schema::hasColumn($rolesTable, $teamKey)) {
            Schema::table($rolesTable, function (Blueprint $table) use ($teamKey): void {
                $table->unsignedBigInteger($teamKey)->nullable()->after('id');
                $table->index($teamKey, 'roles_team_foreign_key_index');
            });

            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE public.roles DROP CONSTRAINT IF EXISTS roles_name_guard_name_unique');
                DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS roles_team_name_guard_unique ON public.roles (barbershop_id, name, guard_name)');
            } else {
                Schema::table($rolesTable, function (Blueprint $table) use ($teamKey): void {
                    try {
                        $table->dropUnique(['name', 'guard_name']);
                    } catch (Throwable) {
                        // Índice antigo pode não existir
                    }
                    $table->unique([$teamKey, 'name', 'guard_name']);
                });
            }
        }

        if (! Schema::hasColumn($modelHasRolesTable, $teamKey)) {
            Schema::table($modelHasRolesTable, function (Blueprint $table) use ($teamKey): void {
                $table->unsignedBigInteger($teamKey)->default(0);
                $table->index($teamKey, 'model_has_roles_team_foreign_key_index');
            });

            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE public.model_has_roles DROP CONSTRAINT IF EXISTS model_has_roles_role_model_type_primary');
                DB::statement("ALTER TABLE public.model_has_roles ADD CONSTRAINT model_has_roles_role_model_type_primary PRIMARY KEY ({$teamKey}, {$pivotRole}, {$morphKey}, model_type)");
            }
        }

        if (! Schema::hasColumn($modelHasPermissionsTable, $teamKey)) {
            Schema::table($modelHasPermissionsTable, function (Blueprint $table) use ($teamKey): void {
                $table->unsignedBigInteger($teamKey)->default(0);
                $table->index($teamKey, 'model_has_permissions_team_foreign_key_index');
            });

            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE public.model_has_permissions DROP CONSTRAINT IF EXISTS model_has_permissions_permission_model_type_primary');
                DB::statement("ALTER TABLE public.model_has_permissions ADD CONSTRAINT model_has_permissions_permission_model_type_primary PRIMARY KEY ({$teamKey}, {$pivotPermission}, {$morphKey}, model_type)");
            }
        }

        // Provisiona cargos isolados por barbearia existente e migra atribuições de usuários não-master
        $tenantRoleService = app(TenantRoleService::class);
        $barbershops = Barbershop::query()->get();

        foreach ($barbershops as $barbershop) {
            $tenantRoleService->ensureDefaultRoles($barbershop);
        }

        // Migra registros existentes em model_has_roles com barbershop_id = 0 para usuários de barbearia
        $legacyAssignments = DB::table($modelHasRolesTable)
            ->where($teamKey, 0)
            ->where('model_type', User::class)
            ->get();

        foreach ($legacyAssignments as $row) {
            $user = User::query()->find($row->{$morphKey});
            if (! $user || $user->role === 'master_admin') {
                continue;
            }

            $oldRole = Role::query()->find($row->{$pivotRole});
            if (! $oldRole || in_array($oldRole->name, ['super_admin', 'master_admin'], true)) {
                continue;
            }

            $tenantId = $user->barbershop_id
                ?? $user->barbershops()->value('barbershops.id')
                ?? $user->ownedBarbershops()->value('id');

            if (! $tenantId) {
                continue;
            }

            $tenantRole = Role::query()->firstOrCreate([
                'name' => $oldRole->name,
                'guard_name' => $oldRole->guard_name,
                $teamKey => $tenantId,
            ]);

            if ($tenantRole->wasRecentlyCreated && $oldRole->permissions()->exists()) {
                $tenantRole->syncPermissions($oldRole->permissions);
            }

            $alreadyExists = DB::table($modelHasRolesTable)
                ->where($teamKey, $tenantId)
                ->where($pivotRole, $tenantRole->getKey())
                ->where($morphKey, $user->getKey())
                ->where('model_type', User::class)
                ->exists();

            if (! $alreadyExists) {
                DB::table($modelHasRolesTable)->insert([
                    $teamKey => $tenantId,
                    $pivotRole => $tenantRole->getKey(),
                    $morphKey => $user->getKey(),
                    'model_type' => User::class,
                ]);
            }

            DB::table($modelHasRolesTable)
                ->where($teamKey, 0)
                ->where($pivotRole, $row->{$pivotRole})
                ->where($morphKey, $user->getKey())
                ->where('model_type', User::class)
                ->delete();
        }

        // Migra registros existentes em model_has_permissions com barbershop_id = 0 para usuários de barbearia
        $legacyPermAssignments = DB::table($modelHasPermissionsTable)
            ->where($teamKey, 0)
            ->where('model_type', User::class)
            ->get();

        foreach ($legacyPermAssignments as $row) {
            $user = User::query()->find($row->{$morphKey});
            if (! $user || $user->role === 'master_admin') {
                continue;
            }

            $tenantId = $user->barbershop_id
                ?? $user->barbershops()->value('barbershops.id')
                ?? $user->ownedBarbershops()->value('id');

            if (! $tenantId) {
                continue;
            }

            $alreadyExists = DB::table($modelHasPermissionsTable)
                ->where($teamKey, $tenantId)
                ->where($pivotPermission, $row->{$pivotPermission})
                ->where($morphKey, $user->getKey())
                ->where('model_type', User::class)
                ->exists();

            if (! $alreadyExists) {
                DB::table($modelHasPermissionsTable)->insert([
                    $teamKey => $tenantId,
                    $pivotPermission => $row->{$pivotPermission},
                    $morphKey => $user->getKey(),
                    'model_type' => User::class,
                ]);
            }

            DB::table($modelHasPermissionsTable)
                ->where($teamKey, 0)
                ->where($pivotPermission, $row->{$pivotPermission})
                ->where($morphKey, $user->getKey())
                ->where('model_type', User::class)
                ->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Não destrutiva em produção
    }
};
