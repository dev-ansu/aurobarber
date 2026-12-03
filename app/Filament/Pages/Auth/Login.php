<?php

declare(strict_types=1);

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Rules\Turnstile;
use App\Services\TwoFactorAuthService;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Timebox;

class Login extends BaseLogin
{
    protected string $view = 'filament.pages.auth.login';

    protected static string $layout = 'filament-panels::components.layout.base';

    public ?string $turnstileToken = null;

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        if (blank($this->userUndertakingMultiFactorAuthentication) && config('services.turnstile.site_key')) {
            $token = $this->turnstileToken
                ?? request()->input('cf-turnstile-response')
                ?? request()->input('serverMemo.data.turnstileToken');

            $turnstileValidator = Validator::make(
                ['turnstile_token' => $token],
                ['turnstile_token' => ['required', new Turnstile('login')]],
                ['turnstile_token.required' => 'Por favor, complete a validação de segurança antes de entrar.']
            );

            if ($turnstileValidator->fails()) {
                $this->resetTurnstile();

                Notification::make()
                    ->title('Verificação de Segurança')
                    ->body($turnstileValidator->errors()->first('turnstile_token'))
                    ->danger()
                    ->send();

                return null;
            }
        }

        $data = $this->form->getState();

        /** @var SessionGuard $authGuard */
        $authGuard = Filament::auth();

        $authProvider = $authGuard->getProvider();
        $credentials = $this->getCredentialsFromFormData($data);
        $remember = $data['remember'] ?? false;
        $timeboxDuration = (int) config('auth.timebox_duration', 200_000);

        $user = app(Timebox::class)->call(function (Timebox $timebox) use ($authProvider, $authGuard, $credentials, $remember): Authenticatable {
            $this->fireAttemptingEvent($authGuard, $credentials, $remember);

            $user = $authProvider->retrieveByCredentials($credentials);

            if ((! $user) || (! $authProvider->validateCredentials($user, $credentials))) {
                $this->userUndertakingMultiFactorAuthentication = null;
                $this->resetTurnstile();

                $this->fireFailedEvent($authGuard, $user, $credentials);
                $this->throwFailureValidationException();
            }

            if (! $this->isUserAllowedToAccessPanel($user)) {
                $this->userUndertakingMultiFactorAuthentication = null;
                $this->resetTurnstile();

                $this->fireFailedEvent($authGuard, $user, $credentials);
                $this->throwFailureValidationException();
            }

            $timebox->returnEarly();

            return $user;
        }, $timeboxDuration);

        $twoFactorService = app(TwoFactorAuthService::class);
        $isDeviceTrusted = $user instanceof User && $twoFactorService->isDeviceTrusted($user, request());

        if (! $isDeviceTrusted) {
            $completedChallengeNow = false;

            $needsMultiFactorChallenge = app(Timebox::class)->call(function (Timebox $timebox) use ($user, &$completedChallengeNow): bool {
                $userUndertakingMultiFactorAuthenticationData = $this->getUserUndertakingMultiFactorAuthenticationData();

                if (
                    $userUndertakingMultiFactorAuthenticationData &&
                    hash_equals($userUndertakingMultiFactorAuthenticationData['userKey'], Filament::getUserScopedAuthIdentifier($user)) &&
                    $this->getUserUndertakingMultiFactorAuthentication()
                ) {
                    if ($this->isMultiFactorChallengeRateLimited($user)) {
                        return true;
                    }

                    $this->cacheSchema('multiFactorChallengeForm', null);
                    $this->multiFactorChallengeForm->validate();
                    $completedChallengeNow = true;

                    return false;
                }

                $this->userUndertakingMultiFactorAuthentication = null;

                $multiFactorChallenge = $this->getMultiFactorChallenge();

                if ($multiFactorAuthenticationProvider = $multiFactorChallenge->getFirstEnabledProvider($user)) {
                    $this->userUndertakingMultiFactorAuthentication = encrypt([
                        'identifier' => $user->getAuthIdentifier(),
                        'userKey' => Filament::getUserScopedAuthIdentifier($user),
                        'passwordKey' => $this->getUserUndertakingMultiFactorAuthenticationPasswordKey($user),
                        'loginDataHash' => $this->getMultiFactorChallengeLoginDataHash(),
                    ]);

                    $multiFactorChallenge->beforeChallenge($user, $multiFactorAuthenticationProvider);
                }

                if (filled($this->userUndertakingMultiFactorAuthentication)) {
                    $this->cacheSchema('multiFactorChallengeForm', null);
                    $this->multiFactorChallengeForm->fill();

                    return true;
                }

                if (Filament::getMultiFactorAuthenticationProviders() === []) {
                    $timebox->returnEarly();
                }

                return false;
            }, $timeboxDuration);

            if ($needsMultiFactorChallenge) {
                return null;
            }

            // Se acabou de validar o 2FA e marcou "Confiar neste navegador por 30 dias"
            if ($completedChallengeNow && $user instanceof User && ! empty($this->data['multiFactor']['trust_device'])) {
                $twoFactorService->trustCurrentDevice($user, request(), 30);
            }
        }

        $userScopedAuthIdentifier = Filament::getUserScopedAuthIdentifier($user);
        $multiFactorChallengePasswordKey = $this->getUserUndertakingMultiFactorAuthenticationData()['passwordKey'] ?? null;

        if (! $authGuard->attemptWhen(
            $credentials,
            fn (Authenticatable $user): bool => hash_equals($userScopedAuthIdentifier, Filament::getUserScopedAuthIdentifier($user))
                && $this->isUserAllowedToAccessPanel($user)
                && (($multiFactorChallengePasswordKey === null) || hash_equals($multiFactorChallengePasswordKey, $this->getUserUndertakingMultiFactorAuthenticationPasswordKey($user))),
            $remember,
        )) {
            $this->resetTurnstile();
            $this->fireFailedEvent($authGuard, $user, $credentials);
            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }

    protected function resetTurnstile(): void
    {
        $this->turnstileToken = null;
        $this->dispatch('turnstile-reset');
    }

    public function defaultMultiFactorChallengeForm(Schema $schema): Schema
    {
        return $schema
            ->components(function (): array {
                $user = $this->getUserUndertakingMultiFactorAuthentication();

                if (! $user) {
                    return [];
                }

                return [
                    ...Arr::wrap($this->getMultiFactorProviderFormComponent()),
                    ...$this->getMultiFactorChallenge()->getChallengeFormComponents($user),
                    Checkbox::make('trust_device')
                        ->label('Confiar neste navegador por 30 dias')
                        ->default(true),
                ];
            })
            ->statePath('data.multiFactor');
    }

    public function isSaasPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'saas';
    }

    public function isMultiFactorStep(): bool
    {
        return filled($this->userUndertakingMultiFactorAuthentication);
    }

    public function getTitle(): string|Htmlable
    {
        return $this->isSaasPanel()
            ? 'Acesso SaaS Master • AuroBarber'
            : 'Acesso Administrativo • AuroBarber';
    }

    public function getHeading(): string|Htmlable|null
    {
        if ($this->isMultiFactorStep()) {
            return 'Verificação em Duas Etapas';
        }

        return $this->isSaasPanel()
            ? 'AuroBarber SaaS Master'
            : 'Painel da Barbearia';
    }

    public function getSubheading(): string|Htmlable|null
    {
        if ($this->isMultiFactorStep()) {
            return 'Informe o código de autenticação para confirmar seu acesso com segurança.';
        }

        return $this->isSaasPanel()
            ? 'Acesso restrito ao Administrador Global da Plataforma.'
            : 'Acesse para gerenciar agendamentos, equipe e financeiro.';
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('E-mail de Acesso')
            ->email()
            ->placeholder('seu.email@barbearia.com.br')
            ->prefixIcon('heroicon-m-envelope')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getPasswordFormComponent(): Component
    {
        /** @var TextInput $component */
        $component = parent::getPasswordFormComponent();

        return $component
            ->placeholder('••••••••')
            ->prefixIcon('heroicon-m-lock-closed');
    }

    protected function getAuthenticateFormAction(): Action
    {
        $label = $this->isSaasPanel()
            ? 'Entrar no SaaS Master'
            : 'Entrar no Painel';

        return parent::getAuthenticateFormAction()
            ->label($label)
            ->size('lg')
            ->icon('heroicon-m-arrow-right-end-on-rectangle');
    }
}
