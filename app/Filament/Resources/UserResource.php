<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\Barbershop;
use App\Models\Role;
use App\Models\User;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;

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
        return filament()->getTenant() !== null
            && auth()->user()?->role !== 'master_admin'
            && ! auth()->user()?->isRestrictedBarber();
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
                                    ->content(function (Get $get): HtmlString {
                                        $roleIds = array_filter((array) ($get('roles') ?? []));

                                        if ($roleIds === []) {
                                            return new HtmlString(
                                                '<p class="text-xs text-gray-500 dark:text-gray-400">Selecione um ou mais cargos acima para visualizar as permissões incluídas.</p>'
                                            );
                                        }

                                        $tenantId = filament()->getTenant()?->getKey() ?? -1;
                                        $roles = Role::query()
                                            ->with('permissions:id,name')
                                            ->where('barbershop_id', $tenantId)
                                            ->whereNotIn('name', ['super_admin', 'master_admin'])
                                            ->whereIn('id', $roleIds)
                                            ->orderBy('name')
                                            ->get();

                                        if ($roles->isEmpty()) {
                                            return new HtmlString(
                                                '<p class="text-xs text-gray-500 dark:text-gray-400">Nenhuma permissão encontrada para os cargos selecionados.</p>'
                                            );
                                        }

                                        $html = '<div class="space-y-3">';
                                        foreach ($roles as $role) {
                                            $perms = $role->permissions->pluck('name')->sort()->values();
                                            $permCount = $perms->count();
                                            $permCountLabel = $permCount === 1 ? '1 permissão' : "{$permCount} permissões";

                                            $html .= '<div class="rounded-lg border border-gray-200 dark:border-gray-700 p-3 bg-gray-50 dark:bg-gray-900/50 space-y-2">';
                                            $html .= '<div class="flex flex-wrap items-center justify-between gap-2">';
                                            $html .= '<div class="flex items-center gap-2">';
                                            $html .= '<span class="text-xs font-bold text-gray-900 dark:text-white">'.e($role->getFriendlyName()).'</span>';
                                            $html .= '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-500/15 text-amber-600 dark:text-amber-400">'.e($role->getAccessLevelBadge()).'</span>';
                                            $html .= '</div>';
                                            $html .= '<span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">'.e($permCountLabel).'</span>';
                                            $html .= '</div>';

                                            $html .= '<p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">'.e($role->getDescriptionForHumans()).'</p>';

                                            if ($perms->isEmpty()) {
                                                $html .= '<p class="text-xs text-gray-500 dark:text-gray-400">Nenhuma permissão vinculada a este cargo.</p>';
                                            } else {
                                                $html .= '<div class="flex flex-wrap gap-1.5 pt-1">';
                                                foreach ($perms as $perm) {
                                                    $label = ucwords(str_replace(['_', '-', ':'], ' ', (string) $perm));
                                                    $html .= '<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300">'.e($label).'</span>';
                                                }
                                                $html .= '</div>';
                                            }

                                            $html .= '</div>';
                                        }
                                        $html .= '</div>';

                                        return new HtmlString($html);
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
                TextColumn::make('name')
                    ->label('Nome')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('phone')
                    ->label('WhatsApp')
                    ->searchable(),

                TextColumn::make('roles.name')
                    ->label('Cargo(s)')
                    ->badge()
                    ->separator(', ')
                    ->colors([
                        'primary' => 'super_admin',
                        'warning' => 'barbershop_owner',
                        'info' => 'barbershop_manager',
                        'success' => 'barber',
                        'gray' => 'receptionist',
                    ]),

                IconColumn::make('is_active')
                    ->label('Ativo')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Cadastrado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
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
