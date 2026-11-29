<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Barbershop;
use App\Models\User;
use App\Services\TenantService;
use Illuminate\Console\Command;

class PurgeTestAccountCommand extends Command
{
    protected $signature = 'aurobarber:purge-test-account
                            {--email= : E-mail do usuário proprietário de teste para remover permanentemente}
                            {--slug= : Slug da barbearia de teste (inclusive em soft-delete) para remover permanentemente}
                            {--force : Executa sem pedir confirmação interativa}';

    protected $description = 'Exclui permanentemente uma conta/barbearia de teste (incluindo soft-delete, usuário não-master e schema PostgreSQL)';

    public function handle(TenantService $tenantService): int
    {
        $email = $this->option('email') ? strtolower(trim((string) $this->option('email'))) : null;
        $slug = $this->option('slug') ? trim((string) $this->option('slug')) : null;

        if (! $email && ! $slug) {
            $this->error('Informe --email=<email> e/ou --slug=<slug> da conta de teste.');

            return self::FAILURE;
        }

        $user = $email ? User::query()->where('email', $email)->first() : null;

        if ($user && $user->role === 'master_admin') {
            $this->error('Operação bloqueada: não é permitido excluir um usuário master_admin.');

            return self::FAILURE;
        }

        $barbershops = Barbershop::withTrashed()
            ->where(function ($query) use ($slug, $user): void {
                if ($slug) {
                    $query->orWhere('slug', $slug);
                }
                if ($user) {
                    $query->orWhere('owner_id', $user->id);
                }
            })
            ->get();

        if (! $user && $barbershops->isEmpty()) {
            $this->warn('Nenhum usuário ou barbearia encontrada com os critérios informados.');

            return self::SUCCESS;
        }

        $this->warn('Os seguintes registros serão EXCLUÍDOS PERMANENTEMENTE:');
        if ($user) {
            $this->line(" - Usuário #{$user->id}: {$user->name} <{$user->email}> (role={$user->role})");
        }
        foreach ($barbershops as $shop) {
            $deletedFlag = $shop->trashed() ? ' [soft-deleted]' : '';
            $schemaInfo = $shop->schema_name ? " | schema={$shop->schema_name}" : '';
            $this->line(" - Barbearia #{$shop->id}: {$shop->name} (slug={$shop->slug}{$schemaInfo}){$deletedFlag}");
        }

        if (! $this->option('force') && ! $this->confirm('Confirma a exclusão PERMANENTE desses dados?', false)) {
            $this->info('Operação cancelada.');

            return self::SUCCESS;
        }

        foreach ($barbershops as $shop) {
            if (! empty($shop->schema_name)) {
                $tenantService->dropTenant($shop->schema_name);
                $this->line("  ✓ Schema '{$shop->schema_name}' removido.");
            }

            $shop->users()->detach();
            $shop->forceDelete();
            $this->line("  ✓ Barbearia '{$shop->slug}' excluída permanentemente.");
        }

        if ($user) {
            $user->barbershops()->detach();
            $user->delete();
            $this->line("  ✓ Usuário '{$user->email}' excluído permanentemente.");
        }

        $this->info('Limpeza concluída com sucesso.');

        return self::SUCCESS;
    }
}
