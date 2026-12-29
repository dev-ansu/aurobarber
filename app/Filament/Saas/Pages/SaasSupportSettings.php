<?php

declare(strict_types=1);

namespace App\Filament\Saas\Pages;

use App\Models\SaasSetting;
use App\Models\User;
use App\Services\SaasMasterAlertService;
use App\Services\SaasSupportContact;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class SaasSupportSettings extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Configurações SaaS';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Contato de suporte';

    protected static ?string $title = 'Contato de suporte ao cliente';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.saas.pages.support-settings';

    public string $supportPhone = '';

    public bool $masterAlertsEnabled = true;

    public string $masterAlertPhone = '';

    public static function canAccess(): bool
    {
        return auth()->user() instanceof User
            && auth()->user()->role === 'master_admin';
    }

    public function mount(SaasSupportContact $supportContact, SaasMasterAlertService $alertService): void
    {
        $this->supportPhone = $supportContact->phone();
        $this->masterAlertsEnabled = $alertService->isEnabled();
        $this->masterAlertPhone = (string) (SaasSetting::query()->where('key', 'master_alert_phone')->value('value') ?? '');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->supportPhone = trim($this->supportPhone);
        $this->validate([
            'supportPhone' => ['nullable', 'string', 'max:30', 'regex:/^[+0-9().\s-]*$/'],
        ]);

        $digits = preg_replace('/\D/', '', $this->supportPhone) ?? '';
        if ($digits !== '' && (strlen($digits) < 10 || strlen($digits) > 15)) {
            throw ValidationException::withMessages([
                'supportPhone' => 'Informe um telefone com DDD e, se necessário, código do país.',
            ]);
        }

        SaasSetting::query()->updateOrCreate(
            ['key' => 'support_phone'],
            ['value' => $digits],
        );

        $this->supportPhone = $digits;

        Notification::make()
            ->title('Contato de suporte atualizado')
            ->success()
            ->send();
    }

    public function saveMasterAlerts(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->masterAlertPhone = trim($this->masterAlertPhone);
        $this->validate([
            'masterAlertPhone' => ['nullable', 'string', 'max:30', 'regex:/^[+0-9().\s-]*$/'],
        ]);

        $digits = preg_replace('/\D/', '', $this->masterAlertPhone) ?? '';
        if ($digits !== '' && (strlen($digits) < 10 || strlen($digits) > 15)) {
            throw ValidationException::withMessages([
                'masterAlertPhone' => 'Informe um telefone com DDD e, se necessário, código do país.',
            ]);
        }

        SaasSetting::query()->updateOrCreate(
            ['key' => 'master_alerts_enabled'],
            ['value' => $this->masterAlertsEnabled ? '1' : '0'],
        );

        SaasSetting::query()->updateOrCreate(
            ['key' => 'master_alert_phone'],
            ['value' => $digits],
        );

        $this->masterAlertPhone = $digits;

        Notification::make()
            ->title('Alertas em tempo real atualizados')
            ->success()
            ->send();
    }

    public function sendTestAlert(SaasMasterAlertService $alertService): void
    {
        abort_unless(static::canAccess(), 403);

        $sent = $alertService->sendAlert(
            "✅ *Teste de Alerta — AuroBarber Master*\n\nSe você recebeu esta mensagem, os alertas em tempo real (Novo Lead, Novo Trial, Comprovante Pix, Avaliações e Queda de WhatsApp) estão funcionando!",
            'manual_test',
        );

        if ($sent) {
            Notification::make()
                ->title('Alerta de teste enviado!')
                ->body('Verifique o WhatsApp configurado.')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Não foi possível enviar o alerta de teste')
                ->body('Verifique se o WhatsApp do Sistema está conectado e se há um número configurado.')
                ->warning()
                ->send();
        }
    }
}
