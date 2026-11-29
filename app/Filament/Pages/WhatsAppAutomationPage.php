<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Barbershop;
use App\Services\EvolutionApiService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;

class WhatsAppAutomationPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|\UnitEnum|null $navigationGroup = 'Atendimento';

    protected static ?string $navigationLabel = 'WhatsApp & Automações';

    protected static ?string $title = 'WhatsApp & Automações';

    protected static ?string $slug = 'whatsapp-automacoes';

    protected static ?int $navigationSort = 40;

    protected string $view = 'filament.pages.whatsapp-automation-page';

    public ?string $qrCodeBase64 = null;

    public ?string $pairingCode = null;

    public string $testPhone = '';

    public bool $whatsappSendConfirmation = true;

    public bool $whatsappSendReminder = true;

    public int $whatsappReminderHours = 2;

    public bool $whatsappSendRating = true;

    public bool $allowClientSelfService = true;

    public int $clientCancelMinHours = 2;

    public string $confirmationTemplate = '';

    public string $reminderTemplate = '';

    public string $ratingTemplate = '';

    public static function canAccess(): bool
    {
        return auth()->check() && ! auth()->user()?->isRestrictedBarber();
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::FiveExtraLarge;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        $this->whatsappSendConfirmation = (bool) $shop->whatsapp_send_confirmation;
        $this->whatsappSendReminder = (bool) $shop->whatsapp_send_reminder;
        $this->whatsappReminderHours = max(1, (int) ($shop->whatsapp_reminder_hours ?: 2));
        $this->whatsappSendRating = (bool) $shop->whatsapp_send_rating;
        $this->allowClientSelfService = (bool) $shop->allow_client_self_service;
        $this->clientCancelMinHours = max(0, (int) ($shop->client_cancel_min_hours ?? 2));
        $this->confirmationTemplate = $shop->whatsapp_confirmation_template ?: Barbershop::defaultConfirmationTemplate();
        $this->reminderTemplate = $shop->whatsapp_reminder_template ?: Barbershop::defaultReminderTemplate();
        $this->ratingTemplate = $shop->whatsapp_rating_template ?: Barbershop::defaultRatingTemplate();
        $this->testPhone = (string) ($shop->whatsapp ?? '');
    }

    public function getBarbershopProperty(): ?Barbershop
    {
        $tenant = filament()->getTenant();

        return $tenant instanceof Barbershop ? $tenant->loadMissing('saasPlan') : null;
    }

    public function getIsEvolutionConfiguredProperty(): bool
    {
        return app(EvolutionApiService::class)->isConfigured();
    }

    public function getCanUseWhatsAppProperty(): bool
    {
        return (bool) $this->barbershop?->canUseWhatsAppAutomation();
    }

    public function connectWhatsApp(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop || ! $shop->canUseWhatsAppAutomation()) {
            Notification::make()
                ->title('Recurso indisponível no plano atual')
                ->warning()
                ->send();

            return;
        }

        $evolution = app(EvolutionApiService::class);
        $instanceName = $shop->whatsappInstanceName();
        $result = $evolution->createOrConnectInstance($instanceName);

        if (! $result['ok']) {
            Notification::make()
                ->title('Não foi possível conectar ao WhatsApp')
                ->body($result['message'] ?? 'Verifique a configuração da Evolution API.')
                ->danger()
                ->send();

            return;
        }

        $shop->forceFill([
            'whatsapp_instance_name' => $instanceName,
            'whatsapp_status' => $result['state'],
            'whatsapp_connected_at' => $result['state'] === 'open' ? now() : $shop->whatsapp_connected_at,
        ])->save();

        $this->qrCodeBase64 = $result['qrcode'];
        $this->pairingCode = $result['pairing_code'];

        if ($result['state'] === 'open') {
            Notification::make()
                ->title('WhatsApp conectado com sucesso!')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('QR Code gerado')
                ->body('Abra o WhatsApp no celular da barbearia em "Dispositivos conectados" e escaneie o código abaixo.')
                ->info()
                ->send();
        }
    }

    public function refreshConnectionStatus(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        $instanceName = $shop->whatsappInstanceName();
        $state = app(EvolutionApiService::class)->fetchConnectionState($instanceName);

        $shop->forceFill([
            'whatsapp_instance_name' => $instanceName,
            'whatsapp_status' => $state,
            'whatsapp_connected_at' => $state === 'open' ? ($shop->whatsapp_connected_at ?? now()) : null,
        ])->save();

        if ($state === 'open') {
            $this->qrCodeBase64 = null;
            $this->pairingCode = null;

            Notification::make()
                ->title('WhatsApp conectado e pronto para envios!')
                ->success()
                ->send();

            return;
        }

        Notification::make()
            ->title($state === 'connecting' ? 'Aguardando leitura do QR Code...' : 'WhatsApp desconectado')
            ->warning()
            ->send();
    }

    public function disconnectWhatsApp(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        if (! empty($shop->whatsapp_instance_name)) {
            app(EvolutionApiService::class)->logoutInstance($shop->whatsapp_instance_name);
        }

        $shop->forceFill([
            'whatsapp_status' => 'disconnected',
            'whatsapp_connected_at' => null,
        ])->save();

        $this->qrCodeBase64 = null;
        $this->pairingCode = null;

        Notification::make()
            ->title('WhatsApp desconectado')
            ->success()
            ->send();
    }

    public function sendTestMessage(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop || ! $shop->isWhatsAppConnected()) {
            Notification::make()
                ->title('Conecte o WhatsApp primeiro')
                ->warning()
                ->send();

            return;
        }

        $this->validate([
            'testPhone' => ['required', 'string', 'min:10', 'max:25'],
        ], [
            'testPhone.required' => 'Informe um número de WhatsApp com DDD para teste.',
        ]);

        $result = app(EvolutionApiService::class)->sendText(
            $shop->whatsappInstanceName(),
            $this->testPhone,
            "✅ Teste de conexão da *{$shop->name}* concluído! Suas confirmações e lembretes automáticos estão ativos."
        );

        if ($result['ok']) {
            Notification::make()
                ->title('Mensagem de teste enviada!')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Falha no envio de teste')
                ->body($result['message'] ?? 'Verifique se o aparelho continua conectado.')
                ->danger()
                ->send();
        }
    }

    public function saveSettings(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        $validated = $this->validate([
            'whatsappSendConfirmation' => ['boolean'],
            'whatsappSendReminder' => ['boolean'],
            'whatsappReminderHours' => ['integer', 'min:1', 'max:72'],
            'whatsappSendRating' => ['boolean'],
            'allowClientSelfService' => ['boolean'],
            'clientCancelMinHours' => ['integer', 'min:0', 'max:72'],
            'confirmationTemplate' => ['required', 'string', 'max:1500'],
            'reminderTemplate' => ['required', 'string', 'max:1500'],
            'ratingTemplate' => ['required', 'string', 'max:1500'],
        ]);

        $shop->forceFill([
            'whatsapp_send_confirmation' => $validated['whatsappSendConfirmation'],
            'whatsapp_send_reminder' => $validated['whatsappSendReminder'],
            'whatsapp_reminder_hours' => $validated['whatsappReminderHours'],
            'whatsapp_send_rating' => $validated['whatsappSendRating'],
            'allow_client_self_service' => $validated['allowClientSelfService'],
            'client_cancel_min_hours' => $validated['clientCancelMinHours'],
            'whatsapp_confirmation_template' => trim($validated['confirmationTemplate']),
            'whatsapp_reminder_template' => trim($validated['reminderTemplate']),
            'whatsapp_rating_template' => trim($validated['ratingTemplate']),
        ])->save();

        Notification::make()
            ->title('Configurações salvas com sucesso!')
            ->success()
            ->send();
    }

    public function restoreDefaultTemplates(): void
    {
        $this->confirmationTemplate = Barbershop::defaultConfirmationTemplate();
        $this->reminderTemplate = Barbershop::defaultReminderTemplate();
        $this->ratingTemplate = Barbershop::defaultRatingTemplate();

        Notification::make()
            ->title('Modelos padrão restaurados')
            ->body('Clique em "Salvar configurações" para aplicar.')
            ->info()
            ->send();
    }
}
