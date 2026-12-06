<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\MonthlyDreService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class MonthlyDrePage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $navigationLabel = 'DRE Mensal';

    protected static ?string $title = 'DRE Mensal Simplificado';

    protected static ?string $slug = 'dre-mensal';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.monthly-dre-page';

    public string $selectedMonth = ''; // Y-m

    public static function canAccess(): bool
    {
        return auth()->user() instanceof User
            && Filament::getTenant() !== null
            && ! auth()->user()->isRestrictedBarber();
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return 'full';
    }

    public function mount(): void
    {
        $this->selectedMonth = now()->format('Y-m');
    }

    public function setCurrentMonth(): void
    {
        $this->selectedMonth = now()->format('Y-m');
    }

    public function previousMonth(): void
    {
        $date = $this->resolveSelectedCarbon()->subMonthNoOverflow();
        $this->selectedMonth = $date->format('Y-m');
    }

    public function nextMonth(): void
    {
        $date = $this->resolveSelectedCarbon()->addMonthNoOverflow();
        $this->selectedMonth = $date->format('Y-m');
    }

    /**
     * @return array<string, mixed>
     */
    public function getDreProperty(): array
    {
        $tenant = Filament::getTenant();
        $date = $this->resolveSelectedCarbon();

        if (! $tenant) {
            return app(MonthlyDreService::class)->generate(0, (int) $date->year, (int) $date->month);
        }

        return app(MonthlyDreService::class)->generate(
            (int) $tenant->getKey(),
            (int) $date->year,
            (int) $date->month,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Exportar CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->exportCsv()),
        ];
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        $dre = $this->dre;
        $filename = sprintf('dre-mensal-%04d-%02d.csv', $dre['year'], $dre['month']);

        return response()->streamDownload(function () use ($dre): void {
            $handle = fopen('php://output', 'w');
            if (! $handle) {
                return;
            }

            $fmt = fn (float $value): string => number_format($value, 2, ',', '.');
            $pct = fn (float $value): string => number_format($value, 1, ',', '.').'%';
            $gross = (float) $dre['gross_revenue'];
            $share = fn (float $value): string => $gross > 0 ? $pct(($value / $gross) * 100) : '0,0%';

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Linha DRE', "Valor ({$dre['period_label']})", '% Receita'], ';');

            fputcsv($handle, ['(+) Receita Bruta Total', $fmt($gross), '100,0%'], ';');
            fputcsv($handle, ['    Atendimentos', $fmt((float) ($dre['revenue_by_origin']['appointment'] ?? 0)), $share((float) ($dre['revenue_by_origin']['appointment'] ?? 0))], ';');
            fputcsv($handle, ['    Produtos (Balcão)', $fmt((float) ($dre['revenue_by_origin']['product'] ?? 0)), $share((float) ($dre['revenue_by_origin']['product'] ?? 0))], ';');
            fputcsv($handle, ['    Clube de Assinatura', $fmt((float) ($dre['revenue_by_origin']['club'] ?? 0)), $share((float) ($dre['revenue_by_origin']['club'] ?? 0))], ';');
            fputcsv($handle, ['    Entradas Avulsas', $fmt((float) ($dre['revenue_by_origin']['manual'] ?? 0)), $share((float) ($dre['revenue_by_origin']['manual'] ?? 0))], ';');

            fputcsv($handle, ['(-) Comissões da Equipe', $fmt(-(float) $dre['commissions_total']), $share((float) $dre['commissions_total'])], ';');
            fputcsv($handle, ['(-) Custo de Produtos (CMV)', $fmt(-(float) $dre['cmv_total']), $share((float) $dre['cmv_total'])], ';');
            fputcsv($handle, ['(=) Margem de Contribuição', $fmt((float) $dre['contribution_margin']), $pct((float) $dre['contribution_margin_pct'])], ';');

            fputcsv($handle, ['(-) Despesas Operacionais (Contas Pagas)', $fmt(-(float) $dre['operating_expenses_total']), $share((float) $dre['operating_expenses_total'])], ';');
            foreach ($dre['expenses_by_category'] as $row) {
                $safeCategory = $this->sanitizeCsvCell((string) $row['category']);
                fputcsv($handle, ["    {$safeCategory} ({$row['count']})", $fmt(-(float) $row['total']), $pct((float) $row['share_of_revenue_pct'])], ';');
            }

            fputcsv($handle, ['(=) Lucro Líquido Real', $fmt((float) $dre['net_profit']), $pct((float) $dre['net_margin_pct'])], ';');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function sanitizeCsvCell(string $value): string
    {
        $trimmed = ltrim($value);
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function resolveSelectedCarbon(): Carbon
    {
        if (preg_match('/^\d{4}-\d{2}$/', $this->selectedMonth)) {
            return Carbon::createFromFormat('Y-m-d', "{$this->selectedMonth}-01")->startOfMonth();
        }

        return now()->startOfMonth();
    }
}
