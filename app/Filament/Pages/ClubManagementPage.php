<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\CashMovement;
use App\Models\ClientSubscription;
use App\Models\ClubPlan;
use App\Models\Service;
use App\Services\EvolutionApiService;
use App\Services\WhatsAppEntitlementService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class ClubManagementPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';

    protected static string|UnitEnum|null $navigationGroup = 'Atendimento';

    protected static ?string $navigationLabel = 'Clube de Assinatura';

    protected static ?string $title = 'Clube de Assinatura';

    protected static ?string $slug = 'clube-assinatura';

    protected static ?int $navigationSort = 35;

    protected string $view = 'filament.pages.club-management-page';

    public string $activeTab = 'assinantes';

    // Novo Plano
    public string $planName = '';

    public string $planDescription = '';

    public string $planMonthlyPrice = '';

    public int $planCycleDays = 30;

    public ?int $planMonthlyLimit = null;

    public ?string $planCommissionValue = null;

    /** @var array<int, int|string> */
    public array $planIncludedServiceIds = [];

    // Novo Assinante
    public ?int $selectedClientId = null;

    public ?int $selectedPlanId = null;

    public string $subscriptionPaymentMethod = 'pix';

    public bool $registerCashInflow = true;

    public static function canAccess(): bool
    {
        return auth()->check() && ! auth()->user()?->isRestrictedBarber();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function getBarbershopProperty(): ?Barbershop
    {
        $tenant = filament()->getTenant();

        return $tenant instanceof Barbershop ? $tenant : null;
    }

    public function getCanUseClubProperty(): bool
    {
        return (bool) $this->barbershop?->canUseClubFeature();
    }

    private function notifyClubUpgradeRequired(): void
    {
        Notification::make()
            ->title('Clube de Assinatura disponível a partir do Plano Equipe')
            ->body('Seu plano atual (Solo) não inclui o módulo de Clube de Assinatura. Faça upgrade em Planos de licenciamento para liberar planos recorrentes.')
            ->warning()
            ->send();
    }

    public function getPlansProperty(): Collection
    {
        $shop = $this->barbershop;
        if (! $shop) {
            return collect();
        }

        return ClubPlan::query()
            ->where('barbershop_id', $shop->id)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();
    }

    public function getSubscriptionsProperty(): Collection
    {
        $shop = $this->barbershop;
        if (! $shop) {
            return collect();
        }

        return ClientSubscription::query()
            ->with(['client', 'plan'])
            ->where('barbershop_id', $shop->id)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'past_due' THEN 1 ELSE 2 END")
            ->orderBy('expires_at')
            ->get();
    }

    public function getClientsProperty(): Collection
    {
        $shop = $this->barbershop;
        if (! $shop) {
            return collect();
        }

        return BarbershopClient::query()
            ->where('barbershop_id', $shop->id)
            ->orderBy('name')
            ->get();
    }

    public function getServicesProperty(): Collection
    {
        $shop = $this->barbershop;
        if (! $shop) {
            return collect();
        }

        return Service::query()
            ->where('barbershop_id', $shop->id)
            ->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();
    }

    public function createPlan(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        if (! $shop->canUseClubFeature()) {
            $this->notifyClubUpgradeRequired();

            return;
        }

        $validated = $this->validate([
            'planName' => ['required', 'string', 'min:2', 'max:120'],
            'planDescription' => ['nullable', 'string', 'max:500'],
            'planMonthlyPrice' => ['required', 'numeric', 'min:1'],
            'planCycleDays' => ['required', 'integer', 'min:7', 'max:365'],
            'planMonthlyLimit' => ['nullable', 'integer', 'min:1', 'max:60'],
            'planCommissionValue' => ['nullable', 'numeric', 'min:0'],
        ], [
            'planName.required' => 'Informe o nome do plano (ex: Corte Ilimitado).',
            'planMonthlyPrice.required' => 'Informe o valor mensal do plano.',
        ]);

        ClubPlan::create([
            'barbershop_id' => $shop->id,
            'name' => trim($validated['planName']),
            'description' => filled($validated['planDescription'] ?? null) ? trim((string) $validated['planDescription']) : null,
            'monthly_price' => (float) $validated['planMonthlyPrice'],
            'billing_cycle_days' => (int) $validated['planCycleDays'],
            'monthly_limit' => $validated['planMonthlyLimit'] ?: null,
            'commission_service_value' => filled($validated['planCommissionValue'] ?? null) ? (float) $validated['planCommissionValue'] : null,
            'included_service_ids' => array_values(array_filter(array_map('intval', $this->planIncludedServiceIds))),
            'is_active' => true,
        ]);

        $this->reset(['planName', 'planDescription', 'planMonthlyPrice', 'planMonthlyLimit', 'planCommissionValue', 'planIncludedServiceIds']);
        $this->planCycleDays = 30;

        Notification::make()
            ->title('Plano do Clube criado com sucesso!')
            ->success()
            ->send();
    }

    public function togglePlanStatus(int $planId): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        if (! $shop->canUseClubFeature()) {
            $this->notifyClubUpgradeRequired();

            return;
        }

        $plan = ClubPlan::query()->where('barbershop_id', $shop->id)->findOrFail($planId);
        $plan->update(['is_active' => ! $plan->is_active]);

        Notification::make()
            ->title($plan->is_active ? 'Plano reativado' : 'Plano pausado')
            ->success()
            ->send();
    }

    public function deletePlan(int $planId): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        $plan = ClubPlan::query()->where('barbershop_id', $shop->id)->findOrFail($planId);

        $hasActiveSubscriptions = ClientSubscription::query()
            ->where('barbershop_id', $shop->id)
            ->where('club_plan_id', $plan->id)
            ->where('status', 'active')
            ->exists();

        if ($hasActiveSubscriptions) {
            Notification::make()
                ->title('Não é possível excluir este plano')
                ->body('Cancele primeiro as assinaturas ativas vinculadas a este plano (ou apenas pause o plano para não receber novos assinantes).')
                ->warning()
                ->send();

            return;
        }

        $planName = $plan->name;
        $plan->delete();

        Notification::make()
            ->title("Plano \"{$planName}\" excluído com sucesso!")
            ->success()
            ->send();
    }

    public function createSubscription(): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        if (! $shop->canUseClubFeature()) {
            $this->notifyClubUpgradeRequired();

            return;
        }

        $this->validate([
            'selectedClientId' => ['required', 'integer'],
            'selectedPlanId' => ['required', 'integer'],
            'subscriptionPaymentMethod' => ['required', 'in:pix,card,cash'],
        ], [
            'selectedClientId.required' => 'Selecione um cliente.',
            'selectedPlanId.required' => 'Selecione um plano do clube.',
        ]);

        $client = BarbershopClient::query()->where('barbershop_id', $shop->id)->findOrFail($this->selectedClientId);
        $plan = ClubPlan::query()->where('barbershop_id', $shop->id)->where('is_active', true)->findOrFail($this->selectedPlanId);

        $subscription = ClientSubscription::create([
            'barbershop_id' => $shop->id,
            'barbershop_client_id' => $client->id,
            'club_plan_id' => $plan->id,
            'status' => 'active',
            'started_at' => now()->toDateString(),
            'expires_at' => now()->addDays(max(1, (int) $plan->billing_cycle_days))->toDateString(),
            'last_paid_at' => now(),
            'payment_method' => $this->subscriptionPaymentMethod,
        ]);

        if ($this->registerCashInflow && (float) $plan->monthly_price > 0) {
            CashMovement::create([
                'barbershop_id' => $shop->id,
                'user_id' => auth()->id(),
                'type' => 'inflow',
                'description' => "Clube ({$plan->name}): {$client->name}",
                'amount' => (float) $plan->monthly_price,
                'date' => now()->toDateString(),
            ]);
        }

        $this->reset(['selectedClientId', 'selectedPlanId']);
        $this->activeTab = 'assinantes';

        Notification::make()
            ->title("Assinatura ativada para {$client->name}!")
            ->body("Válida até {$subscription->expires_at->format('d/m/Y')}. Os serviços cobertos serão reconhecidos automaticamente no checkout.")
            ->success()
            ->send();
    }

    public function renewSubscription(int $subscriptionId): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        if (! $shop->canUseClubFeature()) {
            $this->notifyClubUpgradeRequired();

            return;
        }

        $subscription = ClientSubscription::query()
            ->with(['client', 'plan'])
            ->where('barbershop_id', $shop->id)
            ->findOrFail($subscriptionId);

        $cycleDays = max(1, (int) ($subscription->plan?->billing_cycle_days ?: 30));
        $baseDate = ($subscription->expires_at && $subscription->expires_at->isFuture())
            ? $subscription->expires_at->copy()
            : now();

        $subscription->update([
            'status' => 'active',
            'expires_at' => $baseDate->addDays($cycleDays)->toDateString(),
            'last_paid_at' => now(),
        ]);

        if ((float) ($subscription->plan?->monthly_price ?? 0) > 0) {
            CashMovement::create([
                'barbershop_id' => $shop->id,
                'user_id' => auth()->id(),
                'type' => 'inflow',
                'description' => "Renovação Clube ({$subscription->plan->name}): {$subscription->client?->name}",
                'amount' => (float) $subscription->plan->monthly_price,
                'date' => now()->toDateString(),
            ]);
        }

        Notification::make()
            ->title('Assinatura renovada!')
            ->body("Nova validade: {$subscription->fresh()->expires_at->format('d/m/Y')} (valor lançado no caixa).")
            ->success()
            ->send();
    }

    public function cancelSubscription(int $subscriptionId): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop) {
            return;
        }

        $subscription = ClientSubscription::query()
            ->where('barbershop_id', $shop->id)
            ->findOrFail($subscriptionId);

        $subscription->update(['status' => 'cancelled']);

        Notification::make()
            ->title('Assinatura cancelada')
            ->warning()
            ->send();
    }

    public function sendRenewalReminder(int $subscriptionId): void
    {
        abort_unless(static::canAccess(), 403);

        $shop = $this->barbershop;
        if (! $shop || ! $shop->canUseClubFeature()) {
            $this->notifyClubUpgradeRequired();

            return;
        }

        if ($shop->isDemo()) {
            Notification::make()
                ->title('Disparo real desativado no Modo Demonstração')
                ->body('Os lembretes automáticos via WhatsApp ficam bloqueados na demonstração para evitar abusos.')
                ->warning()
                ->send();

            return;
        }

        if (! $shop->canUseWhatsAppAutomation()) {
            app(WhatsAppEntitlementService::class)->recordBypassAttempt('club_management_send_reminder', $shop);
            Notification::make()
                ->title('Módulo WhatsApp não ativo')
                ->body('O módulo de WhatsApp é incluso no Plano Pro e pode ser contratado à parte nos demais planos.')
                ->warning()
                ->send();

            return;
        }

        if (! $shop->isWhatsAppConnected()) {
            Notification::make()
                ->title('Conecte o WhatsApp primeiro')
                ->body('Acesse WhatsApp & Automações para escanear o QR Code e enviar lembretes automáticos.')
                ->warning()
                ->send();

            return;
        }

        $subscription = ClientSubscription::query()
            ->with(['client', 'plan'])
            ->where('barbershop_id', $shop->id)
            ->findOrFail($subscriptionId);

        $phone = $subscription->client?->phone;
        if (empty($phone)) {
            Notification::make()
                ->title('Cliente sem telefone cadastrado')
                ->warning()
                ->send();

            return;
        }

        $planName = $subscription->plan?->name ?? 'Clube';
        $price = number_format((float) ($subscription->plan?->monthly_price ?? 0), 2, ',', '.');
        $expires = $subscription->expires_at?->format('d/m/Y') ?? '';

        $message = "Olá, {$subscription->client->name}! 👋\n\n"
            ."Passando para avisar sobre a renovação do seu *{$planName}* na *{$shop->name}* (vencimento em *{$expires}* • R$ {$price}).\n\n"
            .'Qualquer dúvida, só responder por aqui!';

        $result = app(EvolutionApiService::class)->sendText($shop->whatsappInstanceName(), $phone, $message);

        if ($result['ok']) {
            Notification::make()
                ->title("Lembrete enviado para {$subscription->client->name}!")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Falha ao enviar lembrete')
                ->body($result['message'] ?? 'Verifique a conexão do WhatsApp.')
                ->danger()
                ->send();
        }
    }
}
