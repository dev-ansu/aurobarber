<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\SendAppointmentWhatsAppJob;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Services\EvolutionApiService;
use App\Services\TenantService;
use App\Services\WhatsAppNotificationService;
use Illuminate\Console\Command;
use Throwable;

class SendAppointmentRemindersCommand extends Command
{
    protected $signature = 'aurobarber:send-appointment-reminders
                            {--sync : Executa o envio de forma síncrona em vez de enfileirar}';

    protected $description = 'Envia lembretes automáticos de agendamentos via WhatsApp (Evolution API) para barbearias conectadas';

    public function handle(
        TenantService $tenantService,
        EvolutionApiService $evolution,
        WhatsAppNotificationService $notificationService,
    ): int {
        if (! $evolution->isConfigured()) {
            $this->line('Evolution API não configurada. Nenhum lembrete disparado.');

            return self::SUCCESS;
        }

        $barbershops = Barbershop::query()
            ->with('saasPlan')
            ->where('is_active', true)
            ->where('whatsapp_status', 'open')
            ->where('whatsapp_send_reminder', true)
            ->whereNotNull('whatsapp_instance_name')
            ->get();

        $dispatched = 0;
        $sync = (bool) $this->option('sync');

        foreach ($barbershops as $barbershop) {
            if (! $barbershop->isLicenseActive() || ! $barbershop->canUseWhatsAppAutomation()) {
                continue;
            }

            $hoursAhead = max(1, min(72, (int) ($barbershop->whatsapp_reminder_hours ?: 2)));
            $windowStart = now()->addMinutes(5);
            $windowEnd = now()->addHours($hoursAhead);

            try {
                if (! empty($barbershop->schema_name)) {
                    $tenantService->switchToTenant($barbershop->schema_name);
                }

                $appointments = Appointment::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('is_blocked_slot', false)
                    ->whereIn('status', ['confirmed', 'pending'])
                    ->whereNull('reminder_sent_at')
                    ->whereBetween('scheduled_at', [$windowStart, $windowEnd])
                    ->orderBy('scheduled_at')
                    ->get();

                foreach ($appointments as $appointment) {
                    if ($sync) {
                        if ($notificationService->sendAppointmentMessage($barbershop, $appointment, WhatsAppNotificationService::TYPE_REMINDER)) {
                            $dispatched++;
                        }
                    } else {
                        SendAppointmentWhatsAppJob::dispatch(
                            $barbershop->id,
                            $appointment->id,
                            WhatsAppNotificationService::TYPE_REMINDER,
                            $barbershop->schema_name,
                        );
                        $dispatched++;
                    }
                }
            } catch (Throwable $e) {
                $this->error("Erro ao processar lembretes da barbearia {$barbershop->slug}: ".$e->getMessage());
            } finally {
                if (! empty($barbershop->schema_name)) {
                    $tenantService->switchToPublic();
                }
            }
        }

        $this->info("Lembretes processados: {$dispatched}.");

        return self::SUCCESS;
    }
}
