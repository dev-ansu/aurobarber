<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use App\Models\CashMovement;
use App\Models\Payable;
use App\Models\ProductSale;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ReceivedPaymentsService
{
    public const MANUAL_PREFIX = 'Receita avulsa';

    /**
     * @return array{
     *     start_date: string,
     *     end_date: string,
     *     total_received: float,
     *     entries_count: int,
     *     average_ticket: float,
     *     by_origin: array<string, float>,
     *     by_method: array<string, float>,
     *     commissions_total: float,
     *     paid_payables_total: float,
     *     paid_payables_count: int,
     *     net_result: float,
     *     entries: array<int, array<string, mixed>>
     * }
     */
    public function generate(
        int $barbershopId,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        ?string $origin = null,
        ?string $paymentMethod = null,
        ?int $professionalId = null,
    ): array {
        $start = Carbon::instance($startDate)->copy()->startOfDay();
        $end = Carbon::instance($endDate)->copy()->startOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        // Limite defensivo anti-DoS (máx. 366 dias por consulta consolidada)
        if ($start->diffInDays($end) > 366) {
            $start = $end->copy()->subDays(366);
        }

        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        $normalizedOrigin = ($origin && $origin !== 'all') ? $origin : null;
        $normalizedMethod = ($paymentMethod && $paymentMethod !== 'all') ? $paymentMethod : null;

        $entries = collect();

        // 1. Atendimentos concluídos e pagos (serviços + produtos consumidos no atendimento)
        $appointmentsQuery = Appointment::query()
            ->where('barbershop_id', $barbershopId)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where(function ($query) use ($startStr, $endStr): void {
                $query->where(function ($sub) use ($startStr, $endStr): void {
                    $sub->whereNotNull('paid_at')
                        ->whereDate('paid_at', '>=', $startStr)
                        ->whereDate('paid_at', '<=', $endStr);
                })->orWhere(function ($sub) use ($startStr, $endStr): void {
                    $sub->whereNull('paid_at')
                        ->whereDate('scheduled_at', '>=', $startStr)
                        ->whereDate('scheduled_at', '<=', $endStr);
                });
            })
            ->with(['professional', 'service', 'services']);

        if ($professionalId) {
            $appointmentsQuery->where('professional_id', $professionalId);
        }

        $appointments = $appointmentsQuery->get();

        foreach ($appointments as $appointment) {
            $grandTotal = round((float) $appointment->service_price + (float) $appointment->products_total, 2);
            if ($grandTotal <= 0) {
                continue;
            }

            $breakdown = PaymentBreakdown::totals(
                $appointment->payment_details,
                $appointment->payment_method,
                $grandTotal,
            );

            $serviceNames = $appointment->services->pluck('name')->filter()->implode(', ');
            if ($serviceNames === '') {
                $serviceNames = $appointment->service?->name ?? 'Atendimento';
            }

            $description = $serviceNames;
            if ((float) $appointment->products_total > 0) {
                $description .= ' + Produtos';
            }

            $receivedAt = $appointment->paid_at ?? $appointment->scheduled_at ?? $appointment->created_at;

            $entries->push([
                'id' => "appt-{$appointment->id}",
                'received_at' => $receivedAt,
                'date_formatted' => $receivedAt ? Carbon::parse($receivedAt)->format('d/m/Y H:i') : '—',
                'origin' => 'appointment',
                'origin_label' => 'Atendimento',
                'origin_color' => 'primary',
                'client_or_source' => $appointment->client_name ?: 'Cliente',
                'description' => $description,
                'professional_id' => $appointment->professional_id,
                'professional_name' => $appointment->professional?->display_name ?? $appointment->professional?->name ?? '—',
                'payment_breakdown' => $breakdown,
                'payment_method_label' => $this->formatBreakdownLabel($breakdown),
                'amount' => $grandTotal,
            ]);
        }

        // 2. Vendas avulsas de produtos (sem appointment_id, evitando dupla contagem)
        $standaloneSalesQuery = ProductSale::query()
            ->where('barbershop_id', $barbershopId)
            ->whereNull('appointment_id')
            ->whereDate('created_at', '>=', $startStr)
            ->whereDate('created_at', '<=', $endStr)
            ->with(['product', 'professional']);

        if ($professionalId) {
            $standaloneSalesQuery->where('professional_id', $professionalId);
        }

        $standaloneSales = $standaloneSalesQuery->get();

        $groupedSales = $standaloneSales->whereNotNull('sale_group_id')->groupBy('sale_group_id');
        foreach ($groupedSales as $groupId => $lines) {
            /** @var ProductSale $first */
            $first = $lines->first();
            $total = round((float) $lines->sum('total_price'), 2);
            if ($total <= 0) {
                continue;
            }

            $breakdown = PaymentBreakdown::totals(
                $first->payment_details,
                $first->payment_method,
                $total,
            );

            $itemsDesc = $lines
                ->map(fn (ProductSale $line): string => "{$line->quantity}x ".($line->product?->name ?? 'Produto'))
                ->implode(', ');

            $entries->push([
                'id' => "sale-group-{$groupId}",
                'received_at' => $first->created_at,
                'date_formatted' => $first->created_at?->format('d/m/Y H:i') ?? '—',
                'origin' => 'product',
                'origin_label' => 'Produto',
                'origin_color' => 'info',
                'client_or_source' => $first->client_name ?: 'Venda balcão',
                'description' => $itemsDesc,
                'professional_id' => $first->professional_id,
                'professional_name' => $first->professional?->display_name ?? $first->professional?->name ?? '—',
                'payment_breakdown' => $breakdown,
                'payment_method_label' => $this->formatBreakdownLabel($breakdown),
                'amount' => $total,
            ]);
        }

        foreach ($standaloneSales->whereNull('sale_group_id') as $sale) {
            $total = round((float) $sale->total_price, 2);
            if ($total <= 0) {
                continue;
            }

            $breakdown = PaymentBreakdown::totals(
                $sale->payment_details,
                $sale->payment_method,
                $total,
            );

            $entries->push([
                'id' => "sale-{$sale->id}",
                'received_at' => $sale->created_at,
                'date_formatted' => $sale->created_at?->format('d/m/Y H:i') ?? '—',
                'origin' => 'product',
                'origin_label' => 'Produto',
                'origin_color' => 'info',
                'client_or_source' => $sale->client_name ?: 'Venda balcão',
                'description' => "{$sale->quantity}x ".($sale->product?->name ?? 'Produto'),
                'professional_id' => $sale->professional_id,
                'professional_name' => $sale->professional?->display_name ?? $sale->professional?->name ?? '—',
                'payment_breakdown' => $breakdown,
                'payment_method_label' => $this->formatBreakdownLabel($breakdown),
                'amount' => $total,
            ]);
        }

        // 3. Assinaturas do Clube e Entradas Avulsas de Caixa (somente quando não filtrado por profissional)
        if (! $professionalId) {
            $cashInflows = CashMovement::query()
                ->where('barbershop_id', $barbershopId)
                ->where('type', 'inflow')
                ->whereDate('date', '>=', $startStr)
                ->whereDate('date', '<=', $endStr)
                ->with('user')
                ->get()
                ->reject(fn (CashMovement $movement): bool => $this->isAutomatedCheckoutMovement($movement->description));

            foreach ($cashInflows as $movement) {
                $amount = round((float) $movement->amount, 2);
                if ($amount <= 0) {
                    continue;
                }

                $isClub = str_starts_with($movement->description, 'Clube (')
                    || str_starts_with($movement->description, 'Renovação Clube (');

                $parsedMethod = $this->extractMethodFromDescription($movement->description);
                $breakdown = $this->singleMethodBreakdown($parsedMethod, $amount);

                $cleanDescription = $this->stripMethodTag($movement->description);
                $receivedAt = $movement->created_at ?? $movement->date;

                $entries->push([
                    'id' => "cash-{$movement->id}",
                    'received_at' => $receivedAt,
                    'date_formatted' => $movement->date?->format('d/m/Y') ?? ($receivedAt ? Carbon::parse($receivedAt)->format('d/m/Y') : '—'),
                    'origin' => $isClub ? 'club' : 'manual',
                    'origin_label' => $isClub ? 'Clube' : 'Entrada Avulsa',
                    'origin_color' => $isClub ? 'success' : 'gray',
                    'client_or_source' => $isClub ? 'Clube de Assinatura' : ($movement->user?->name ?? 'Caixa'),
                    'description' => $cleanDescription,
                    'professional_id' => null,
                    'professional_name' => '—',
                    'payment_breakdown' => $breakdown,
                    'payment_method_label' => $this->formatBreakdownLabel($breakdown),
                    'amount' => $amount,
                ]);
            }
        }

        // Aplica filtros de origem e forma de pagamento
        $filtered = $this->applyFilters($entries, $normalizedOrigin, $normalizedMethod);

        // Ordena do mais recente para o mais antigo
        $sorted = $filtered
            ->sortByDesc(fn (array $item): int => $item['received_at'] ? Carbon::parse($item['received_at'])->getTimestamp() : 0)
            ->values();

        $byOrigin = [
            'appointment' => 0.0,
            'product' => 0.0,
            'club' => 0.0,
            'manual' => 0.0,
        ];

        $byMethod = [
            'pix' => 0.0,
            'dinheiro' => 0.0,
            'debito' => 0.0,
            'credito' => 0.0,
            'outros' => 0.0,
        ];

        $totalReceived = 0.0;
        foreach ($sorted as $entry) {
            $totalReceived += (float) $entry['amount'];
            $byOrigin[$entry['origin']] = round(($byOrigin[$entry['origin']] ?? 0.0) + (float) $entry['amount'], 2);

            foreach ($entry['payment_breakdown'] as $method => $methodAmount) {
                if ($normalizedMethod && $method !== $normalizedMethod) {
                    continue;
                }
                $byMethod[$method] = round(($byMethod[$method] ?? 0.0) + (float) $methodAmount, 2);
            }
        }

        $totalReceived = round($totalReceived, 2);
        $entriesCount = $sorted->count();
        $averageTicket = $entriesCount > 0 ? round($totalReceived / $entriesCount, 2) : 0.0;

        // Comissões geradas no período (serviços + vendas avulsas de produtos)
        $commissionsTotal = round(
            (float) $appointments->sum('commission_amount')
            + (float) $standaloneSales->sum('commission_amount'),
            2,
        );

        // Contas efetivamente pagas no período
        $paidPayablesQuery = Payable::query()
            ->where('barbershop_id', $barbershopId)
            ->where('status', 'paid')
            ->whereDate('payment_date', '>=', $startStr)
            ->whereDate('payment_date', '<=', $endStr);

        $paidPayablesCount = $paidPayablesQuery->count();
        $paidPayablesTotal = round((float) $paidPayablesQuery->get()->sum(
            fn (Payable $payable): float => (float) ($payable->amount_paid ?: $payable->amount),
        ), 2);

        $netResult = round($totalReceived - $commissionsTotal - $paidPayablesTotal, 2);

        return [
            'start_date' => $startStr,
            'end_date' => $endStr,
            'total_received' => $totalReceived,
            'entries_count' => $entriesCount,
            'average_ticket' => $averageTicket,
            'by_origin' => $byOrigin,
            'by_method' => $byMethod,
            'commissions_total' => $commissionsTotal,
            'paid_payables_total' => $paidPayablesTotal,
            'paid_payables_count' => $paidPayablesCount,
            'net_result' => $netResult,
            'entries' => $sorted->all(),
        ];
    }

    /**
     * Formata a descrição padronizada para lançamentos de recebimento avulso.
     */
    public static function formatManualIncomeDescription(string $description, string $paymentMethod): string
    {
        $methodLabel = match ($paymentMethod) {
            'pix' => 'PIX',
            'dinheiro' => 'Dinheiro',
            'debito' => 'Débito',
            'credito' => 'Crédito',
            default => 'Outros',
        };

        return self::MANUAL_PREFIX." [{$methodLabel}]: ".trim($description);
    }

    private function applyFilters(Collection $entries, ?string $origin, ?string $paymentMethod): Collection
    {
        return $entries
            ->when($origin !== null, fn (Collection $col): Collection => $col->where('origin', $origin))
            ->when($paymentMethod !== null, function (Collection $col) use ($paymentMethod): Collection {
                return $col
                    ->filter(fn (array $item): bool => (float) ($item['payment_breakdown'][$paymentMethod] ?? 0.0) > 0)
                    ->map(function (array $item) use ($paymentMethod): array {
                        $methodAmount = round((float) ($item['payment_breakdown'][$paymentMethod] ?? 0.0), 2);
                        $item['amount'] = $methodAmount;
                        $item['payment_breakdown'] = $this->singleMethodBreakdown($paymentMethod, $methodAmount);
                        $item['payment_method_label'] = $this->methodLabel($paymentMethod);

                        return $item;
                    });
            });
    }

    private function isAutomatedCheckoutMovement(?string $description): bool
    {
        $desc = (string) $description;

        return str_starts_with($desc, 'Corte/Serviço:')
            || str_starts_with($desc, 'Clube + Produtos:')
            || str_starts_with($desc, 'Fidelidade + Produtos:')
            || str_starts_with($desc, 'Venda de produto:')
            || str_starts_with($desc, 'Venda de produtos no balcão');
    }

    private function extractMethodFromDescription(?string $description): string
    {
        $desc = mb_strtolower((string) $description);

        if (str_contains($desc, '[pix]')) {
            return 'pix';
        }
        if (str_contains($desc, '[dinheiro]')) {
            return 'dinheiro';
        }
        if (str_contains($desc, '[débito]') || str_contains($desc, '[debito]')) {
            return 'debito';
        }
        if (str_contains($desc, '[crédito]') || str_contains($desc, '[credito]')) {
            return 'credito';
        }

        return 'outros';
    }

    private function stripMethodTag(?string $description): string
    {
        $cleaned = preg_replace('/\s*\[(PIX|Dinheiro|Débito|Debito|Crédito|Credito|Outros)\]/iu', '', (string) $description);

        return trim($cleaned ?: (string) $description);
    }

    /**
     * @return array<string, float>
     */
    private function singleMethodBreakdown(string $method, float $amount): array
    {
        $base = ['pix' => 0.0, 'dinheiro' => 0.0, 'debito' => 0.0, 'credito' => 0.0, 'outros' => 0.0];
        $key = array_key_exists($method, $base) ? $method : 'outros';
        $base[$key] = round($amount, 2);

        return $base;
    }

    /**
     * @param  array<string, float>  $breakdown
     */
    private function formatBreakdownLabel(array $breakdown): string
    {
        $active = [];
        foreach ($breakdown as $method => $amount) {
            if ((float) $amount > 0) {
                $active[] = $this->methodLabel($method);
            }
        }

        if ($active === []) {
            return 'Outros';
        }

        return implode(' + ', $active);
    }

    private function methodLabel(string $method): string
    {
        return match ($method) {
            'pix' => 'PIX',
            'dinheiro' => 'Dinheiro',
            'debito' => 'Débito',
            'credito' => 'Crédito',
            default => 'Outros',
        };
    }
}
