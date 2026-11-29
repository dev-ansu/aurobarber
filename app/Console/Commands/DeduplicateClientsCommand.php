<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\ClientSubscription;
use App\Services\SensitiveClientData;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Throwable;

class DeduplicateClientsCommand extends Command
{
    protected $signature = 'aurobarber:deduplicate-clients
                            {--tenant= : Slug ou schema de uma barbearia específica}';

    protected $description = 'Preenche phone_hash faltante e mescla clientes duplicados pelo mesmo telefone em barbershop_clients';

    public function handle(TenantService $tenantService): int
    {
        $specificTenant = $this->option('tenant');

        $barbershops = Barbershop::query()
            ->when($specificTenant, fn ($q) => $q->where('slug', $specificTenant)->orWhere('schema_name', $specificTenant))
            ->get();

        $totalFixed = 0;
        $totalMerged = 0;

        foreach ($barbershops as $shop) {
            try {
                if (! empty($shop->schema_name)) {
                    $tenantService->switchToTenant($shop->schema_name);
                }

                $clients = BarbershopClient::query()
                    ->where('barbershop_id', $shop->id)
                    ->orderBy('id')
                    ->get();

                $byHash = [];

                foreach ($clients as $client) {
                    $hash = $client->phone_hash ?: SensitiveClientData::phoneHash($client->phone);
                    if (empty($hash)) {
                        continue;
                    }

                    if ($client->phone_hash !== $hash) {
                        $client->forceFill(['phone_hash' => $hash])->saveQuietly();
                        $totalFixed++;
                    }

                    if (! isset($byHash[$hash])) {
                        $byHash[$hash] = $client;

                        continue;
                    }

                    /** @var BarbershopClient $primary */
                    $primary = $byHash[$hash];

                    // Preserva dados úteis do duplicado caso o principal esteja vazio
                    $updates = [];
                    if (empty($primary->birth_date) && ! empty($client->birth_date)) {
                        $updates['birth_date'] = $client->birth_date;
                    }
                    if (empty($primary->notes) && ! empty($client->notes)) {
                        $updates['notes'] = $client->notes;
                    }
                    if ((int) $client->total_visits > (int) $primary->total_visits) {
                        $updates['total_visits'] = $client->total_visits;
                    }
                    if ((float) $client->total_spent > (float) $primary->total_spent) {
                        $updates['total_spent'] = $client->total_spent;
                    }
                    if ($client->last_visit_at && (! $primary->last_visit_at || $client->last_visit_at->gt($primary->last_visit_at))) {
                        $updates['last_visit_at'] = $client->last_visit_at;
                    }
                    if ($updates !== []) {
                        $primary->forceFill($updates)->saveQuietly();
                    }

                    // Reaponta assinaturas do clube, se houver
                    if (Schema::hasTable('client_subscriptions')) {
                        ClientSubscription::query()
                            ->where('barbershop_client_id', $client->id)
                            ->update(['barbershop_client_id' => $primary->id]);
                    }

                    $client->delete();
                    $totalMerged++;
                }
            } catch (Throwable $e) {
                $this->error("Erro ao deduplicar {$shop->slug}: ".$e->getMessage());
            } finally {
                if (! empty($shop->schema_name)) {
                    $tenantService->switchToPublic();
                }
            }
        }

        $this->info("Concluído: {$totalFixed} phone_hash preenchido(s), {$totalMerged} cliente(s) duplicado(s) mesclado(s).");

        return self::SUCCESS;
    }
}
