<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Services\EvolutionApiService;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Throwable;

class SendBirthdayMessagesCommand extends Command
{
    protected $signature = 'aurobarber:send-birthday-messages';

    protected $description = 'Envia mensagens automáticas de feliz aniversário via WhatsApp para clientes das barbearias com a automação ativada';

    public function handle(TenantService $tenantService, EvolutionApiService $evolution): int
    {
        if (! $evolution->isConfigured()) {
            $this->line('Evolution API não configurada. Nenhum parabéns disparado.');

            return self::SUCCESS;
        }

        $todayMd = now()->format('m-d');
        $todayStart = now()->startOfDay();

        $barbershops = Barbershop::query()
            ->with('saasPlan')
            ->where('is_active', true)
            ->where('whatsapp_status', 'open')
            ->where('whatsapp_auto_birthday', true)
            ->whereNotNull('whatsapp_instance_name')
            ->get();

        $sent = 0;

        foreach ($barbershops as $barbershop) {
            if (! $barbershop->isLicenseActive() || ! $barbershop->canUseWhatsAppAutomation()) {
                continue;
            }

            try {
                if (! empty($barbershop->schema_name)) {
                    $tenantService->switchToTenant($barbershop->schema_name);
                }

                $clients = BarbershopClient::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->whereNotNull('birth_date')
                    ->get()
                    ->filter(function (BarbershopClient $client) use ($todayMd, $todayStart): bool {
                        if (! $client->birth_date || $client->birth_date->format('m-d') !== $todayMd) {
                            return false;
                        }

                        if ($client->last_retention_contact_at && $client->last_retention_contact_at->gte($todayStart)) {
                            return false;
                        }

                        return filled($client->phone);
                    });

                $bookingUrl = url('/'.$barbershop->slug);

                foreach ($clients as $client) {
                    $message = "Parabéns pelo seu aniversário, {$client->name}! 🎉💈\n\n"
                        ."A equipe da *{$barbershop->name}* deseja um dia incrível! Que tal dar um trato no visual para comemorar? Agende seu horário aqui:\n{$bookingUrl}";

                    $result = $evolution->sendText($barbershop->whatsappInstanceName(), (string) $client->phone, $message);
                    if ($result['ok']) {
                        $client->forceFill(['last_retention_contact_at' => now()])->saveQuietly();
                        $sent++;
                    }
                }
            } catch (Throwable $e) {
                $this->error("Erro ao enviar aniversariantes da barbearia {$barbershop->slug}: ".$e->getMessage());
            } finally {
                if (! empty($barbershop->schema_name)) {
                    $tenantService->switchToPublic();
                }
            }
        }

        $this->info("Mensagens de aniversário enviadas: {$sent}.");

        return self::SUCCESS;
    }
}
