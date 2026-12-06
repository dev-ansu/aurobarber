<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Barbershop;
use App\Models\Payable;
use App\Models\Product;
use App\Services\EvolutionApiService;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Throwable;

class SendDailyFinanceAlertsCommand extends Command
{
    protected $signature = 'aurobarber:send-daily-finance-alerts';

    protected $description = 'Envia alerta matinal no WhatsApp do proprietário com contas vencendo hoje, em atraso e produtos com estoque baixo';

    public function handle(TenantService $tenantService, EvolutionApiService $evolution): int
    {
        if (! $evolution->isConfigured()) {
            $this->line('Evolution API não configurada. Nenhum alerta financeiro disparado.');

            return self::SUCCESS;
        }

        $todayStr = now()->toDateString();

        $barbershops = Barbershop::query()
            ->with(['saasPlan', 'owner'])
            ->where('is_active', true)
            ->where('whatsapp_status', 'open')
            ->where('whatsapp_daily_finance_alert', true)
            ->whereNotNull('whatsapp_instance_name')
            ->get();

        $sent = 0;

        foreach ($barbershops as $barbershop) {
            if (! $barbershop->isLicenseActive() || ! $barbershop->canSendRealWhatsApp()) {
                continue;
            }

            if ($barbershop->whatsapp_finance_alert_last_sent_date?->toDateString() === $todayStr) {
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

                $dueTodayQuery = Payable::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('status', 'pending')
                    ->whereDate('due_date', $todayStr);

                $dueTodayCount = $dueTodayQuery->count();
                $dueTodayTotal = (float) $dueTodayQuery->sum('amount');

                $overdueQuery = Payable::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('status', 'pending')
                    ->whereDate('due_date', '<', $todayStr);

                $overdueCount = $overdueQuery->count();
                $overdueTotal = (float) $overdueQuery->sum('amount');

                $lowStockProducts = Product::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('is_active', true)
                    ->whereColumn('stock_quantity', '<=', 'min_stock_alert')
                    ->orderBy('stock_quantity')
                    ->limit(5)
                    ->get(['name', 'stock_quantity']);

                $lowStockTotalCount = Product::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('is_active', true)
                    ->whereColumn('stock_quantity', '<=', 'min_stock_alert')
                    ->count();

                // Só envia se houver ao menos um alerta relevante
                if ($dueTodayCount === 0 && $overdueCount === 0 && $lowStockTotalCount === 0) {
                    continue;
                }

                $dateBr = now()->format('d/m/Y');
                $lines = [
                    "🔔 *Alertas do Dia — {$barbershop->name}* ({$dateBr})",
                    '',
                ];

                if ($dueTodayCount > 0) {
                    $fmt = number_format($dueTodayTotal, 2, ',', '.');
                    $lines[] = "📅 *Contas vencendo hoje:* {$dueTodayCount} conta(s) — *R$ {$fmt}*";
                }

                if ($overdueCount > 0) {
                    $fmt = number_format($overdueTotal, 2, ',', '.');
                    $lines[] = "🚨 *Contas em atraso:* {$overdueCount} conta(s) — *R$ {$fmt}*";
                }

                if ($lowStockTotalCount > 0) {
                    $lines[] = '';
                    $lines[] = "📦 *Estoque baixo ({$lowStockTotalCount} produto(s)):*";
                    foreach ($lowStockProducts as $product) {
                        $lines[] = "• {$product->name} (restam {$product->stock_quantity} un.)";
                    }
                    if ($lowStockTotalCount > $lowStockProducts->count()) {
                        $extra = $lowStockTotalCount - $lowStockProducts->count();
                        $lines[] = "• ... e mais {$extra} produto(s)";
                    }
                }

                $lines[] = '';
                $lines[] = 'Acesse Contas a Pagar: '.url("/admin/{$barbershop->slug}/payables");

                $result = $evolution->sendText(
                    $barbershop->whatsappInstanceName(),
                    (string) $ownerPhone,
                    implode("\n", $lines),
                );

                if ($result['ok']) {
                    $barbershop->forceFill(['whatsapp_finance_alert_last_sent_date' => $todayStr])->saveQuietly();
                    $sent++;
                }
            } catch (Throwable $e) {
                $this->error("Erro ao enviar alerta financeiro da barbearia {$barbershop->slug}: ".$e->getMessage());
            } finally {
                if (! empty($barbershop->schema_name)) {
                    $tenantService->switchToPublic();
                }
            }
        }

        $this->info("Alertas financeiros enviados: {$sent}.");

        return self::SUCCESS;
    }
}
