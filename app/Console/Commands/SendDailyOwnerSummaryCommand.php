<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\CashMovement;
use App\Services\EvolutionApiService;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Throwable;

class SendDailyOwnerSummaryCommand extends Command
{
    protected $signature = 'aurobarber:send-daily-owner-summary';

    protected $description = 'Envia resumo financeiro e operacional diário no WhatsApp do proprietário da barbearia';

    public function handle(TenantService $tenantService, EvolutionApiService $evolution): int
    {
        if (! $evolution->isConfigured()) {
            $this->line('Evolution API não configurada. Nenhum resumo diário disparado.');

            return self::SUCCESS;
        }

        $todayStr = now()->toDateString();
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $barbershops = Barbershop::query()
            ->with(['saasPlan', 'owner'])
            ->where('is_active', true)
            ->where('whatsapp_status', 'open')
            ->where('whatsapp_daily_owner_summary', true)
            ->whereNotNull('whatsapp_instance_name')
            ->get();

        $sent = 0;

        foreach ($barbershops as $barbershop) {
            if (! $barbershop->isLicenseActive() || ! $barbershop->canUseWhatsAppAutomation()) {
                continue;
            }

            if ($barbershop->whatsapp_owner_summary_last_sent_date?->toDateString() === $todayStr) {
                continue;
            }

            $ownerPhone = $barbershop->owner?->phone ?: $barbershop->whatsapp;
            if (blank($ownerPhone)) {
                continue;
            }

            try {
                if (! empty($barbershop->schema_name)) {
                    $tenantService->switchToTenant($barbershop->schema_name);
                }

                $completedAppointments = Appointment::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('is_blocked_slot', false)
                    ->where('status', 'completed')
                    ->whereBetween('scheduled_at', [$todayStart, $todayEnd])
                    ->get(['service_price', 'products_total']);

                $completedCount = $completedAppointments->count();
                $appointmentsRevenue = (float) $completedAppointments->sum(
                    fn (Appointment $a): float => (float) $a->service_price + (float) $a->products_total
                );

                $missedCount = Appointment::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('is_blocked_slot', false)
                    ->whereIn('status', ['cancelled', 'no_show'])
                    ->whereBetween('scheduled_at', [$todayStart, $todayEnd])
                    ->count();

                $inflows = (float) CashMovement::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('type', 'inflow')
                    ->whereDate('date', $todayStr)
                    ->sum('amount');

                $outflows = (float) CashMovement::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('type', 'outflow')
                    ->whereDate('date', $todayStr)
                    ->sum('amount');

                $netCash = $inflows - $outflows;

                $dateBr = now()->format('d/m/Y');
                $message = "📊 *Resumo do Dia — {$barbershop->name}* ({$dateBr})\n\n"
                    ."✅ Atendimentos concluídos: *{$completedCount}*\n"
                    ."❌ Cancelamentos / Faltas: *{$missedCount}*\n"
                    .'💈 Faturamento em comandas: *R$ '.number_format($appointmentsRevenue, 2, ',', '.')."*\n"
                    .'💰 Entradas no caixa: *R$ '.number_format($inflows, 2, ',', '.')."*\n"
                    .'📤 Saídas no caixa: *R$ '.number_format($outflows, 2, ',', '.')."*\n"
                    .'🏦 Saldo líquido do dia: *R$ '.number_format($netCash, 2, ',', '.')."*\n\n"
                    .'Painel completo: '.url("/admin/{$barbershop->slug}");

                $result = $evolution->sendText($barbershop->whatsappInstanceName(), (string) $ownerPhone, $message);
                if ($result['ok']) {
                    $barbershop->forceFill(['whatsapp_owner_summary_last_sent_date' => $todayStr])->saveQuietly();
                    $sent++;
                }
            } catch (Throwable $e) {
                $this->error("Erro ao enviar resumo diário da barbearia {$barbershop->slug}: ".$e->getMessage());
            } finally {
                if (! empty($barbershop->schema_name)) {
                    $tenantService->switchToPublic();
                }
            }
        }

        $this->info("Resumos diários enviados: {$sent}.");

        return self::SUCCESS;
    }
}
