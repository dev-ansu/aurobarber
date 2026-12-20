<?php

namespace App\Filament\Widgets;

use App\Models\Appointment;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TodayAppointmentsTableWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected function getTableHeading(): string
    {
        return 'Agendamentos de Hoje';
    }

    public function table(Table $table): Table
    {
        $tenant = filament()->getTenant();

        return $table
            ->query(
                Appointment::query()
                    ->where('barbershop_id', $tenant?->id ?? 0)
                    ->where('is_blocked_slot', false)
                    ->when(
                        auth()->user()?->isRestrictedBarber(),
                        fn ($q) => $q->where('professional_id', auth()->user()->resolveProfessionalId($tenant?->id) ?? 0)
                    )
                    ->whereDate('scheduled_at', now()->format('Y-m-d'))
                    ->with(['professional', 'service', 'services'])
                    ->orderBy('scheduled_at')
            )
            ->columns([
                Split::make([
                    Tables\Columns\TextColumn::make('scheduled_at')
                        ->label('Horário')
                        ->time('H:i')
                        ->badge()
                        ->color('primary')
                        ->grow(false),

                    Stack::make([
                        Tables\Columns\TextColumn::make('client_name')
                            ->label('Cliente')
                            ->weight('bold')
                            ->searchable(),

                        Tables\Columns\TextColumn::make('services_summary')
                            ->label('Serviço(s)')
                            ->size('xs')
                            ->color('gray'),
                    ])->space(1),

                    Tables\Columns\TextColumn::make('professional.name')
                        ->label('Barbeiro')
                        ->badge()
                        ->color('gray')
                        ->visibleFrom('md'),

                    Stack::make([
                        Tables\Columns\TextColumn::make('service_price')
                            ->label('Valor')
                            ->money('BRL')
                            ->weight('bold')
                            ->color('success')
                            ->alignEnd(),

                        Tables\Columns\TextColumn::make('status_label')
                            ->label('Status')
                            ->badge()
                            ->alignEnd()
                            ->color(fn (Appointment $record): string => match ($record->status) {
                                'scheduled' => 'warning',
                                'confirmed' => 'info',
                                'in_progress' => 'purple',
                                'completed' => 'success',
                                'no_show' => 'danger',
                                default => 'gray',
                            }),
                    ])->space(1)->grow(false),
                ])->from('xs'),
            ])
            ->recordUrl(fn (): string => filament()->getTenant()
                ? filament()->getTenant()->panelUrl('daily-schedule')
                : url('/painel'))
            ->emptyStateHeading('Nenhum agendamento para hoje')
            ->emptyStateDescription('Quando novos clientes agendarem, os horários aparecerão aqui em tempo real.')
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->headerActions([
                Action::make('openSchedule')
                    ->label(fn (): string => auth()->user()?->isRestrictedBarber()
                        ? 'Abrir Minha Agenda'
                        : 'Abrir Agenda Diária')
                    ->icon('heroicon-m-arrow-right')
                    ->iconPosition('after')
                    ->url(fn (): string => filament()->getTenant() ? filament()->getTenant()->panelUrl('daily-schedule') : url('/painel'))
                    ->color('primary')
                    ->size('sm'),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
