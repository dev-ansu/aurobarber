<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BarbershopResource\Pages;
use App\Models\Barbershop;
use App\Models\BarbershopModule;
use App\Models\SaasPlan;
use App\Models\User;
use App\Services\EvolutionApiService;
use App\Services\LocalBackupManager;
use App\Services\TenantService;
use App\Services\WhatsAppEntitlementService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

class BarbershopResource extends Resource
{
    protected static ?string $model = Barbershop::class;

    protected static bool $isScopedToTenant = false;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static string|\UnitEnum|null $navigationGroup = 'SaaS Master';

    protected static ?string $navigationLabel = 'Todas as Barbearias';

    protected static ?string $modelLabel = 'Barbearia';

    protected static ?string $pluralModelLabel = 'Barbearias';

    public static function canViewAny(): bool
    {
        $panel = filament()->getCurrentPanel();
        if ($panel && $panel->getId() !== 'saas') {
            return false;
        }

        return auth()->user()?->role === 'master_admin';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Barbearia')
                    ->tabs([
                        Tab::make('Identidade & Marca')
                            ->icon('heroicon-o-building-storefront')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome da Barbearia')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                Forms\Components\Select::make('parent_id')
                                    ->label('Vínculo de Rede: Barbearia Matriz (Opcional)')
                                    ->placeholder('Esta unidade é uma Barbearia Matriz / Independente')
                                    ->relationship('parent', 'name', fn (Builder $query, ?Barbershop $record) => $query->whereNull('parent_id')->when($record, fn ($q) => $q->where('id', '!=', $record->id)))
                                    ->searchable()
                                    ->preload()
                                    ->helperText('Se esta unidade for uma filial de outra barbearia, selecione a matriz aqui. Filiais compartilham a assinatura e limites da matriz.')
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('slug')
                                    ->label('Link Exclusivo (Slug)')
                                    ->prefix(fn (): string => Barbershop::publicSlugPrefix())
                                    ->suffix(fn (): ?string => Barbershop::publicSlugSuffix())
                                    ->required()
                                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->withoutTrashed())
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('headline')
                                    ->label('Frase de Destaque / Slogan')
                                    ->placeholder('Ex: Tradição, Estilo e Barboterapia')
                                    ->columnSpanFull(),

                                Forms\Components\ColorPicker::make('brand_color')
                                    ->label('Cor da Marca')
                                    ->regex('/^#[0-9A-Fa-f]{6}$/')
                                    ->default('#d97706')
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('description')
                                    ->label('Sobre a Barbearia')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Contato & Localização')
                            ->icon('heroicon-o-map-pin')
                            ->schema([
                                Forms\Components\TextInput::make('whatsapp')
                                    ->label('WhatsApp de Atendimento')
                                    ->tel()
                                    ->placeholder('85999999999')
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('city')
                                    ->label('Cidade / UF')
                                    ->placeholder('Fortaleza / CE')
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('address')
                                    ->label('Endereço Completo')
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Proprietário & Acesso')
                            ->icon('heroicon-o-user-plus')
                            ->schema([
                                Forms\Components\Radio::make('owner_type')
                                    ->label('Definição do Proprietário')
                                    ->options([
                                        'new' => 'Cadastrar Novo Dono de Barbearia (Gera senha temporária e envia por e-mail)',
                                        'existing' => 'Vincular a Usuário Já Cadastrado no Sistema',
                                    ])
                                    ->default(fn (?Barbershop $record): string => $record?->owner_id ? 'existing' : 'new')
                                    ->live()
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('owner_name')
                                    ->label('Nome Completo do Proprietário')
                                    ->placeholder('Ex: Roberto Carlos da Silva')
                                    ->required(fn ($get) => $get('owner_type') === 'new')
                                    ->visible(fn ($get) => $get('owner_type') === 'new')
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('owner_email')
                                    ->label('E-mail de Acesso do Proprietário')
                                    ->email()
                                    ->placeholder('Ex: roberto@minhabarbearia.com.br')
                                    ->required(fn ($get) => $get('owner_type') === 'new')
                                    ->visible(fn ($get) => $get('owner_type') === 'new')
                                    ->helperText('Se este e-mail já está cadastrado, escolha “Vincular a Usuário Já Cadastrado” acima.')
                                    ->rule(
                                        Rule::unique('users', 'email'),
                                        fn (Get $get): bool => $get('owner_type') === 'new',
                                    )
                                    ->validationMessages([
                                        'unique' => 'Este e-mail já possui acesso. Selecione “Vincular a Usuário Já Cadastrado” e escolha essa conta.',
                                    ])
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('owner_phone')
                                    ->label('Telefone / WhatsApp do Proprietário')
                                    ->tel()
                                    ->placeholder('85999998888')
                                    ->visible(fn ($get) => $get('owner_type') === 'new')
                                    ->columnSpanFull(),

                                Forms\Components\Toggle::make('send_welcome_email')
                                    ->label('Enviar E-mail de Boas-Vindas com Senha Temporária e Instruções')
                                    ->helperText('O dono receberá o link do painel e a senha temporária, sendo obrigado a redefinir no primeiro acesso.')
                                    ->default(true)
                                    ->dehydrated()
                                    ->visible(fn ($get) => $get('owner_type') === 'new')
                                    ->columnSpanFull(),

                                Forms\Components\Select::make('owner_id')
                                    ->label('Selecione o Usuário Proprietário')
                                    ->relationship(
                                        name: 'owner',
                                        titleAttribute: 'name',
                                        modifyQueryUsing: function (Builder $query, ?Barbershop $record): Builder {
                                            return $query
                                                ->where('is_active', true)
                                                ->whereIn('role', ['owner', 'master_admin'])
                                                ->whereDoesntHave('professional')
                                                ->where(function (Builder $sub) use ($record) {
                                                    $sub->whereHas('ownedBarbershops', fn (Builder $q) => $q->withoutTrashed())
                                                        ->orWhereHas('barbershops', fn (Builder $q) => $q->withoutTrashed());

                                                    if ($record?->owner_id) {
                                                        $sub->orWhere('users.id', $record->owner_id);
                                                    }
                                                });
                                        }
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->required(fn ($get) => $get('owner_type') === 'existing')
                                    ->visible(fn ($get) => $get('owner_type') === 'existing')
                                    ->getOptionLabelFromRecordUsing(function (User $record): string {
                                        $primaryShop = $record->ownedBarbershops()->withoutTrashed()->first();
                                        $shopInfo = $primaryShop ? " • Barbearia: {$primaryShop->name}" : '';

                                        return "{$record->name} ({$record->email}){$shopInfo}";
                                    })
                                    ->helperText('Apenas proprietários ativos vinculados a barbearias ativas são listados. Profissionais da equipe e contas de testes excluídos são omitidos.')
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Horários & Funcionamento')
                            ->icon('heroicon-o-clock')
                            ->schema([
                                Forms\Components\CheckboxList::make('opening_hours.days')
                                    ->label('Dias de Funcionamento da Barbearia')
                                    ->options([
                                        'mon' => 'Segunda-feira',
                                        'tue' => 'Terça-feira',
                                        'wed' => 'Quarta-feira',
                                        'thu' => 'Quinta-feira',
                                        'fri' => 'Sexta-feira',
                                        'sat' => 'Sábado',
                                        'sun' => 'Domingo',
                                    ])
                                    ->default(['mon', 'tue', 'wed', 'thu', 'fri', 'sat'])
                                    ->columns(2)
                                    ->columnSpanFull(),

                                Forms\Components\TimePicker::make('opening_hours.start_time')
                                    ->label('Horário Geral de Abertura')
                                    ->default('08:00')
                                    ->columnSpanFull(),

                                Forms\Components\TimePicker::make('opening_hours.end_time')
                                    ->label('Horário Geral de Fechamento')
                                    ->default('19:30')
                                    ->columnSpanFull(),

                                Forms\Components\Select::make('opening_hours.slot_interval')
                                    ->label('Intervalo entre Horários na Agenda')
                                    ->options([
                                        15 => 'A cada 15 minutos',
                                        30 => 'A cada 30 minutos (Padrão recomendável)',
                                        45 => 'A cada 45 minutos',
                                        60 => 'A cada 1 hora',
                                    ])
                                    ->default(30)
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Licença & Faturamento')
                            ->icon('heroicon-o-key')
                            ->schema([
                                Forms\Components\Select::make('saas_plan_id')
                                    ->label('Plano de Licenciamento')
                                    ->options(fn (): array => SaasPlan::query()
                                        ->orderBy('sort_order')
                                        ->get()
                                        ->mapWithKeys(fn (SaasPlan $plan): array => [
                                            $plan->id => $plan->name.' — R$ '.number_format((float) $plan->monthly_price, 2, ',', '.').'/mês (até '.$plan->max_units.' un.)',
                                        ])
                                        ->all())
                                    ->searchable()
                                    ->preload()
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $set): void {
                                        if ($state && ($plan = SaasPlan::query()->find($state))) {
                                            $set('monthly_price', (float) $plan->monthly_price);
                                            $set('max_units', (int) $plan->max_units);
                                        } else {
                                            $set('max_units', null);
                                        }
                                    })
                                    ->helperText('Selecione o plano contratado pela barbearia. O valor mensal e cota de unidades são preenchidos automaticamente e podem ser personalizados abaixo.')
                                    ->columnSpanFull(),

                                Forms\Components\Toggle::make('has_unrestricted_access')
                                    ->label('⭐ Cliente VIP / Acesso Irrestrito (Unidades e Recursos Ilimitados)')
                                    ->helperText('Ative para clientes pioneiros (ex: Cliente 0 - Barbearia Marinho) ou grandes redes franqueadas. Ignora todas as travas de cotas e unidades.')
                                    ->default(false)
                                    ->live()
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('max_units')
                                    ->label('Limite Máximo de Barbearias / Unidades Permitidas')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->placeholder(function (Get $get): string {
                                        $planId = $get('saas_plan_id');
                                        if ($planId && ($plan = SaasPlan::query()->find($planId))) {
                                            return "Herdado do plano ({$plan->name}): {$plan->max_units} un.";
                                        }

                                        return 'Ex: 1 (padrão) ou personalizado (ex: 3, 5, 10)';
                                    })
                                    ->disabled(fn (Get $get): bool => (bool) $get('has_unrestricted_access'))
                                    ->helperText(fn (Get $get): string => (bool) $get('has_unrestricted_access')
                                        ? 'Desabilitado porque o Cliente VIP possui unidades ilimitadas.'
                                        : 'Quantidade de barbearias (matriz + filiais) que esta conta pode operar. Se vazio, herda o valor do plano contratado.')
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('max_professionals')
                                    ->label('Limite de Barbeiros / Profissionais por Unidade')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->placeholder('Deixe vazio para ilimitado')
                                    ->helperText('Deixe vazio para ilimitado (padrão do AuroBarber) ou defina um teto por filial se contratado sob medida.')
                                    ->columnSpanFull(),

                                Forms\Components\Select::make('license_status')
                                    ->label('Status da Licença')
                                    ->options([
                                        'active' => '✅ Ativa (Acesso Liberado)',
                                        'trial' => '⏳ Em Teste / Degustação',
                                        'suspended' => '⛔ Suspensa (Acesso Bloqueado por Inadimplência)',
                                        'cancelled' => '❌ Cancelada / Encerrada',
                                    ])
                                    ->default('active')
                                    ->required()
                                    ->native(false)
                                    ->columnSpanFull(),

                                Forms\Components\DatePicker::make('license_expires_at')
                                    ->label('Data de Vencimento da Licença')
                                    ->default(now()->addDays(30))
                                    ->required()
                                    ->helperText('Após o vencimento, o sistema entra no período de carência antes do bloqueio total.')
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('grace_period_days')
                                    ->label('Dias de Carência (Tolerância)')
                                    ->numeric()
                                    ->default(5)
                                    ->minValue(0)
                                    ->helperText('Quantidade de dias que o cliente pode continuar acessando com alerta após vencer.')
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('monthly_price')
                                    ->label('Valor da Mensalidade (R$)')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->default(120.00)
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('suspension_reason')
                                    ->label('Motivo da Suspensão (Exibido na tela de bloqueio)')
                                    ->placeholder('Ex: Pendência no pagamento da mensalidade de Novembro')
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('license_notes')
                                    ->label('Observações Internas Financeiras / Contrato')
                                    ->rows(3)
                                    ->placeholder('Anotações internas sobre negociação, data de pagamento combinada, etc.')
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Split::make([
                    Stack::make([
                        Tables\Columns\TextColumn::make('name')
                            ->label('Barbearia')
                            ->searchable()
                            ->sortable()
                            ->weight('bold')
                            ->description(function (Barbershop $record): string {
                                $desc = $record->publicDisplayUrl();
                                if ($record->isBranch()) {
                                    $parentName = $record->parent?->name ?? 'Matriz';
                                    $desc .= " • ↳ Filial de {$parentName}";
                                } elseif ($record->relationLoaded('branches') && $record->branches->isNotEmpty()) {
                                    $count = $record->branches->count();
                                    $desc .= " • Matriz ({$count} ".($count === 1 ? 'filial' : 'filiais').')';
                                }

                                return $desc;
                            }),

                        Tables\Columns\TextColumn::make('owner.name')
                            ->label('Proprietário')
                            ->icon('heroicon-m-user')
                            ->size('xs')
                            ->color('gray')
                            ->placeholder('Sem proprietário vinculado')
                            ->searchable(),
                    ])->space(1),

                    Stack::make([
                        Tables\Columns\TextColumn::make('license_status')
                            ->label('Status Licença')
                            ->badge()
                            ->alignEnd()
                            ->color(fn (Barbershop $record): string => match ($record->license_status) {
                                'active' => $record->isInGracePeriod() ? 'warning' : 'success',
                                'trial' => 'primary',
                                'suspended', 'cancelled' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(function (Barbershop $record): string {
                                if ($record->isSuspended()) {
                                    return 'Suspensa';
                                }
                                if ($record->isInGracePeriod()) {
                                    return 'Em Carência';
                                }

                                return match ($record->license_status) {
                                    'active' => 'Ativa',
                                    'trial' => 'Em Teste',
                                    'cancelled' => 'Cancelada',
                                    default => $record->license_status ?? 'Ativa',
                                };
                            })
                            ->description(function (Barbershop $record): ?string {
                                if ($record->isInGracePeriod()) {
                                    return "Tolerância: {$record->graceDaysRemaining()}d";
                                }

                                return null;
                            }),

                        Tables\Columns\TextColumn::make('license_expires_at')
                            ->label('Vencimento')
                            ->date('d/m/Y')
                            ->size('xs')
                            ->alignEnd()
                            ->sortable()
                            ->description(function (Barbershop $record): string {
                                if (! $record->license_expires_at) {
                                    return 'Sem data';
                                }
                                $days = $record->daysRemaining();
                                if ($days < 0) {
                                    return abs($days).'d atrasado';
                                }
                                if ($days === 0) {
                                    return 'Vence hoje!';
                                }

                                return "Restam {$days}d";
                            }),
                    ])->space(1)->grow(false),
                ])->from('xs'),

                Panel::make([
                    Split::make([
                        Stack::make([
                            Tables\Columns\TextColumn::make('owner.email')
                                ->label('E-mail')
                                ->prefix('E-mail: ')
                                ->size('xs')
                                ->color('gray')
                                ->placeholder('—'),

                            Tables\Columns\TextColumn::make('city')
                                ->label('Cidade')
                                ->prefix('Cidade: ')
                                ->size('xs')
                                ->color('gray')
                                ->placeholder('—'),

                            Tables\Columns\TextColumn::make('unit_type')
                                ->label('Tipo')
                                ->badge()
                                ->state(function (Barbershop $record): string {
                                    if ($record->isBranch()) {
                                        return 'Filial';
                                    }
                                    $count = $record->relationLoaded('branches')
                                        ? $record->branches->count()
                                        : $record->branches()->count();

                                    return $count > 0 ? "Matriz ({$count} filiais)" : 'Matriz';
                                })
                                ->color(fn (Barbershop $record): string => match (true) {
                                    $record->isBranch() => 'warning',
                                    ($record->relationLoaded('branches') ? $record->branches->count() : $record->branches()->count()) > 0 => 'info',
                                    default => 'gray',
                                }),
                        ])->space(1),

                        Stack::make([
                            Tables\Columns\TextColumn::make('saasPlan.name')
                                ->label('Plano')
                                ->prefix('Plano: ')
                                ->badge()
                                ->color('primary')
                                ->placeholder('Personalizado')
                                ->sortable(),

                            Tables\Columns\TextColumn::make('monthly_price')
                                ->label('Mensalidade')
                                ->prefix('Mensalidade: ')
                                ->size('xs')
                                ->weight('bold')
                                ->formatStateUsing(function (Barbershop $record, $state): string {
                                    if ($record->isBranch()) {
                                        return 'Incluso na Matriz';
                                    }

                                    return 'R$ '.number_format((float) $state, 2, ',', '.');
                                })
                                ->color(fn (Barbershop $record): ?string => $record->isBranch() ? 'gray' : 'success')
                                ->sortable(),

                            Tables\Columns\TextColumn::make('units_quota')
                                ->label('Unidades')
                                ->badge()
                                ->state(function (Barbershop $record): string {
                                    if ($record->isBranch()) {
                                        return 'Filial (Rede)';
                                    }
                                    if ($record->hasUnrestrictedAccess()) {
                                        return 'VIP (Ilimitado)';
                                    }
                                    $allowed = $record->getAllowedUnits();
                                    $current = $record->getCurrentUnitsCount();

                                    return "{$current}/{$allowed} un.";
                                })
                                ->color(fn (Barbershop $record): string => match (true) {
                                    $record->isBranch() => 'gray',
                                    $record->hasUnrestrictedAccess() => 'success',
                                    default => ($record->getCurrentUnitsCount() >= $record->getAllowedUnits() ? 'warning' : 'info'),
                                }),

                            Tables\Columns\TextColumn::make('schema_name')
                                ->label('Isolamento DB')
                                ->badge()
                                ->formatStateUsing(fn (?string $state): string => $state ? "Schema: {$state}" : 'Public (Compartilhado)')
                                ->color(fn (?string $state): string => $state ? 'success' : 'gray'),
                        ])->space(1),
                    ])->from('md'),
                ])->collapsible(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('unit_type')
                    ->label('Tipo de Unidade')
                    ->options([
                        'matriz' => 'Apenas Barbearias Matrizes (Independentes)',
                        'branch' => 'Apenas Filiais de Redes',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (($data['value'] ?? null) === 'matriz') {
                            return $query->whereNull('parent_id');
                        }
                        if (($data['value'] ?? null) === 'branch') {
                            return $query->whereNotNull('parent_id');
                        }

                        return $query;
                    }),

                Tables\Filters\SelectFilter::make('parent_id')
                    ->label('Filtrar por Matriz')
                    ->options(fn () => Barbershop::whereNull('parent_id')->orderBy('name')->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('open_panel')
                    ->label('Acessar Painel')
                    ->tooltip('Acessar Painel da Barbearia')
                    ->iconButton()
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->color('info')
                    ->visible(fn (Barbershop $record): bool => ! $record->trashed())
                    ->url(fn (Barbershop $record): string => route('tenant.sso.issue', ['barbershopId' => $record->getKey()]))
                    ->openUrlInNewTab(),

                EditAction::make()
                    ->iconButton()
                    ->tooltip('Editar Barbearia')
                    ->visible(fn (Barbershop $record): bool => ! $record->trashed()),

                ActionGroup::make([
                    Action::make('renew_30')
                        ->label('Renovar +30d')
                        ->icon('heroicon-m-arrow-path')
                        ->color('success')
                        ->visible(fn (Barbershop $record): bool => ! $record->trashed())
                        ->requiresConfirmation()
                        ->modalHeading('Renovar Licença por +30 Dias')
                        ->modalDescription(fn (Barbershop $record): string => "Deseja renovar a licença de {$record->name}? O novo vencimento será ".(($record->license_expires_at && $record->license_expires_at->isFuture()) ? $record->license_expires_at->copy()->addDays(30)->format('d/m/Y') : now()->addDays(30)->format('d/m/Y')).'.')
                        ->action(function (Barbershop $record): void {
                            $record->renew(30);
                            Notification::make()
                                ->title('Licença renovada por +30 dias!')
                                ->body("Novo vencimento registrado: {$record->license_expires_at->format('d/m/Y')}")
                                ->success()
                                ->send();
                        }),

                    Action::make('change_due_date')
                        ->label('Definir Vencimento')
                        ->icon('heroicon-m-calendar')
                        ->color('warning')
                        ->visible(fn (Barbershop $record): bool => ! $record->trashed())
                        ->modalHeading(fn (Barbershop $record): string => "Definir Vencimento: {$record->name}")
                        ->modalDescription('Defina uma data de vencimento específica combinada com o cliente.')
                        ->modalSubmitActionLabel('Salvar Vencimento')
                        ->form([
                            Forms\Components\DatePicker::make('new_expires_at')
                                ->label('Nova Data de Vencimento')
                                ->default(fn (Barbershop $record) => $record->license_expires_at?->format('Y-m-d') ?? now()->addDays(30)->format('Y-m-d'))
                                ->required()
                                ->helperText('O sistema aplicará a carência de 5 dias automaticamente a partir desta data.')
                                ->columnSpanFull(),

                            Forms\Components\Toggle::make('reactivate')
                                ->label('Reativar acesso da barbearia imediatamente')
                                ->default(true)
                                ->columnSpanFull(),
                        ])
                        ->action(function (Barbershop $record, array $data): void {
                            $record->license_expires_at = Carbon::parse($data['new_expires_at'])->endOfDay();
                            if (! empty($data['reactivate'])) {
                                $record->license_status = 'active';
                                $record->is_active = true;
                                $record->suspended_at = null;
                                $record->suspension_reason = null;
                            }
                            $record->save();

                            Notification::make()
                                ->title('Vencimento atualizado!')
                                ->body("Novo vencimento de {$record->name}: {$record->license_expires_at->format('d/m/Y')}")
                                ->success()
                                ->send();
                        }),

                    Action::make('manage_whatsapp_module')
                        ->label('Módulo WhatsApp')
                        ->icon('heroicon-m-chat-bubble-left-right')
                        ->color('success')
                        ->visible(fn (Barbershop $record): bool => ! $record->trashed() && ! $record->isDemo())
                        ->modalHeading(fn (Barbershop $record): string => "Módulo WhatsApp — {$record->name}")
                        ->modalDescription(function (Barbershop $record): string {
                            $ent = $record->whatsappEntitlement();

                            return $ent['allowed']
                                ? "Status atual: ATIVO ({$ent['reason']})."
                                : "Status atual: BLOQUEADO ({$ent['reason']}).";
                        })
                        ->form([
                            Forms\Components\Select::make('action_type')
                                ->label('Ação')
                                ->options([
                                    'grant' => 'Ativar / Renovar Módulo WhatsApp à parte',
                                    'revoke' => 'Revogar / Bloquear Módulo WhatsApp',
                                ])
                                ->default('grant')
                                ->required()
                                ->live(),
                            Forms\Components\DatePicker::make('expires_at')
                                ->label('Válido até (opcional — vazio = sem expiração)')
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->default(fn (): string => now()->addDays(30)->toDateString())
                                ->visible(fn ($get): bool => $get('action_type') === 'grant'),
                            Forms\Components\Textarea::make('notes')
                                ->label('Observação / Motivo')
                                ->rows(2)
                                ->maxLength(500),
                        ])
                        ->action(function (Barbershop $record, array $data): void {
                            abort_unless(auth()->user() instanceof User && auth()->user()->role === 'master_admin', 403);

                            $service = app(WhatsAppEntitlementService::class);

                            if (($data['action_type'] ?? 'grant') === 'revoke') {
                                $service->revokeAddon($record, auth()->id(), $data['notes'] ?? 'Revogado via Painel SaaS');

                                if ($record->whatsapp_status === 'open' && ! empty($record->whatsapp_instance_name)) {
                                    app(EvolutionApiService::class)->logoutInstance($record->whatsapp_instance_name);
                                }

                                $record->forceFill([
                                    'whatsapp_status' => 'disconnected',
                                    'whatsapp_connected_at' => null,
                                ])->saveQuietly();

                                Notification::make()
                                    ->title('Módulo WhatsApp revogado!')
                                    ->body("O acesso ao WhatsApp de {$record->name} foi bloqueado e a instância desconectada.")
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $expiresAt = ! empty($data['expires_at'])
                                ? Carbon::parse($data['expires_at'])->endOfDay()
                                : null;

                            $service->grantAddon(
                                barbershop: $record,
                                expiresAt: $expiresAt,
                                source: BarbershopModule::SOURCE_ADDON_PAID,
                                grantedByUserId: auth()->id(),
                                notes: $data['notes'] ?? 'Ativado via Painel SaaS',
                            );

                            Notification::make()
                                ->title('Módulo WhatsApp ativado!')
                                ->body($expiresAt
                                    ? "Módulo liberado para {$record->name} até {$expiresAt->format('d/m/Y')}."
                                    : "Módulo liberado para {$record->name} sem data de expiração.")
                                ->success()
                                ->send();
                        }),

                    Action::make('toggle_status')
                        ->label(fn (Barbershop $record): string => $record->isSuspended() ? 'Reativar' : 'Suspender')
                        ->icon(fn (Barbershop $record): string => $record->isSuspended() ? 'heroicon-m-check-circle' : 'heroicon-m-no-symbol')
                        ->color(fn (Barbershop $record): string => $record->isSuspended() ? 'success' : 'danger')
                        ->visible(fn (Barbershop $record): bool => ! $record->trashed())
                        ->requiresConfirmation()
                        ->modalHeading(fn (Barbershop $record): string => $record->isSuspended() ? "Reativar Sistema: {$record->name}" : "Suspender Sistema: {$record->name}")
                        ->modalDescription(fn (Barbershop $record): string => $record->isSuspended() ? "O acesso da barbearia {$record->name} será liberado imediatamente." : "O acesso da barbearia {$record->name} será bloqueado por inadimplência.")
                        ->action(function (Barbershop $record): void {
                            if ($record->isSuspended()) {
                                $record->activate();
                                Notification::make()
                                    ->title('Barbearia reativada!')
                                    ->body('O acesso ao sistema foi restabelecido.')
                                    ->success()
                                    ->send();
                            } else {
                                $record->suspend('Suspensão manual por inadimplência via Painel SaaS');
                                Notification::make()
                                    ->title('Barbearia suspensa!')
                                    ->body('O acesso ao painel foi bloqueado.')
                                    ->warning()
                                    ->send();
                            }
                        }),

                    Action::make('backup_barbershop')
                        ->label('Gerar Backup')
                        ->icon('heroicon-m-arrow-down-tray')
                        ->color('info')
                        ->action(function (Barbershop $record, LocalBackupManager $backupManager): void {
                            try {
                                $schema = ! empty($record->schema_name) ? $record->schema_name : null;
                                $filename = $backupManager->create(false, $schema);
                                Notification::make()
                                    ->title('Backup gerado com sucesso!')
                                    ->body("Arquivo: {$filename}")
                                    ->success()
                                    ->send();
                            } catch (\Throwable $e) {
                                Notification::make()
                                    ->title('Erro ao gerar backup')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),

                    Action::make('reset_demo')
                        ->label('Resetar Demo')
                        ->icon('heroicon-m-arrow-path')
                        ->color('warning')
                        ->visible(fn (Barbershop $record): bool => $record->isDemo() && ! $record->trashed())
                        ->requiresConfirmation()
                        ->modalHeading('Resetar Ambiente de Demonstração?')
                        ->modalDescription('Todos os agendamentos, clientes, vendas, usuários extras e alterações da barbearia demo serão limpos e restaurados para o estado inicial.')
                        ->modalSubmitActionLabel('Resetar Agora')
                        ->action(function (): void {
                            Artisan::call('aurobarber:seed-demo-barbershop', ['--reset' => true]);

                            Notification::make()
                                ->title('Ambiente de Demonstração resetado!')
                                ->body('Dados fictícios, usuários padrão e configurações da demo foram restaurados.')
                                ->success()
                                ->send();
                        }),

                    Action::make('demo_autologin_link')
                        ->label('Link Auto-Login Demo')
                        ->icon('heroicon-m-link')
                        ->color('success')
                        ->visible(fn (Barbershop $record): bool => $record->isDemo() && ! $record->trashed())
                        ->modalHeading('Link Seguro de Auto-Login da Demonstração')
                        ->modalDescription('Compartilhe o link abaixo com clientes interessados para entrada direta no painel demo em 1 clique (assinado criptograficamente).')
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Fechar')
                        ->form([
                            Forms\Components\TextInput::make('owner_signed_url')
                                ->label('Link Direto (Proprietário — 1 clique)')
                                ->default(fn (): string => URL::signedRoute('demo.signed-login', ['perfil' => 'owner']))
                                ->readOnly()
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('barber_signed_url')
                                ->label('Link Direto (Barbeiro — 1 clique)')
                                ->default(fn (): string => URL::signedRoute('demo.signed-login', ['perfil' => 'barber']))
                                ->readOnly()
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('chooser_url')
                                ->label('Página de Escolha de Perfil (/demo/painel)')
                                ->default(fn (): string => url('/demo/painel'))
                                ->readOnly()
                                ->columnSpanFull(),
                        ]),

                    DeleteAction::make()
                        ->label('Mover para Lixeira')
                        ->modalHeading(fn (Barbershop $record): string => "Exclusão Administrativa: {$record->name}")
                        ->modalDescription(fn (Barbershop $record): string => "Esta ação moverá a barbearia {$record->name} para a lixeira e desativará os acessos. Antes da exclusão, um BACKUP PREVENTIVO COMPLETO será gerado automaticamente. Para prosseguir, confirme o impacto e digite exatamente: EXCLUIR ".($record->slug ?: 'BARBEARIA'))
                        ->modalSubmitActionLabel('Gerar Backup e Mover para Lixeira')
                        ->form(fn (Barbershop $record): array => [
                            Forms\Components\Checkbox::make('understands_impact')
                                ->label('Entendo que o lojista, profissionais e clientes perderão acesso imediato ao painel.')
                                ->accepted()
                                ->required()
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('confirmation_text')
                                ->label('Confirmação textual obrigatória')
                                ->placeholder('EXCLUIR '.($record->slug ?: 'BARBEARIA'))
                                ->helperText('Digite a frase indicada acima diferenciando maiúsculas de minúsculas.')
                                ->required()
                                ->columnSpanFull(),
                        ])
                        ->before(function (array $data, Barbershop $record): void {
                            $expected = 'EXCLUIR '.($record->slug ?: 'BARBEARIA');
                            if (! hash_equals($expected, trim((string) ($data['confirmation_text'] ?? '')))) {
                                throw ValidationException::withMessages([
                                    'confirmation_text' => 'O texto digitado não corresponde à frase de confirmação.',
                                ]);
                            }

                            try {
                                $schema = ! empty($record->schema_name) ? $record->schema_name : null;
                                $filename = app(LocalBackupManager::class)->create(false, $schema);
                                Notification::make()
                                    ->title('Backup preventivo gerado antes da exclusão!')
                                    ->body("Arquivo de segurança salvo: {$filename}. Pode ser restaurado na lixeira a qualquer momento.")
                                    ->success()
                                    ->persistent()
                                    ->send();
                            } catch (\Throwable $e) {
                                throw new \RuntimeException('Falha ao gerar o backup preventivo obrigatório: '.$e->getMessage().'. A exclusão foi abortada por segurança.');
                            }
                        })
                        ->after(function (Barbershop $record): void {
                            if ($record->owner_id && ($owner = User::find($record->owner_id))) {
                                $hasOtherActiveShops = $owner->ownedBarbershops()->withoutTrashed()->where('id', '!=', $record->id)->exists()
                                    || $owner->barbershops()->withoutTrashed()->where('barbershops.id', '!=', $record->id)->exists();

                                if (! $hasOtherActiveShops && $owner->role !== 'master_admin') {
                                    $owner->update(['is_active' => false]);
                                }
                            }
                        }),

                    RestoreAction::make()
                        ->label('Restaurar')
                        ->after(function (Barbershop $record): void {
                            if ($record->owner_id && ($owner = User::find($record->owner_id))) {
                                $owner->update(['is_active' => true]);
                            }
                        }),

                    ForceDeleteAction::make()
                        ->label('Purgar Permanentemente')
                        ->icon('heroicon-m-fire')
                        ->color('danger')
                        ->modalHeading(fn (Barbershop $record): string => "Purgar Barbearia Permanentemente: {$record->name}")
                        ->modalDescription(fn (Barbershop $record): string => "ATENÇÃO: esta ação é irreversível! Será removido o schema PostgreSQL isolado ({$record->schema_name}), os arquivos de storage, o registro da barbearia e a conta do proprietário (caso não tenha outras barbearias nem seja master_admin).")
                        ->modalSubmitActionLabel('Sim, Purgar Tudo')
                        ->before(function (Barbershop $record): void {
                            if (! empty($record->schema_name)) {
                                app(TenantService::class)->dropTenant($record->schema_name);
                            }

                            $record->users()->detach();
                        })
                        ->after(function (Barbershop $record): void {
                            if ($record->owner_id && ($owner = User::find($record->owner_id))) {
                                $hasOtherShops = $owner->ownedBarbershops()->withTrashed()->where('id', '!=', $record->id)->exists()
                                    || $owner->barbershops()->withTrashed()->where('barbershops.id', '!=', $record->id)->exists();

                                if (! $hasOtherShops && $owner->role !== 'master_admin') {
                                    $owner->barbershops()->detach();
                                    $owner->delete();
                                }
                            }

                            Notification::make()
                                ->title('Barbearia purgada permanentemente!')
                                ->body("Schema, arquivos e registros de {$record->name} foram removidos.")
                                ->success()
                                ->send();
                        }),
                ])
                    ->tooltip('Mais ações')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->color('gray'),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['parent', 'branches', 'owner', 'saasPlan'])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBarbershops::route('/'),
            'create' => Pages\CreateBarbershop::route('/create'),
            'edit' => Pages\EditBarbershop::route('/{record}/edit'),
        ];
    }
}
