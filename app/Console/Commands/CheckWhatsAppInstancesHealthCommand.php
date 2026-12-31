<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Barbershop;
use App\Services\EvolutionApiService;
use App\Services\SaasMasterAlertService;
use App\Services\WhatsAppEntitlementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class CheckWhatsAppInstancesHealthCommand extends Command
{
    protected $signature = 'aurobarber:check-whatsapp-health';

    protected $description = 'Verifica o estado de conexão das instâncias WhatsApp ativas e sinaliza desconexões no painel';

    public function handle(EvolutionApiService $evolution, WhatsAppEntitlementService $entitlement): int
    {
        $syncStats = $entitlement->syncExpiredModulesAndDisconnect($evolution);
        if ($syncStats['expired_marked'] > 0 || $syncStats['disconnected'] > 0) {
            $this->line("Módulos expirados: {$syncStats['expired_marked']} | Instâncias revogadas desconectadas: {$syncStats['disconnected']}.");
        }

        if (! $evolution->isConfigured()) {
            $this->line('Evolution API não configurada. Verificação ignorada.');

            return self::SUCCESS;
        }

        $barbershops = Barbershop::query()
            ->with('saasPlan')
            ->where('is_active', true)
            ->whereNotNull('whatsapp_instance_name')
            ->whereNotNull('whatsapp_connected_at')
            ->get();

        $checked = 0;
        $disconnected = 0;
        $reconnected = 0;

        foreach ($barbershops as $barbershop) {
            if (! $barbershop->isLicenseActive() || ! $barbershop->canSendRealWhatsApp()) {
                continue;
            }

            try {
                $state = $evolution->fetchConnectionState($barbershop->whatsappInstanceName());
                $checked++;

                if ($state === 'open') {
                    if ($barbershop->whatsapp_status !== 'open' || $barbershop->whatsapp_disconnected_alerted_at !== null) {
                        $barbershop->forceFill([
                            'whatsapp_status' => 'open',
                            'whatsapp_disconnected_alerted_at' => null,
                        ])->saveQuietly();
                        $reconnected++;
                    }
                } else {
                    $shouldStampAlert = $barbershop->whatsapp_disconnected_alerted_at === null
                        || $barbershop->whatsapp_disconnected_alerted_at->lt(now()->subHours(24));

                    $updates = [
                        'whatsapp_status' => 'disconnected',
                    ];

                    if ($shouldStampAlert) {
                        $updates['whatsapp_disconnected_alerted_at'] = now();
                    }

                    $barbershop->forceFill($updates)->saveQuietly();
                    if ($shouldStampAlert) {
                        app(SaasMasterAlertService::class)->notifyWhatsAppDisconnected($barbershop);
                    }
                    $disconnected++;
                }
            } catch (Throwable $e) {
                Log::warning('CheckWhatsAppInstancesHealthCommand failed for tenant', [
                    'barbershop_id' => $barbershop->id,
                    'slug' => $barbershop->slug,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Instâncias verificadas: {$checked} | Desconectadas: {$disconnected} | Reconectadas: {$reconnected}.");

        return self::SUCCESS;
    }
}
