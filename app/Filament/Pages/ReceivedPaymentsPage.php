<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\CashMovement;
use App\Models\Payable;
use App\Models\User;
use App\Services\ReceivedPaymentsService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ReceivedPaymentsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wallet';

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $navigationLabel = 'Contas recebidas';

    protected static ?string $title = 'Contas Recebidas & Receitas';

    protected static ?string $slug = 'contas-recebidas';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.received-payments-page';

    public string $periodPreset = 'month'; // month, week, today, last_month, custom

    public string $startDate = '';

    public string $endDate = '';

    public string $originFilter = 'all'; // all, appointment, product, club, manual

    public string $methodFilter = 'all'; // all, pix, dinheiro, debito, credito, outros

    public ?int $professionalId = null;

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
        $this->applyPreset('month');
    }

    public function applyPreset(string $preset): void
    {
        $this->periodPreset = $preset;
        $today = Carbon::today();

        match ($preset) {
            'today' => [
                $this->startDate = $today->toDateString(),
                $this->endDate = $today->toDateString(),
            ],
            'week' => (function () use ($today): void {
                [$start, $end] = Payable::weekRange($today);
                $this->startDate = $start->toDateString();
                $this->endDate = $end->toDateString();
            })(),
            'month' => (function () use ($today): void {
                [$start, $end] = Payable::monthRange($today);
                $this->startDate = $start->toDateString();
                $this->endDate = $end->toDateString();
            })(),
            'last_month' => (function () use ($today): void {
                [$start, $end] = Payable::monthRange($today->copy()->subMonthNoOverflow());
                $this->startDate = $start->toDateString();
                $this->endDate = $end->toDateString();
            })(),
            default => null,
        };
    }

    public function updatedStartDate(): void
    {
        $this->periodPreset = 'custom';
    }

    public function updatedEndDate(): void
    {
        $this->periodPreset = 'custom';
    }

    public function getProfessionalsProperty(): Collection
    {
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return collect();
        }

        return $tenant->professionals()
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportProperty(): array
    {
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return [
                'start_date' => $this->startDate,
                'end_date' => $this->endDate,
                'total_received' => 0.0,
                'entries_count' => 0,
                'average_ticket' => 0.0,
                'by_origin' => ['appointment' => 0.0, 'product' => 0.0, 'club' => 0.0, 'manual' => 0.0],
                'by_method' => ['pix' => 0.0, 'dinheiro' => 0.0, 'debito' => 0.0, 'credito' => 0.0, 'outros' => 0.0],
                'commissions_total' => 0.0,
                'paid_payables_total' => 0.0,
                'paid_payables_count' => 0,
                'net_result' => 0.0,
                'entries' => [],
            ];
        }

        $start = Carbon::parse($this->startDate ?: today()->startOfMonth()->toDateString());
        $end = Carbon::parse($this->endDate ?: today()->endOfMonth()->toDateString());

        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        return app(ReceivedPaymentsService::class)->generate(
            barbershopId: (int) $tenant->getKey(),
            startDate: $start,
            endDate: $end,
            origin: $this->originFilter,
            paymentMethod: $this->methodFilter,
            professionalId: $this->professionalId ?: null,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('registerIncome')
                ->label('Novo Recebimento Avulso')
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->modalHeading('Registrar Recebimento Avulso')
                ->modalDescription('Use para entradas fora da agenda/PDV, como aluguel de cadeira, curso ou venda avulsa.')
                ->modalSubmitActionLabel('Registrar Recebimento')
                ->modalWidth(Width::Medium)
                ->schema([
                    TextInput::make('description')
                        ->label('Descrição do recebimento')
                        ->placeholder('Ex: Aluguel de cadeira, Parceria, Evento...')
                        ->required()
                        ->maxLength(200),

                    TextInput::make('amount')
                        ->label('Valor recebido (R$)')
                        ->prefix('R$')
                        ->numeric()
                        ->minValue(0.01)
                        ->required(),

                    DatePicker::make('date')
                        ->label('Data do recebimento')
                        ->default(today())
                        ->required(),

                    Select::make('payment_method')
                        ->label('Forma de recebimento')
                        ->options([
                            'pix' => 'PIX',
                            'dinheiro' => 'Dinheiro',
                            'debito' => 'Cartão de Débito',
                            'credito' => 'Cartão de Crédito',
                            'outros' => 'Transferência / Outros',
                        ])
                        ->default('pix')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    abort_unless(static::canAccess(), 403);

                    $tenant = Filament::getTenant();
                    if (! $tenant || ! auth()->user()?->canAccessTenant($tenant)) {
                        return;
                    }

                    CashMovement::create([
                        'barbershop_id' => $tenant->getKey(),
                        'user_id' => auth()->id(),
                        'type' => 'inflow',
                        'amount' => round((float) $data['amount'], 2),
                        'description' => ReceivedPaymentsService::formatManualIncomeDescription(
                            (string) $data['description'],
                            (string) ($data['payment_method'] ?? 'outros'),
                        ),
                        'date' => Carbon::parse((string) $data['date'])->toDateString(),
                    ]);

                    Notification::make()
                        ->title('Recebimento avulso registrado!')
                        ->success()
                        ->send();
                }),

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

        $report = $this->report;
        $filename = "contas-recebidas-{$report['start_date']}-a-{$report['end_date']}.csv";

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            if (! $handle) {
                return;
            }

            // BOM UTF-8 para abrir corretamente com acentos no Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Data', 'Origem', 'Cliente / Fonte', 'Descrição', 'Profissional', 'Forma de Pagamento', 'Valor (R$)'], ';');

            foreach ($report['entries'] as $entry) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell((string) $entry['date_formatted']),
                    $this->sanitizeCsvCell((string) $entry['origin_label']),
                    $this->sanitizeCsvCell((string) $entry['client_or_source']),
                    $this->sanitizeCsvCell((string) $entry['description']),
                    $this->sanitizeCsvCell((string) $entry['professional_name']),
                    $this->sanitizeCsvCell((string) $entry['payment_method_label']),
                    number_format((float) $entry['amount'], 2, ',', '.'),
                ], ';');
            }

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
}
