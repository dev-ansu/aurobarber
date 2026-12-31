<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Services\EvolutionApiService;
use App\Services\SensitiveClientData;
use App\Services\SensitiveClientDataAccess;
use App\Services\WhatsAppEntitlementService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class ClientRetentionPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static string|UnitEnum|null $navigationGroup = 'Atendimento';

    protected static ?string $navigationLabel = 'Retenção & Aniversários';

    protected static ?string $title = 'Retenção Ativa & Aniversariantes';

    protected static ?string $slug = 'retencao-clientes';

    protected static ?int $navigationSort = 38;

    protected string $view = 'filament.pages.client-retention-page';

    public string $activeTab = 'sumidos';

    public int $inactiveDays = 30;

    public static function canAccess(): bool
    {
        return auth()->check() && ! auth()->user()?->isRestrictedBarber();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if ($shop && $shop->return_reminder_days > 0) {
            $this->inactiveDays = (int) $shop->return_reminder_days;
        }
    }

    public function getBarbershopProperty(): ?Barbershop
    {
        $tenant = filament()->getTenant();

        return $tenant instanceof Barbershop ? $tenant : null;
    }

    public function getInactiveClientsProperty(): Collection
    {
        $shop = $this->barbershop;
        if (! $shop) {
            return collect();
        }

        $cutoff = now()->subDays(max(7, $this->inactiveDays));

        return BarbershopClient::query()
            ->where('barbershop_id', $shop->id)
            ->whereNotNull('last_visit_at')
            ->where('last_visit_at', '<=', $cutoff)
            ->orderBy('last_visit_at')
            ->limit(50)
            ->get();
    }

    public function getUpcomingBirthdaysProperty(): Collection
    {
        $shop = $this->barbershop;
        if (! $shop) {
            return collect();
        }

        $targetDates = collect(range(0, 7))
            ->map(fn (int $offset): string => now()->addDays($offset)->format('m-d'))
            ->all();

        return BarbershopClient::query()
            ->where('barbershop_id', $shop->id)
            ->whereNotNull('birth_date')
            ->get()
            ->filter(fn (BarbershopClient $client): bool => $client->birth_date && in_array($client->birth_date->format('m-d'), $targetDates, true))
            ->sortBy(fn (BarbershopClient $client): string => $client->birth_date->format('m-d'))
            ->values();
    }

    public function sendRetentionWhatsApp(int $clientId, string $kind = 'reactivation'): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if ($shop?->isDemo()) {
            Notification::make()
                ->title('Disparo real desativado no Modo Demonstração')
                ->body('As campanhas reais de WhatsApp ficam bloqueadas no ambiente de demonstração para evitar abusos.')
                ->warning()
                ->send();

            return;
        }

        if (! $shop || ! $shop->canUseWhatsAppAutomation()) {
            app(WhatsAppEntitlementService::class)->recordBypassAttempt('client_retention_send_whatsapp', $shop);
            Notification::make()
                ->title('Módulo WhatsApp não ativo')
                ->body('O módulo de WhatsApp é incluso no Plano Pro e pode ser contratado à parte nos demais planos.')
                ->warning()
                ->send();

            return;
        }

        if (! $shop->isWhatsAppConnected()) {
            Notification::make()
                ->title('WhatsApp não conectado')
                ->body('Conecte o WhatsApp em "WhatsApp & Automações" ou use o botão de abrir manualmente.')
                ->warning()
                ->send();

            return;
        }

        $client = BarbershopClient::query()->where('barbershop_id', $shop->id)->findOrFail($clientId);
        $phone = $client->phone;

        if (empty($phone)) {
            Notification::make()
                ->title('Cliente sem telefone cadastrado')
                ->warning()
                ->send();

            return;
        }

        $message = $this->buildMessage($shop, $client, $kind);
        $result = app(EvolutionApiService::class)->sendText($shop->whatsappInstanceName(), $phone, $message);

        if ($result['ok']) {
            $client->forceFill(['last_retention_contact_at' => now()])->saveQuietly();

            Notification::make()
                ->title("Mensagem enviada para {$client->name}!")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Falha no envio')
                ->body($result['message'] ?? 'Verifique a conexão do WhatsApp.')
                ->danger()
                ->send();
        }
    }

    public function canViewSensitiveContacts(): bool
    {
        return app(SensitiveClientDataAccess::class)->canView();
    }

    public function openManualWhatsApp(int $clientId, string $kind = 'reactivation'): void
    {
        abort_unless(static::canAccess(), 403);

        $access = app(SensitiveClientDataAccess::class);
        abort_unless($access->canView(), 403, 'Você não tem permissão para visualizar o telefone deste cliente.');

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        $client = BarbershopClient::query()->where('barbershop_id', $shop->id)->findOrFail($clientId);
        $access->record($client, ['phone']);

        $url = $this->manualWhatsAppUrl($client, $kind);
        if (! $url) {
            Notification::make()
                ->title('Cliente sem telefone válido')
                ->warning()
                ->send();

            return;
        }

        $this->js('window.open('.json_encode($url, JSON_UNESCAPED_SLASHES).', "_blank", "noopener,noreferrer")');
    }

    public function manualWhatsAppUrl(BarbershopClient $client, string $kind = 'reactivation'): ?string
    {
        if (! app(SensitiveClientDataAccess::class)->canView()) {
            return null;
        }

        $shop = $this->barbershop;
        $phone = $client->phone;
        if (! $shop || empty($phone)) {
            return null;
        }

        $normalized = app(EvolutionApiService::class)->normalizePhone($phone);
        if (! $normalized) {
            return null;
        }

        return 'https://api.whatsapp.com/send?phone='.$normalized.'&text='.urlencode($this->buildMessage($shop, $client, $kind));
    }

    public function maskPhone(?string $phone): string
    {
        return SensitiveClientData::maskPhone($phone) ?: 'Sem telefone';
    }

    private function buildMessage(Barbershop $shop, BarbershopClient $client, string $kind): string
    {
        $bookingUrl = url('/'.$shop->slug);

        if ($kind === 'birthday') {
            return "Parabéns pelo seu aniversário, {$client->name}! 🎉💈\n\n"
                ."A equipe da *{$shop->name}* deseja um dia incrível! Que tal dar um trato no visual para comemorar? Agende seu horário aqui:\n{$bookingUrl}";
        }

        return "Fala, {$client->name}! Tudo bem? 💈\n\n"
            ."Faz um tempinho que não te vemos aqui na *{$shop->name}*! Já estamos com horários disponíveis para deixar o visual em dia:\n{$bookingUrl}";
    }
}
