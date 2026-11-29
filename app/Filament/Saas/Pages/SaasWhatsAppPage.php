<?php

declare(strict_types=1);

namespace App\Filament\Saas\Pages;

use App\Models\SaasSetting;
use App\Models\User;
use App\Services\EvolutionApiService;
use BackedEnum;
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

class SaasWhatsAppPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'WhatsApp do Sistema';

    protected static ?string $title = 'WhatsApp do Sistema (Evolution API)';

    protected static string|UnitEnum|null $navigationGroup = 'Configurações SaaS';

    protected static ?string $slug = 'whatsapp-sistema';

    protected static ?int $navigationSort = 25;

    protected string $view = 'filament.saas.pages.whatsapp-system';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public string $connectionStatus = 'disconnected';

    public ?string $qrCodeBase64 = null;

    public ?string $pairingCode = null;

    public string $testPhone = '';

    public static function canAccess(): bool
    {
        return auth()->user() instanceof User
            && auth()->user()->role === 'master_admin';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $evolution = app(EvolutionApiService::class);
        $instanceName = $evolution->resolveSystemInstance() ?: 'aurobarber_sistema';
        $savedStatus = SaasSetting::query()->where('key', 'evolution_system_status')->value('value');

        $this->connectionStatus = is_string($savedStatus) && $savedStatus !== '' ? $savedStatus : 'disconnected';

        $this->form->fill([
            'instance_name' => $instanceName,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('WhatsApp do Sistema')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Conexão & QR Code')
                            ->icon('heroicon-m-qr-code')
                            ->schema([
                                Section::make('Instância Global da Plataforma')
                                    ->description('Usada pelo AuroBarber para validar números reais no WhatsApp e enviar o código OTP de 6 dígitos durante o cadastro grátis (/comecar). Você pode criar uma nova ou informar o nome de uma instância já conectada na Evolution API.')
                                    ->schema([
                                        TextInput::make('instance_name')
                                            ->label('Nome da instância na Evolution API')
                                            ->placeholder('Ex: aurobarber_sistema')
                                            ->helperText('Apenas letras minúsculas, números e underline (_).')
                                            ->required()
                                            ->maxLength(60)
                                            ->columnSpanFull(),
                                        View::make('filament.saas.pages.partials.whatsapp-system-panel')
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    public function getIsEvolutionConfiguredProperty(): bool
    {
        return app(EvolutionApiService::class)->isConfigured();
    }

    public function saveInstanceName(): string
    {
        abort_unless(static::canAccess(), 403);

        $state = $this->form->getState();
        $clean = preg_replace('/[^a-zA-Z0-9_-]/', '_', trim((string) ($state['instance_name'] ?? 'aurobarber_sistema')));
        $clean = trim((string) $clean, '_') ?: 'aurobarber_sistema';

        SaasSetting::updateOrCreate(
            ['key' => 'evolution_system_instance'],
            ['value' => $clean],
        );

        $this->form->fill(['instance_name' => $clean]);

        return $clean;
    }

    public function connectSystemWhatsApp(): void
    {
        $instanceName = $this->saveInstanceName();
        $result = app(EvolutionApiService::class)->createOrConnectInstance($instanceName);

        if (! $result['ok']) {
            Notification::make()
                ->title('Não foi possível conectar')
                ->body($result['message'] ?? 'Verifique EVOLUTION_API_URL e EVOLUTION_API_KEY.')
                ->danger()
                ->send();

            return;
        }

        $this->connectionStatus = $result['state'];
        $this->qrCodeBase64 = $result['qrcode'];
        $this->pairingCode = $result['pairing_code'];

        SaasSetting::updateOrCreate(
            ['key' => 'evolution_system_status'],
            ['value' => $this->connectionStatus],
        );

        if ($this->connectionStatus === 'open') {
            Notification::make()
                ->title("Instância '{$instanceName}' conectada!")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('QR Code gerado!')
                ->body('Escaneie com o WhatsApp comercial da Aurosoft em "Dispositivos conectados".')
                ->info()
                ->send();
        }
    }

    public function refreshStatus(): void
    {
        $instanceName = $this->saveInstanceName();
        $state = app(EvolutionApiService::class)->fetchConnectionState($instanceName);

        $this->connectionStatus = $state;
        SaasSetting::updateOrCreate(
            ['key' => 'evolution_system_status'],
            ['value' => $state],
        );

        if ($state === 'open') {
            $this->qrCodeBase64 = null;
            $this->pairingCode = null;

            Notification::make()
                ->title("WhatsApp do sistema conectado ({$instanceName})!")
                ->success()
                ->send();

            return;
        }

        Notification::make()
            ->title($state === 'connecting' ? 'Aguardando leitura do QR Code...' : 'Instância desconectada')
            ->warning()
            ->send();
    }

    public function disconnectSystemWhatsApp(): void
    {
        $instanceName = $this->saveInstanceName();
        app(EvolutionApiService::class)->logoutInstance($instanceName);

        $this->connectionStatus = 'disconnected';
        $this->qrCodeBase64 = null;
        $this->pairingCode = null;

        SaasSetting::updateOrCreate(
            ['key' => 'evolution_system_status'],
            ['value' => 'disconnected'],
        );

        Notification::make()
            ->title('WhatsApp do sistema desconectado')
            ->success()
            ->send();
    }

    public function sendTestMessage(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'testPhone' => ['required', 'string', 'min:10', 'max:25'],
        ], [
            'testPhone.required' => 'Informe um número com DDD para teste.',
        ]);

        $instanceName = $this->saveInstanceName();
        $result = app(EvolutionApiService::class)->sendText(
            $instanceName,
            $this->testPhone,
            '✅ Teste do WhatsApp Global do AuroBarber (SaaS Master) funcionando perfeitamente!'
        );

        if ($result['ok']) {
            Notification::make()
                ->title('Mensagem de teste enviada!')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Falha no envio de teste')
                ->body($result['message'] ?? 'Verifique se a instância está conectada.')
                ->danger()
                ->send();
        }
    }
}
