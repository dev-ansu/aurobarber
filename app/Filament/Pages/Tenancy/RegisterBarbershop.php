<?php

namespace App\Filament\Pages\Tenancy;

use App\Models\Barbershop;
use App\Services\TenantRoleService;
use App\Services\TenantService;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Tenancy\RegisterTenant;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;

class RegisterBarbershop extends RegisterTenant
{
    public const RESERVED_SLUGS = [
        'admin', 'saas', 'api', 'login', 'logout', 'auth', 'storage', 'up', 'pwa',
        'livewire', 'comecar', 'teste-gratis', 'termos', 'termos-de-uso',
        'privacidade', 'politica-de-privacidade', 'avaliar', 'landing', 'manifest',
        'build', 'register', 'password-reset', 'suporte', 'ajuda', 'buscar', 'barbearias',
    ];

    public static function canView(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->isDemoAccount() || filament()->getTenant()?->isDemo()) {
            return false;
        }

        return in_array($user->role, ['master_admin', 'owner'], true)
            && ! $user->isRestrictedBarber();
    }

    public static function getLabel(): string
    {
        return 'Nova Unidade / Filial';
    }

    public function mount(): void
    {
        parent::mount();

        $user = auth()->user();
        if (! $user) {
            return;
        }

        $currentTenant = filament()->getTenant();
        $primaryShop = $currentTenant instanceof Barbershop
            ? $currentTenant->getPrimaryShop()
            : ($user->barbershops()->whereNull('parent_id')->first() ?? $user->barbershops()->first());

        if ($primaryShop && ! $primaryShop->canAddBranch()) {
            $allowed = $primaryShop->getAllowedUnits();

            Notification::make()
                ->title('Limite de Unidades Atingido')
                ->body("Sua assinatura permite no máximo {$allowed} ".($allowed === 1 ? 'unidade' : 'unidades').'. Para cadastrar novas filiais, solicite a alteração do seu plano.')
                ->danger()
                ->persistent()
                ->send();

            $this->redirect(url("/admin/{$primaryShop->slug}/planos-de-licenciamento"));
        }
    }

    public function getMaxWidth(): Width|string|null
    {
        return '3xl';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('NovaFilial')
                    ->tabs([
                        Tab::make('Dados da Filial')
                            ->icon('heroicon-o-building-storefront')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nome da Barbearia / Unidade')
                                    ->placeholder('Ex: Barbearia Marinho - Aldeota')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        if (filled($state)) {
                                            $set('slug', Str::slug($state));
                                        }
                                    })
                                    ->columnSpanFull(),

                                TextInput::make('slug')
                                    ->label('Link Exclusivo (Slug)')
                                    ->prefix(fn (): string => Barbershop::publicSlugPrefix())
                                    ->suffix(fn (): ?string => Barbershop::publicSlugSuffix())
                                    ->placeholder('marinho-aldeota')
                                    ->required()
                                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                    ->rule(Rule::notIn(self::RESERVED_SLUGS))
                                    ->unique(
                                        Barbershop::class,
                                        'slug',
                                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->withoutTrashed(),
                                    )
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                ColorPicker::make('brand_color')
                                    ->label('Cor da Marca')
                                    ->regex('/^#[0-9A-Fa-f]{6}$/')
                                    ->default('#d97706')
                                    ->columnSpanFull(),

                                Textarea::make('description')
                                    ->label('Sobre a Unidade (Opcional)')
                                    ->placeholder('Descreva os diferenciais desta filial...')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Contato & Endereço')
                            ->icon('heroicon-o-map-pin')
                            ->schema([
                                TextInput::make('whatsapp')
                                    ->label('WhatsApp da Unidade')
                                    ->tel()
                                    ->placeholder('85999999999')
                                    ->columnSpanFull(),

                                TextInput::make('city')
                                    ->label('Cidade / UF')
                                    ->placeholder('Fortaleza / CE')
                                    ->columnSpanFull(),

                                TextInput::make('address')
                                    ->label('Endereço Completo')
                                    ->placeholder('Av. Santos Dumont, 1200 - Aldeota')
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            $this->getRegisterFormAction()
                ->label('Cadastrar Unidade')
                ->color('primary'),

            Action::make('cancel')
                ->label('Cancelar / Voltar')
                ->color('gray')
                ->outlined()
                ->url(fn () => filament()->getUrl() ?? url('/admin')),
        ];
    }

    protected function handleRegistration(array $data): Model
    {
        $user = auth()->user();
        abort_unless(
            $user && in_array($user->role, ['master_admin', 'owner'], true) && ! $user->isRestrictedBarber(),
            403,
            'Apenas o proprietário da conta pode cadastrar novas unidades/filiais.'
        );

        $barbershop = DB::transaction(function () use ($user, $data): Barbershop {
            $currentTenant = filament()->getTenant();
            $primaryBarbershop = $currentTenant instanceof Barbershop
                ? $currentTenant->getPrimaryShop()
                : ($user->barbershops()->whereNull('parent_id')->first()
                    ?? $user->barbershops()->first()
                    ?? $user->ownedBarbershops()->whereNull('parent_id')->first()
                    ?? $user->barbershop);

            if ($primaryBarbershop) {
                // Bloqueio atômico para evitar condições de corrida (race conditions)
                $lockedPrimary = Barbershop::query()->lockForUpdate()->findOrFail($primaryBarbershop->id);

                if (! $lockedPrimary->canAddBranch()) {
                    $allowed = $lockedPrimary->getAllowedUnits();

                    throw ValidationException::withMessages([
                        'name' => "O limite de {$allowed} ".($allowed === 1 ? 'unidade' : 'unidades').' da sua assinatura foi atingido. Solicite a alteração do plano para cadastrar novas filiais.',
                    ]);
                }

                $data['parent_id'] = $lockedPrimary->id;
                $data['saas_plan_id'] = $lockedPrimary->saas_plan_id;
                $data['license_status'] = $lockedPrimary->license_status ?? 'active';
                $data['license_expires_at'] = $lockedPrimary->license_expires_at;
                $data['monthly_price'] = 0.00;
                $data['license_notes'] = "Filial vinculada à Matriz: {$lockedPrimary->name} (#{$lockedPrimary->id})";
            } elseif ($user->role !== 'master_admin') {
                abort(403, 'Nenhuma barbearia matriz encontrada para vincular esta filial.');
            }

            $data['owner_id'] = $user->id;
            $data['is_active'] = true;
            $data['subscription_status'] = 'active';

            $barbershop = Barbershop::create($data);

            $user->barbershops()->syncWithoutDetaching([
                $barbershop->id => [
                    'role' => 'owner',
                    'is_primary' => false,
                ],
            ]);

            if ($user->role !== 'master_admin') {
                app(TenantRoleService::class)->assignRoleForBarbershop($user, $barbershop, 'barbershop_owner');
            } else {
                app(TenantRoleService::class)->ensureDefaultRoles($barbershop);
            }

            return $barbershop;
        });

        if (DB::connection()->getDriverName() === 'pgsql' && ! app()->runningUnitTests() && empty($barbershop->schema_name)) {
            $tenantService = app(TenantService::class);
            try {
                $schemaName = $tenantService->createTenant($barbershop->slug);
                $barbershop->update(['schema_name' => $schemaName]);
            } catch (\Throwable $e) {
                logger()->error('Falha ao provisionar schema isolado para nova filial: '.$e->getMessage());
            }
        }

        return $barbershop;
    }
}
