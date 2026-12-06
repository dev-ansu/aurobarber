<?php

namespace App\Filament\Auth;

use App\Models\Barbershop;
use Filament\Auth\Pages\EditProfile;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;

class EditOwnProfile extends EditProfile
{
    public function boot(): void
    {
        if (Filament::hasTenancy() && ! Filament::getTenant() && auth()->check()) {
            $user = auth()->user();
            $tenantParam = request()->query('tenant');
            $tenant = null;

            if ($tenantParam) {
                $candidate = Barbershop::where('slug', (string) $tenantParam)
                    ->orWhere('id', is_numeric($tenantParam) ? (int) $tenantParam : 0)
                    ->first();

                if ($candidate && method_exists($user, 'canAccessTenant') && $user->canAccessTenant($candidate)) {
                    $tenant = $candidate;
                }
            }

            if (! $tenant && $user) {
                $fallback = $user->barbershops()->first()
                    ?? ($user->barbershop_id ? Barbershop::find($user->barbershop_id) : null);

                if ($fallback && (! method_exists($user, 'canAccessTenant') || $user->canAccessTenant($fallback))) {
                    $tenant = $fallback;
                } elseif ($user->role === 'master_admin') {
                    $tenant = Barbershop::first();
                }
            }

            if ($tenant) {
                Filament::setTenant($tenant, isQuiet: true);
            }
        }
    }

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    protected function isDemoUser(): bool
    {
        return (bool) auth()->user()?->isDemoAccount();
    }

    public function save(): void
    {
        if ($this->isDemoUser()) {
            Notification::make()
                ->title('Ação bloqueada no Modo Demonstração')
                ->body('Não é permitido alterar e-mail, senha ou 2FA da conta de demonstração.')
                ->warning()
                ->send();

            return;
        }

        parent::save();
    }

    public static function getLabel(): string
    {
        return 'Meu Perfil & Segurança';
    }

    public function getMaxWidth(): Width|string|null
    {
        return '5xl';
    }

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()
            ->helperText('A senha deve ter no mínimo 8 caracteres, contendo letras maiúsculas, minúsculas, números e símbolos.')
            ->columnSpanFull();
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return parent::getPasswordConfirmationFormComponent()
            ->columnSpanFull();
    }

    protected function getCurrentPasswordFormComponent(): Component
    {
        return parent::getCurrentPasswordFormComponent()
            ->columnSpanFull();
    }

    public function form(Schema $schema): Schema
    {
        $isDemo = $this->isDemoUser();
        $mfaComponent = $isDemo ? null : $this->getMultiFactorAuthenticationContentComponent();

        return $schema
            ->components([
                Tabs::make('Perfil & Segurança')
                    ->tabs(array_values(array_filter([
                        Tab::make('Dados Pessoais')
                            ->icon('heroicon-o-user')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nome Completo')
                                    ->required()
                                    ->maxLength(255)
                                    ->disabled($isDemo)
                                    ->columnSpanFull(),

                                $this->getEmailFormComponent()
                                    ->disabled($isDemo)
                                    ->columnSpanFull(),
                            ]),

                        $isDemo ? null : Tab::make('Segurança & Senha')
                            ->icon('heroicon-o-key')
                            ->schema([
                                $this->getPasswordFormComponent(),
                                $this->getPasswordConfirmationFormComponent(),
                                $this->getCurrentPasswordFormComponent(),
                            ]),

                        $isDemo ? null : Tab::make('Autenticação em Duas Etapas (2FA)')
                            ->icon('heroicon-o-shield-check')
                            ->schema(array_filter([
                                $mfaComponent,
                            ])),
                    ])))
                    ->columnSpanFull(),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getFormContentComponent(),
            ]);
    }
}
