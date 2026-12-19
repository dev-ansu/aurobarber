<?php

namespace App\Filament\Widgets;

use App\Models\Payable;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PayablesOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected ?string $pollingInterval = '30s';

    public static function canView(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return ! $user->isRestrictedBarber();
    }

    protected function getStats(): array
    {
        $tenant = filament()->getTenant();
        if (! $tenant) {
            return [];
        }

        $today = now()->format('Y-m-d');
        [$weekStart, $weekEnd] = Payable::weekRange();
        [$monthStart, $monthEnd] = Payable::monthRange();
        $startOfWeek = $weekStart->format('Y-m-d');
        $endOfWeek = $weekEnd->format('Y-m-d');
        $startOfMonth = $monthStart->format('Y-m-d');
        $endOfMonth = $monthEnd->format('Y-m-d');

        // 1. Contas Vencidas (Em atraso)
        $overdueQuery = Payable::where('barbershop_id', $tenant->id)
            ->where('status', 'pending')
            ->whereDate('due_date', '<', $today);
        $overdueCount = $overdueQuery->count();
        $overdueTotal = (float) $overdueQuery->sum('amount');

        // 2. A Pagar Esta Semana (Segunda a Domingo)
        $weekQuery = Payable::where('barbershop_id', $tenant->id)
            ->where('status', 'pending')
            ->whereDate('due_date', '>=', $startOfWeek)
            ->whereDate('due_date', '<=', $endOfWeek);
        $weekCount = $weekQuery->count();
        $weekTotal = (float) $weekQuery->sum('amount');

        // 3. Total a Pagar no Mês Atual (Pendentes)
        $monthPendingQuery = Payable::where('barbershop_id', $tenant->id)
            ->where('status', 'pending')
            ->whereDate('due_date', '>=', $startOfMonth)
            ->whereDate('due_date', '<=', $endOfMonth);
        $monthPendingCount = $monthPendingQuery->count();
        $monthPendingTotal = (float) $monthPendingQuery->sum('amount');

        // 4. Contas Já Pagas no Mês Atual (Gastos Liquidados)
        $monthPaidQuery = Payable::where('barbershop_id', $tenant->id)
            ->where('status', 'paid')
            ->whereDate('payment_date', '>=', $startOfMonth)
            ->whereDate('payment_date', '<=', $endOfMonth);
        $monthPaidCount = $monthPaidQuery->count();
        $monthPaidTotal = (float) $monthPaidQuery->sum('amount');

        return [
            Stat::make('Contas Vencidas', 'R$ '.number_format($overdueTotal, 2, ',', '.'))
                ->description($overdueCount > 0 ? "{$overdueCount} conta(s) em atraso" : 'Nenhuma conta atrasada')
                ->descriptionIcon($overdueCount > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($overdueCount > 0 ? 'danger' : 'success'),

            Stat::make('A Pagar Esta Semana', 'R$ '.number_format($weekTotal, 2, ',', '.'))
                ->description("{$weekCount} conta(s) de seg a dom")
                ->descriptionIcon('heroicon-m-clock')
                ->color($weekCount > 0 ? 'warning' : 'gray'),

            Stat::make('A Pagar no Mês', 'R$ '.number_format($monthPendingTotal, 2, ',', '.'))
                ->description("{$monthPendingCount} conta(s) para ".now()->translatedFormat('F'))
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('info'),

            Stat::make('Contas Pagas no Mês', 'R$ '.number_format($monthPaidTotal, 2, ',', '.'))
                ->description("{$monthPaidCount} despesa(s) quitada(s) em ".now()->translatedFormat('F'))
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),
        ];
    }
}
