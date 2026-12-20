<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\Barbershop;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePreviewService;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|\UnitEnum|null $navigationGroup = 'Equipe';

    protected static ?string $navigationLabel = 'Colaboradores / Acessos';

    protected static ?string $modelLabel = 'Colaborador';

    protected static ?string $pluralModelLabel = 'Colaboradores';

    protected static ?int $navigationSort = 10;

    protected static ?string $tenantRelationshipName = 'users';

    public static function canViewAny(): bool
    {
        $tenant = filament()->getTenant();
        if (! $tenant instanceof Barbershop) {
            return false;
        }

        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        if ($user->isRestrictedBarber()) {
            return false;
        }

        if (app(RolePreviewService::class)->activeRole($user, $tenant) !== null) {
            return parent::canViewAny();
        }

        return true;
    }

    public static function canCreate(): bool
    {
        $tenant = filament()->getTenant();
        if ($tenant instanceof Barbershop && $tenant->isDemo()) {
            $maxUsers = (int) config('demo.limits.users', 5);

            return static::getEloquentQuery()->count() < $maxUsers;
        }

        return parent::canCreate();
    }

    public static function canEdit(Model $record): bool
    {
        if ($record instanceof User && $record->isDemoAccount() && auth()->user()?->role !== 'master_admin') {
            return false;
        }

        return parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        if ($record instanceof User && $record->isDemoAccount()) {
            return false;
        }

        return parent::canDelete($record);
    }

    public static function getEloquentQuery(): Builder
    {
        $tenant = filament()->getTenant();

        if (! $tenant instanceof Barbershop) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        return parent::getEloquentQuery()
            ->where('users.role', '!=', 'master_admin')
            ->whereDoesntHave('roles', fn (Builder $query): Builder => $query
                ->where('name', 'master_admin'))
            ->where(function (Builder $query) use ($tenant): void {
                $query->whereHas('barbershops', fn (Builder $barbershops): Builder => $barbershops
                    ->whereKey($tenant->getKey()))
                    ->orWhere('users.barbershop_id', $tenant->getKey())
                    ->orWhere('users.id', $tenant->owner_id ?? 0);
            });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Colaborador')
                    ->tabs([
                        Tab::make('Dados do Colaborador')
                            ->icon('heroicon-o-user')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nome Completo')
                                    ->placeholder('Ex: Carlos Eduardo')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                TextInput::make('email')
                                    ->label('E-mail de Acesso')
                                    ->placeholder('carlos@barbearia.com')
                                    ->email()
                                    ->required()
                                    ->unique(User::class, 'email', ignoreRecord: true)
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                TextInput::make('phone')
                                    ->label('WhatsApp / Telefone')
                                    ->placeholder('85999998888')
                                    ->tel()
                                    ->maxLength(20)
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Cargos & Permissões')
                            ->icon('heroicon-o-shield-check')
                            ->schema([
                                Select::make('roles')
                                    ->label('Cargo / Papel no Sistema')
                                    ->options(fn (): array => Role::query()
                                        ->where('barbershop_id', filament()->getTenant()?->getKey() ?? -1)
                                        ->whereNotIn('name', ['super_admin', 'master_admin'])
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all())
                                    ->afterStateHydrated(function (Select $component, ?User $record): void {
                                        if (! $record) {
                                            return;
                                        }

                                        $tenantId = filament()->getTenant()?->getKey() ?? -1;
                                        $table = config('permission.table_names.model_has_roles', 'model_has_roles');
                                        $teamKey = config('permission.column_names.team_foreign_key', 'barbershop_id');
                                        $roleIds = DB::table($table)
                                            ->where('model_id', $record->getKey())
                                            ->where('model_type', $record->getMorphClass())
                                            ->where($teamKey, $tenantId)
                                            ->pluck('role_id')
                                            ->map(fn ($id): string => (string) $id)
                                            ->all();

                                        $component->state($roleIds);
                                    })
                                    ->saveRelationshipsUsing(function (User $record, ?array $state): void {
                                        $tenantId = filament()->getTenant()?->getKey() ?? -1;

                                        $roleNames = Role::query()
                                            ->where('barbershop_id', $tenantId)
                                            ->whereNotIn('name', ['super_admin', 'master_admin'])
                                            ->whereIn('id', $state ?? [])
                                            ->pluck('name')
                                            ->all();

                                        $record->syncRoles($roleNames);
                                    })
                                    ->multiple()
                                    ->searchable()
                                    ->live()
                                    ->helperText('Selecione os cargos definidos em Cargos & Permissões que determinam o que este colaborador pode acessar e operar.')
                                    ->columnSpanFull(),

                                Placeholder::make('permissions_preview')
                                    ->label('Preview de Permissões dos Cargos Selecionados')
                                    ->content(function (Get $get) {
                                        $roleIds = array_filter((array) ($get('roles') ?? []));

                                        $tenantId = filament()->getTenant()?->getKey() ?? -1;
                                        $roles = $roleIds === []
                                            ? collect()
                                            : Role::query()
                                                ->with('permissions:id,name')
                                                ->where('barbershop_id', $tenantId)
                                                ->whereNotIn('name', ['super_admin', 'master_admin'])
                                                ->whereIn('id', $roleIds)
                                                ->orderBy('name')
                                                ->get();

                                        return view('filament.partials.user-role-permissions-preview', [
                                            'roles' => $roles,
                                        ]);
                                    })
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Credenciais & Acesso')
                            ->icon('heroicon-o-key')
                            ->schema([
                                TextInput::make('password')
                                    ->label('Senha de Acesso')
                                    ->password()
                                    ->revealable()
                                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? Hash::make($state) : null)
                                    ->dehydrated(fn (?string $state): bool => filled($state))
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->helperText('Defina a senha inicial. Deixe em branco ao editar para manter a senha atual.')
                                    ->columnSpanFull(),

                                Toggle::make('must_change_password')
                                    ->label('Exigir alteração de senha no primeiro login')
                                    ->default(true)
                                    ->columnSpanFull(),

                                Toggle::make('is_active')
                                    ->label('Acesso Ativo ao Sistema')
                                    ->default(true)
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
                        TextColumn::make('name')
                            ->label('Nome')
                            ->weight('bold')
                            ->searchable()
                            ->sortable(),

                        TextColumn::make('email')
                            ->label('E-mail')
                            ->size('xs')
                            ->color('gray')
                            ->searchable()
                            ->copyable(),
                    ])->space(1),

                    Stack::make([
                        TextColumn::make('roles.name')
                            ->label('Cargo(s)')
                            ->badge()
                            ->alignEnd()
                            ->separator(', ')
                            ->colors([
                                'primary' => 'super_admin',
                                'warning' => 'barbershop_owner',
                                'info' => 'barbershop_manager',
                                'success' => 'barber',
                                'gray' => 'receptionist',
                            ]),
                    ])->grow(false),
                ])->from('xs'),

                Panel::make([
                    Split::make([
                        TextColumn::make('phone')
                            ->label('WhatsApp')
                            ->prefix('WhatsApp: ')
                            ->searchable()
                            ->placeholder('—'),

                        IconColumn::make('is_active')
                            ->label('Ativo')
                            ->boolean(),

                        TextColumn::make('created_at')
                            ->label('Cadastrado em')
                            ->prefix('Criado: ')
                            ->dateTime('d/m/Y H:i')
                            ->sortable(),
                    ])->from('md'),
                ])->collapsible(),
            ])
            ->actions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Editar'),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip('Excluir'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
