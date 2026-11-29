<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Barbershop;
use App\Models\Professional;
use App\Models\Service;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use UnitEnum;

class QuickOnboardingPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rocket-launch';

    protected static string|UnitEnum|null $navigationGroup = 'Atendimento';

    protected static ?string $navigationLabel = 'Primeiros Passos';

    protected static ?string $title = 'Primeiros Passos — Configure em 3 minutos';

    protected static ?string $slug = 'primeiros-passos';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.quick-onboarding-page';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->check() && ! auth()->user()?->isRestrictedBarber();
    }

    public static function shouldRegisterNavigation(): bool
    {
        if (! static::canAccess()) {
            return false;
        }

        $tenant = filament()->getTenant();

        return $tenant instanceof Barbershop && $tenant->needsOnboarding();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        $openingHours = $shop->opening_hours ?? [];
        $primaryProfessional = Professional::query()
            ->where('barbershop_id', $shop->id)
            ->orderBy('display_order')
            ->orderBy('id')
            ->first();

        $services = Service::query()
            ->where('barbershop_id', $shop->id)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => (float) $service->price,
                'duration_minutes' => (int) $service->duration_minutes,
            ])
            ->all();

        $this->form->fill([
            'name' => $shop->name,
            'whatsapp' => $shop->whatsapp,
            'city' => $shop->city,
            'headline' => $shop->headline ?: 'Agende seu horário online em segundos',
            'opening_days' => $openingHours['days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
            'start_time' => $openingHours['start_time'] ?? '09:00',
            'end_time' => $openingHours['end_time'] ?? '19:00',
            'slot_interval' => (int) ($openingHours['slot_interval'] ?? 30),
            'professional_id' => $primaryProfessional?->id,
            'professional_name' => $primaryProfessional?->name ?? (auth()->user()?->name ?? 'Barbeiro Principal'),
            'professional_commission_rate' => (float) ($primaryProfessional?->commission_rate ?? 50.00),
            'services' => $services,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Onboarding Rápido')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('1. Barbearia & Horários')
                            ->icon('heroicon-m-building-storefront')
                            ->schema([
                                Section::make('Dados principais da barbearia')
                                    ->description('Essas informações aparecem na sua página pública de agendamento online.')
                                    ->schema([
                                        TextInput::make('name')
                                            ->label('Nome da Barbearia')
                                            ->required()
                                            ->maxLength(120)
                                            ->columnSpanFull(),
                                        TextInput::make('whatsapp')
                                            ->label('WhatsApp da Barbearia (com DDD)')
                                            ->tel()
                                            ->required()
                                            ->maxLength(25)
                                            ->columnSpanFull(),
                                        TextInput::make('city')
                                            ->label('Cidade / UF')
                                            ->placeholder('Ex: Fortaleza / CE')
                                            ->maxLength(100)
                                            ->columnSpanFull(),
                                        TextInput::make('headline')
                                            ->label('Frase de destaque na página pública')
                                            ->placeholder('Ex: Agende seu horário online em segundos')
                                            ->maxLength(160)
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull(),

                                Section::make('Horário de funcionamento')
                                    ->description('Define quais dias e horários ficarão liberados para seus clientes agendarem.')
                                    ->schema([
                                        CheckboxList::make('opening_days')
                                            ->label('Dias de atendimento')
                                            ->options([
                                                'mon' => 'Segunda-feira',
                                                'tue' => 'Terça-feira',
                                                'wed' => 'Quarta-feira',
                                                'thu' => 'Quinta-feira',
                                                'fri' => 'Sexta-feira',
                                                'sat' => 'Sábado',
                                                'sun' => 'Domingo',
                                            ])
                                            ->required()
                                            ->columnSpanFull(),
                                        TextInput::make('start_time')
                                            ->label('Horário de abertura')
                                            ->type('time')
                                            ->required()
                                            ->columnSpanFull(),
                                        TextInput::make('end_time')
                                            ->label('Horário de fechamento')
                                            ->type('time')
                                            ->required()
                                            ->columnSpanFull(),
                                        Select::make('slot_interval')
                                            ->label('Intervalo entre horários na agenda')
                                            ->options([
                                                15 => 'A cada 15 minutos',
                                                30 => 'A cada 30 minutos (Recomendado)',
                                                45 => 'A cada 45 minutos',
                                                60 => 'A cada 60 minutos',
                                            ])
                                            ->required()
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('2. Equipe & Serviços')
                            ->icon('heroicon-m-scissors')
                            ->schema([
                                Section::make('Profissional principal')
                                    ->description('Já criamos seu perfil de atendimento para o link público funcionar imediatamente. Você pode adicionar mais barbeiros depois em Equipe.')
                                    ->schema([
                                        Hidden::make('professional_id'),
                                        TextInput::make('professional_name')
                                            ->label('Nome exibido para o cliente')
                                            ->required()
                                            ->maxLength(120)
                                            ->columnSpanFull(),
                                        TextInput::make('professional_commission_rate')
                                            ->label('Comissão padrão (%)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(100)
                                            ->suffix('%')
                                            ->required()
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull(),

                                Section::make('Seus serviços iniciais')
                                    ->description('Ajuste os preços e durações dos serviços pré-cadastrados ou adicione novos.')
                                    ->schema([
                                        Repeater::make('services')
                                            ->label('Serviços oferecidos')
                                            ->addActionLabel('Adicionar serviço')
                                            ->minItems(1)
                                            ->schema([
                                                Hidden::make('id'),
                                                TextInput::make('name')
                                                    ->label('Nome do serviço')
                                                    ->required()
                                                    ->maxLength(120)
                                                    ->columnSpanFull(),
                                                TextInput::make('price')
                                                    ->label('Preço (R$)')
                                                    ->numeric()
                                                    ->prefix('R$')
                                                    ->minValue(0)
                                                    ->required()
                                                    ->columnSpanFull(),
                                                Select::make('duration_minutes')
                                                    ->label('Duração')
                                                    ->options([
                                                        15 => '15 minutos',
                                                        20 => '20 minutos',
                                                        30 => '30 minutos',
                                                        40 => '40 minutos',
                                                        45 => '45 minutos',
                                                        60 => '60 minutos',
                                                        90 => '90 minutos',
                                                    ])
                                                    ->required()
                                                    ->columnSpanFull(),
                                            ])
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('3. Seu Link no Ar!')
                            ->icon('heroicon-m-rocket-launch')
                            ->schema([
                                Section::make('Divulgue na bio do Instagram e WhatsApp')
                                    ->description('Sua página de agendamento já está pronta! Copie o link abaixo e comece a receber clientes.')
                                    ->schema([
                                        View::make('filament.pages.partials.onboarding-launch-panel')
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    public function getBarbershopProperty(): ?Barbershop
    {
        $tenant = filament()->getTenant();

        return $tenant instanceof Barbershop ? $tenant->loadMissing('saasPlan') : null;
    }

    public function saveProgress(bool $markComplete = false): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        $state = $this->form->getState();

        $shop->forceFill([
            'name' => trim((string) $state['name']),
            'whatsapp' => trim((string) $state['whatsapp']),
            'city' => filled($state['city'] ?? null) ? trim((string) $state['city']) : null,
            'headline' => filled($state['headline'] ?? null) ? trim((string) $state['headline']) : null,
            'opening_hours' => [
                'days' => array_values((array) ($state['opening_days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'])),
                'start_time' => (string) ($state['start_time'] ?? '09:00'),
                'end_time' => (string) ($state['end_time'] ?? '19:00'),
                'slot_interval' => max(15, (int) ($state['slot_interval'] ?? 30)),
            ],
            'onboarding_completed_at' => $markComplete ? ($shop->onboarding_completed_at ?? now()) : $shop->onboarding_completed_at,
        ])->save();

        // Atualiza ou cria profissional principal
        $professionalId = $state['professional_id'] ?? null;
        $professional = $professionalId
            ? Professional::query()->where('barbershop_id', $shop->id)->find($professionalId)
            : null;

        if ($professional) {
            $professional->update([
                'name' => trim((string) $state['professional_name']),
                'commission_rate' => (float) ($state['professional_commission_rate'] ?? 50.00),
                'work_start_time' => $state['start_time'].':00',
                'work_end_time' => $state['end_time'].':00',
            ]);
        } elseif ($shop->canAddProfessional()) {
            Professional::create([
                'barbershop_id' => $shop->id,
                'user_id' => auth()->id(),
                'name' => trim((string) $state['professional_name']),
                'commission_rate' => (float) ($state['professional_commission_rate'] ?? 50.00),
                'is_active' => true,
                'work_start_time' => $state['start_time'].':00',
                'work_end_time' => $state['end_time'].':00',
                'display_order' => 1,
            ]);
        }

        // Atualiza/cria serviços informados
        $order = 1;
        foreach ((array) ($state['services'] ?? []) as $item) {
            $serviceId = $item['id'] ?? null;
            $payload = [
                'name' => trim((string) $item['name']),
                'price' => (float) $item['price'],
                'duration_minutes' => max(15, (int) $item['duration_minutes']),
                'display_order' => $order++,
                'is_active' => true,
            ];

            if ($serviceId) {
                $existing = Service::query()->where('barbershop_id', $shop->id)->find($serviceId);
                if ($existing) {
                    $existing->update($payload);

                    continue;
                }
            }

            Service::create(array_merge($payload, ['barbershop_id' => $shop->id]));
        }

        if ($markComplete) {
            Notification::make()
                ->title('Barbearia configurada com sucesso!')
                ->body('Seu link de agendamento está pronto para receber clientes.')
                ->success()
                ->send();

            $this->redirect(DailySchedule::getUrl(['tenant' => $shop->slug]));

            return;
        }

        Notification::make()
            ->title('Alterações salvas!')
            ->success()
            ->send();
    }

    public function completeOnboarding(): void
    {
        $this->saveProgress(markComplete: true);
    }
}
