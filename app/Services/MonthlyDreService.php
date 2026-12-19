<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Payable;
use App\Models\ProductSale;
use Carbon\Carbon;

class MonthlyDreService
{
    public function __construct(
        private readonly ReceivedPaymentsService $receivedPaymentsService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function generate(int $barbershopId, int $year, int $month, bool $includePrevious = true): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        $received = $this->receivedPaymentsService->generate($barbershopId, $start, $end);

        $grossRevenue = (float) $received['total_received'];
        $commissionsTotal = (float) $received['commissions_total'];

        // Custo de Mercadoria Vendida (CMV): produtos vendidos em atendimentos e no balcão
        $productSales = ProductSale::query()
            ->where('barbershop_id', $barbershopId)
            ->whereDate('created_at', '>=', $startStr)
            ->whereDate('created_at', '<=', $endStr)
            ->get(['quantity', 'cost_price']);

        $cmvTotal = round((float) $productSales->sum(
            fn (ProductSale $sale): float => max(0.0, (float) $sale->cost_price) * max(1, (int) $sale->quantity),
        ), 2);

        $contributionMargin = round($grossRevenue - $commissionsTotal - $cmvTotal, 2);
        $contributionMarginPct = $grossRevenue > 0 ? round(($contributionMargin / $grossRevenue) * 100, 1) : 0.0;

        // Despesas Operacionais (Contas efetivamente pagas no mês, agrupadas por Plano de Contas)
        $paidPayables = Payable::query()
            ->where('barbershop_id', $barbershopId)
            ->where('status', 'paid')
            ->whereDate('payment_date', '>=', $startStr)
            ->whereDate('payment_date', '<=', $endStr)
            ->with('financialType')
            ->get();

        $expensesByCategory = $paidPayables
            ->groupBy(function (Payable $payable): string {
                if ($payable->financialType) {
                    $code = $payable->financialType->code ? "{$payable->financialType->code} - " : '';

                    return $code.$payable->financialType->name;
                }

                return $payable->category ?: 'Sem categoria contábil';
            })
            ->map(function ($items, string $categoryName): array {
                $total = round((float) $items->sum(
                    fn (Payable $payable): float => (float) ($payable->amount_paid ?: $payable->amount),
                ), 2);

                return [
                    'category' => $categoryName,
                    'count' => $items->count(),
                    'total' => $total,
                ];
            })
            ->sortByDesc('total')
            ->values();

        $operatingExpensesTotal = round((float) $expensesByCategory->sum('total'), 2);
        $netProfit = round($contributionMargin - $operatingExpensesTotal, 2);
        $netMarginPct = $grossRevenue > 0 ? round(($netProfit / $grossRevenue) * 100, 1) : 0.0;

        $expensesWithShare = $expensesByCategory->map(function (array $row) use ($grossRevenue): array {
            $row['share_of_revenue_pct'] = $grossRevenue > 0
                ? round(($row['total'] / $grossRevenue) * 100, 1)
                : 0.0;

            return $row;
        })->all();

        $previous = null;
        $grossRevenueDeltaPct = null;
        $netProfitDeltaPct = null;

        if ($includePrevious) {
            $prevDate = $start->copy()->subMonthNoOverflow();
            $prevReport = $this->generate($barbershopId, (int) $prevDate->year, (int) $prevDate->month, false);

            $previous = [
                'label' => ucfirst($prevDate->translatedFormat('F/Y')),
                'gross_revenue' => $prevReport['gross_revenue'],
                'commissions_total' => $prevReport['commissions_total'],
                'cmv_total' => $prevReport['cmv_total'],
                'operating_expenses_total' => $prevReport['operating_expenses_total'],
                'net_profit' => $prevReport['net_profit'],
                'net_margin_pct' => $prevReport['net_margin_pct'],
            ];

            $grossRevenueDeltaPct = $this->calculateDeltaPct($grossRevenue, (float) $prevReport['gross_revenue']);
            $netProfitDeltaPct = $this->calculateDeltaPct($netProfit, (float) $prevReport['net_profit']);
        }

        return [
            'year' => $year,
            'month' => $month,
            'period_label' => ucfirst($start->translatedFormat('F/Y')),
            'start_date' => $startStr,
            'end_date' => $endStr,
            'gross_revenue' => $grossRevenue,
            'revenue_by_origin' => $received['by_origin'],
            'revenue_by_method' => $received['by_method'],
            'commissions_total' => $commissionsTotal,
            'cmv_total' => $cmvTotal,
            'contribution_margin' => $contributionMargin,
            'contribution_margin_pct' => $contributionMarginPct,
            'operating_expenses_total' => $operatingExpensesTotal,
            'paid_payables_count' => $paidPayables->count(),
            'expenses_by_category' => $expensesWithShare,
            'net_profit' => $netProfit,
            'net_margin_pct' => $netMarginPct,
            'previous' => $previous,
            'gross_revenue_delta_pct' => $grossRevenueDeltaPct,
            'net_profit_delta_pct' => $netProfitDeltaPct,
        ];
    }

    private function calculateDeltaPct(float $current, float $previous): ?float
    {
        if (abs($previous) < 0.01) {
            return null;
        }

        return round((($current - $previous) / abs($previous)) * 100, 1);
    }
}
