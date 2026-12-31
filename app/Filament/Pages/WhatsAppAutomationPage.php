<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Barbershop;
use App\Models\SaasModule;
use App\Models\User;
use App\Services\EvolutionApiService;
use App\Services\SaasMasterAlertService;
use App\Services\SaasSupportContact;
use App\Services\WhatsAppEntitlementService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class WhatsAppAutomationPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|UnitEnum|null $navigationGroup = 'Atendimento';

    protected static ?string $navigationLabel = 'WhatsApp & Automações';

    protected static ?string $title = 'WhatsApp & Automações';

    protected static ?string $slug = 'whatsapp-automacoes';

    protected static ?int $navigationSort = 40;

    protected string $view = 'filament.pages.whatsapp-automation-page';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public ?string $qrCodeBase64 = null;

    public ?string $pairingCode = null;

    public string $testPhone = '';

    public static function canAccess(): bool
    {
        return auth()->check() && ! auth()->user()?->isRestrictedBarber();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        $this->testPhone = (string) ($shop->whatsapp ?? '');

        $this->form->fill([
            'whatsapp_send_confirmation' => (bool) $shop->whatsapp_send_confirmation,
            'whatsapp_send_reminder' => (bool) $shop->whatsapp_send_reminder,
            'whatsapp_reminder_hours' => max(1, (int) ($shop->whatsapp_reminder_hours ?: 2)),
            'whatsapp_send_rating' => (bool) $shop->whatsapp_send_rating,
            'whatsapp_auto_birthday' => (bool) $shop->whatsapp_auto_birthday,
            'whatsapp_daily_owner_summary' => (bool) $shop->whatsapp_daily_owner_summary,
            'whatsapp_daily_finance_alert' => (bool) $shop->whatsapp_daily_finance_alert,
            'allow_client_self_service' => (bool) $shop->allow_client_self_service,
            'client_cancel_min_hours' => max(0, (int) ($shop->client_cancel_min_hours ?? 2)),
            'whatsapp_confirmation_template' => $shop->whatsapp_confirmation_template ?: Barbershop::defaultConfirmationTemplate(),
            'whatsapp_reminder_template' => $shop->whatsapp_reminder_template ?: Barbershop::defaultReminderTemplate(),
            'whatsapp_rating_template' => $shop->whatsapp_rating_template ?: Barbershop::defaultRatingTemplate(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Configurações de WhatsApp')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Conexão')
                            ->icon('heroicon-m-qr-code')
                            ->schema([
                                Section::make('Conexão do WhatsApp da Barbearia')
                                    ->description('Cada barbearia conecta seu próprio número via QR Code na Evolution API.')
                                    ->schema([
                                        View::make('filament.pages.partials.whatsapp-connection-panel')
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Regras de Automação')
                            ->icon('heroicon-m-bolt')
                            ->schema([
                                Section::make('Disparos Automáticos')
                                    ->description('Escolha quais notificações serão enviadas automaticamente pelo WhatsApp da barbearia.')
                                    ->schema([
                                        Toggle::make('whatsapp_send_confirmation')
                                            ->label('Confirmação automática ao agendar')
                                            ->helperText('Envia mensagem imediata com o resumo e o link do horário assim que o cliente agenda.')
                                            ->default(true)
                                            ->columnSpanFull(),
                                        Toggle::make('whatsapp_send_reminder')
                                            ->label('Lembrete automático antes do horário')
                                            ->helperText('Reduz faltas avisando o cliente com antecedência antes do atendimento.')
                                            ->default(true)
                                            ->columnSpanFull(),
                                        Select::make('whatsapp_reminder_hours')
                                            ->label('Antecedência do lembrete')
                                            ->options([
                                                1 => '1 hora antes',
                                                2 => '2 horas antes (Recomendado)',
                                                3 => '3 horas antes',
                                                4 => '4 horas antes',
                                                12 => '12 horas antes',
                                                24 => '24 horas antes',
                                            ])
                                            ->required()
                                            ->columnSpanFull(),
                                        Toggle::make('whatsapp_send_rating')
                                            ->label('Avaliação pós-atendimento')
                                            ->helperText('Envia automaticamente o link de 1 a 5 estrelas após concluir o atendimento no checkout.')
                                            ->default(true)
                                            ->columnSpanFull(),
                                        Toggle::make('whatsapp_auto_birthday')
                                            ->label('Parabéns automático para aniversariantes (09h)')
                                            ->helperText('Envia mensagem automática de feliz aniversário com o link de agendamento para clientes que fazem aniversário no dia.')
                                            ->default(false)
                                            ->columnSpanFull(),
                                        Toggle::make('whatsapp_daily_owner_summary')
                                            ->label('Resumo diário automático para o dono (21h)')
                                            ->helperText('Envia no WhatsApp do proprietário o fechamento do dia: atendimentos concluídos, faltas, faturamento e saldo do caixa.')
                                            ->default(false)
                                            ->columnSpanFull(),
                                        Toggle::make('whatsapp_daily_finance_alert')
                                            ->label('Alerta matinal de contas e estoque baixo (08h)')
                                            ->helperText('Avisa no WhatsApp do proprietário quando houver contas vencendo no dia, contas em atraso ou produtos com estoque baixo.')
                                            ->default(false)
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull(),

                                Section::make('Autoatendimento do Cliente')
                                    ->description('Defina se o cliente pode cancelar ou reagendar o próprio horário pelo link enviado no WhatsApp.')
                                    ->schema([
                                        Toggle::make('allow_client_self_service')
                                            ->label('Permitir cancelamento e reagendamento pelo cliente')
                                            ->helperText('Libera a tela de autoatendimento pelo link único de cada agendamento.')
                                            ->default(true)
                                            ->columnSpanFull(),
                                        Select::make('client_cancel_min_hours')
                                            ->label('Antecedência mínima para cancelar ou reagendar')
                                            ->options([
                                                0 => 'Sem limite (até o horário)',
                                                1 => '1 hora antes',
                                                2 => '2 horas antes (Recomendado)',
                                                4 => '4 horas antes',
                                                12 => '12 horas antes',
                                                24 => '24 horas antes',
                                            ])
                                            ->required()
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Modelos de Mensagem')
                            ->icon('heroicon-m-chat-bubble-bottom-center-text')
                            ->schema([
                                Section::make('Textos das Mensagens')
                                    ->description('Variáveis disponíveis: {cliente}, {barbearia}, {servico}, {profissional}, {data}, {hora}, {link} e {link_avaliacao}.')
                                    ->schema([
                                        Textarea::make('whatsapp_confirmation_template')
                                            ->label('Mensagem de Confirmação')
                                            ->rows(5)
                                            ->required()
                                            ->maxLength(1500)
                                            ->columnSpanFull(),
                                        Textarea::make('whatsapp_reminder_template')
                                            ->label('Mensagem de Lembrete')
                                            ->rows(5)
                                            ->required()
                                            ->maxLength(1500)
                                            ->columnSpanFull(),
                                        Textarea::make('whatsapp_rating_template')
                                            ->label('Mensagem de Avaliação Pós-Atendimento')
                                            ->rows(4)
                                            ->required()
                                            ->maxLength(1500)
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

    public function getIsEvolutionConfiguredProperty(): bool
    {
        return app(EvolutionApiService::class)->isConfigured();
    }

    public function getCanUseWhatsAppProperty(): bool
    {
        return (bool) $this->barbershop?->canUseWhatsAppAutomation();
    }

    /** @return array<string, mixed> */
    public function getEntitlementProperty(): array
    {
        if (! $this->barbershop) {
            return [
                'allowed' => false,
                'source' => 'not_entitled',
                'reason' => 'Barbearia não encontrada.',
                'expires_at' => null,
                'module_record' => null,
            ];
        }

        return $this->barbershop->whatsappEntitlement();
    }

    public function getWhatsAppModulePriceProperty(): float
    {
        return (float) (SaasModule::whatsapp()?->monthly_price ?? 29.90);
    }

    public function getHasRequestedWhatsAppModuleProperty(): bool
    {
        $shop = $this->barbershop;
        if (! $shop) {
            return false;
        }

        return Cache::has("wa_module_request_{$shop->id}");
    }

    public function getWhatsAppRequestSupportUrlProperty(): ?string
    {
        $shop = $this->barbershop;
        if (! $shop) {
            return null;
        }

        $priceFormatted = number_format($this->whatsAppModulePrice, 2, ',', '.');
        $planName = $shop->saasPlan?->name ?: 'atual';

        return app(SaasSupportContact::class)->whatsappUrl(
            "Olá! Quero contratar o Módulo WhatsApp (R$ {$priceFormatted}/mês) para a barbearia {$shop->name} (plano {$planName})."
        );
    }

    public function requestWhatsAppModule(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        if ($shop->isDemo()) {
            Notification::make()
                ->title('Ação desativada no Modo Demonstração')
                ->body('Crie seu teste grátis de 14 dias em /comecar para testar o WhatsApp com seu número.')
                ->warning()
                ->send();

            return;
        }

        if ($shop->canUseWhatsAppAutomation()) {
            Notification::make()
                ->title('Módulo WhatsApp já está ativo!')
                ->success()
                ->send();

            return;
        }

        $cacheKey = "wa_module_request_{$shop->id}";
        if (Cache::has($cacheKey)) {
            Notification::make()
                ->title('Solicitação já enviada')
                ->body('Nossa equipe já recebeu seu pedido do Módulo WhatsApp e entrará em contato em breve.')
                ->info()
                ->send();

            return;
        }

        $user = auth()->user() instanceof User ? auth()->user() : null;
        app(SaasMasterAlertService::class)->notifyWhatsAppModuleRequested($shop, $user, $this->whatsAppModulePrice);

        Cache::put($cacheKey, now()->toIso8601String(), now()->addHours(24));

        Notification::make()
            ->title('Solicitação enviada com sucesso!')
            ->body('Recebemos seu pedido para ativar o Módulo WhatsApp. Nossa equipe entrará em contato em breve para liberar o recurso na sua barbearia.')
            ->success()
            ->persistent()
            ->send();
    }

    public function getIsDemoBarbershopProperty(): bool
    {
        return (bool) $this->barbershop?->isDemo();
    }

    public function connectWhatsApp(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if ($shop?->isDemo()) {
            Notification::make()
                ->title('WhatsApp simulado no Modo Demonstração')
                ->body('Para evitar abusos, conexões via QR Code e disparos reais de WhatsApp estão desativados na demonstração. Crie seu teste grátis de 14 dias para conectar o número da sua barbearia.')
                ->warning()
                ->send();

            return;
        }

        if (! $shop || ! $shop->canUseWhatsAppAutomation()) {
            app(WhatsAppEntitlementService::class)->recordBypassAttempt('whatsapp_page_connect', $shop);
            abort(403, 'Módulo WhatsApp não contratado ou indisponível para esta barbearia.');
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
                ->body('Abra o WhatsApp no celular da barbearia em "Dispositivos conectados" e escaneie o código.')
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

        if ($shop->isDemo()) {
            Notification::make()
                ->title('WhatsApp simulado no Modo Demonstração')
                ->body('Conexões reais de WhatsApp permanecem desativadas na barbearia de demonstração.')
                ->info()
                ->send();

            return;
        }

        if (! $shop->canUseWhatsAppAutomation()) {
            app(WhatsAppEntitlementService::class)->recordBypassAttempt('whatsapp_page_refresh_status', $shop);
            abort(403, 'Módulo WhatsApp não contratado ou indisponível para esta barbearia.');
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
        if (! $shop || $shop->isDemo()) {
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
        if ($shop?->isDemo()) {
            Notification::make()
                ->title('Disparo real desativado na demonstração')
                ->body('Para evitar spam, o envio de mensagens reais via WhatsApp fica bloqueado na demonstração. Crie sua conta grátis de 14 dias para testar com seu número.')
                ->warning()
                ->send();

            return;
        }

        if (! $shop || ! $shop->canUseWhatsAppAutomation()) {
            app(WhatsAppEntitlementService::class)->recordBypassAttempt('whatsapp_page_send_test', $shop);
            abort(403, 'Módulo WhatsApp não contratado ou indisponível para esta barbearia.');
        }

        if (! $shop->isWhatsAppConnected()) {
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

        if (! $shop->isDemo() && ! $shop->canUseWhatsAppAutomation()) {
            app(WhatsAppEntitlementService::class)->recordBypassAttempt('whatsapp_page_save_settings', $shop);
            abort(403, 'Módulo WhatsApp não contratado ou indisponível para esta barbearia.');
        }

        $state = $this->form->getState();

        $shop->forceFill([
            'whatsapp_send_confirmation' => (bool) ($state['whatsapp_send_confirmation'] ?? true),
            'whatsapp_send_reminder' => (bool) ($state['whatsapp_send_reminder'] ?? true),
            'whatsapp_reminder_hours' => max(1, min(72, (int) ($state['whatsapp_reminder_hours'] ?? 2))),
            'whatsapp_send_rating' => (bool) ($state['whatsapp_send_rating'] ?? true),
            'whatsapp_auto_birthday' => (bool) ($state['whatsapp_auto_birthday'] ?? false),
            'whatsapp_daily_owner_summary' => (bool) ($state['whatsapp_daily_owner_summary'] ?? false),
            'whatsapp_daily_finance_alert' => (bool) ($state['whatsapp_daily_finance_alert'] ?? false),
            'allow_client_self_service' => (bool) ($state['allow_client_self_service'] ?? true),
            'client_cancel_min_hours' => max(0, min(72, (int) ($state['client_cancel_min_hours'] ?? 2))),
            'whatsapp_confirmation_template' => trim((string) ($state['whatsapp_confirmation_template'] ?? Barbershop::defaultConfirmationTemplate())),
            'whatsapp_reminder_template' => trim((string) ($state['whatsapp_reminder_template'] ?? Barbershop::defaultReminderTemplate())),
            'whatsapp_rating_template' => trim((string) ($state['whatsapp_rating_template'] ?? Barbershop::defaultRatingTemplate())),
        ])->save();

        Notification::make()
            ->title('Configurações salvas com sucesso!')
            ->success()
            ->send();
    }

    public function restoreDefaultTemplates(): void
    {
        $state = $this->data ?? [];
        $state['whatsapp_confirmation_template'] = Barbershop::defaultConfirmationTemplate();
        $state['whatsapp_reminder_template'] = Barbershop::defaultReminderTemplate();
        $state['whatsapp_rating_template'] = Barbershop::defaultRatingTemplate();

        $this->form->fill($state);

        Notification::make()
            ->title('Modelos padrão restaurados')
            ->body('Clique em "Salvar configurações" para aplicar.')
            ->info()
            ->send();
    }
}
