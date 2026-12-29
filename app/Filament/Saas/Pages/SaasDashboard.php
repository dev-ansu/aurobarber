<?php

declare(strict_types=1);

namespace App\Filament\Saas\Pages;

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\LandingLead;
use App\Models\Professional;
use App\Models\SaasPaymentReceipt;
use App\Models\Service;
use App\Services\TenantService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Illuminate\Support\Facades\DB;

class SaasDashboard extends Dashboard
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?string $navigationLabel = 'Visão Geral SaaS';

    protected static ?string $title = 'Painel de Controle SaaS Master';

    protected static ?int $navigationSort = 1;

    protected static string $routePath = '/';

    protected string $view = 'filament.saas.pages.dashboard';

    public int $totalBarbershops = 0;

    public int $totalMatrizes = 0;

    public int $totalBranches = 0;

    public int $totalUnits = 0;

    public int $activeBarbershops = 0;

    public int $graceBarbershops = 0;

    public int $suspendedBarbershops = 0;

    public int $totalBarbers = 0;

    public int $totalAppointments = 0;

    public float $totalGrossRevenue = 0.0;

    public float $mrrAmount = 0.0;

    public float $receivedThisMonth = 0.0;

    public int $expiringSoonCount = 0;

    public float $expiringSoonAmount = 0.0;

    /** @var array<int, array<string, mixed>> */
    public array $stalledTrials = [];

    /** @var array<int, array<string, mixed>> */
    public array $pendingLeads = [];

    /** @var array<int, array<string, mixed>> */
    public array $recentBarbershops = [];

    public ?int $editingBarbershopId = null;

    public ?string $editingBarbershopName = null;

    public ?string $newDueDate = null;

    public function mount(): void
    {
        $this->loadMetrics();
    }

    public function openDueDateModal(int $barbershopId): void
    {
        abort_unless(auth()->user()?->role === 'master_admin', 403);

        $b = Barbershop::find($barbershopId);
        if (! $b) {
            return;
        }

        $this->editingBarbershopId = $barbershopId;
        $this->editingBarbershopName = $b->name;
        $this->newDueDate = $b->license_expires_at?->format('Y-m-d') ?? now()->addDays(30)->format('Y-m-d');
    }

    public function closeDueDateModal(): void
    {
        $this->editingBarbershopId = null;
        $this->editingBarbershopName = null;
        $this->newDueDate = null;
    }

    public function saveDueDate(): void
    {
        abort_unless(auth()->user()?->role === 'master_admin', 403);

        if (! $this->editingBarbershopId || ! $this->newDueDate) {
            return;
        }

        $b = Barbershop::find($this->editingBarbershopId);
        if ($b) {
            $b->license_expires_at = Carbon::parse($this->newDueDate)->endOfDay();
            $b->license_status = 'active';
            $b->is_active = true;
            $b->suspended_at = null;
            $b->suspension_reason = null;
            $b->save();

            Notification::make()
                ->title('Vencimento atualizado com sucesso!')
                ->body("A barbearia {$b->name} teve o vencimento ajustado para {$b->license_expires_at->format('d/m/Y')}. O acesso está regularizado!")
                ->success()
                ->send();
        }

        $this->closeDueDateModal();
        $this->loadMetrics();
    }

    public function loadMetrics(): void
    {
        abort_unless(auth()->user()?->role === 'master_admin', 403);

        $allBarbershops = Barbershop::with(['owner', 'parent', 'branches'])->latest('id')->get();

        $this->totalMatrizes = $allBarbershops->whereNull('parent_id')->count();
        $this->totalBranches = $allBarbershops->whereNotNull('parent_id')->count();
        $this->totalUnits = $allBarbershops->count();
        $this->totalBarbershops = $this->totalMatrizes;
        $this->activeBarbershops = $allBarbershops->filter(fn ($b) => $b->isLicenseActive() && ! $b->isInGracePeriod())->count();
        $this->graceBarbershops = $allBarbershops->filter(fn ($b) => $b->isInGracePeriod())->count();
        $this->suspendedBarbershops = $allBarbershops->filter(fn ($b) => $b->isSuspended() || ! $b->isLicenseActive())->count();
        $this->totalBarbers = Professional::count();
        $this->totalAppointments = Appointment::count();
        $this->totalGrossRevenue = (float) Appointment::where('status', 'completed')->sum('service_price');

        // Visão Financeira Enxuta (apenas matrizes reais, excluindo demo)
        $billableMatrizes = $allBarbershops->filter(
            fn (Barbershop $b): bool => $b->parent_id === null && ! $b->isDemo()
        );

        $this->mrrAmount = (float) $billableMatrizes
            ->filter(fn (Barbershop $b): bool => $b->license_status === 'active' && ! $b->isSuspended())
            ->sum(fn (Barbershop $b): float => (float) ($b->monthly_price ?? 0));

        $this->receivedThisMonth = (float) SaasPaymentReceipt::query()
            ->whereYear('received_on', now()->year)
            ->whereMonth('received_on', now()->month)
            ->sum('amount');

        $expiringSoon = $billableMatrizes->filter(
            fn (Barbershop $b): bool => ! $b->isSuspended()
                && $b->license_expires_at !== null
                && $b->license_expires_at->between(now()->startOfDay(), now()->addDays(7)->endOfDay())
        );

        $this->expiringSoonCount = $expiringSoon->count();
        $this->expiringSoonAmount = (float) $expiringSoon->sum(fn (Barbershop $b): float => (float) ($b->monthly_price ?? 0));

        // Radar de Conversão: Trials em acompanhamento
        $tenantService = app(TenantService::class);
        $isPgsql = DB::getDriverName() === 'pgsql';

        $this->stalledTrials = $billableMatrizes
            ->filter(fn (Barbershop $b): bool => $b->license_status === 'trial' && ! $b->isSuspended())
            ->take(8)
            ->map(function (Barbershop $b) use ($tenantService, $isPgsql): array {
                $servicesCount = 0;
                $professionalsCount = 0;
                $appointmentsCount = 0;

                try {
                    if ($isPgsql && filled($b->schema_name)) {
                        $tenantService->switchToTenant((string) $b->schema_name);
                    }

                    $servicesCount = Service::query()->where('barbershop_id', $b->id)->count();
                    $professionalsCount = Professional::query()->where('barbershop_id', $b->id)->count();
                    $appointmentsCount = Appointment::query()
                        ->where('barbershop_id', $b->id)
                        ->where('is_blocked_slot', false)
                        ->count();
                } catch (\Throwable) {
                    // Ignora falha pontual de schema em provisionamento
                } finally {
                    if ($isPgsql) {
                        $tenantService->switchToPublic();
                    }
                }

                $phoneDigits = preg_replace('/\D/', '', (string) ($b->whatsapp ?? '')) ?? '';
                if ($phoneDigits !== '' && strlen($phoneDigits) <= 11) {
                    $phoneDigits = '55'.$phoneDigits;
                }

                $waText = rawurlencode("Olá {$b->owner?->name}! Tudo bem? Vi que você criou o teste grátis da {$b->name} no AuroBarber. Posso te ajudar a configurar seus serviços e deixar o link pronto para receber agendamentos hoje?");
                $waUrl = $phoneDigits !== '' ? "https://wa.me/{$phoneDigits}?text={$waText}" : null;

                $daysSinceCreation = $b->created_at ? (int) $b->created_at->diffInDays(now()) : 0;
                $needsAttention = $appointmentsCount === 0 || $servicesCount === 0;

                return [
                    'id' => $b->id,
                    'name' => $b->name,
                    'slug' => $b->slug,
                    'owner_name' => $b->owner?->name ?? 'Sem proprietário',
                    'days_since_creation' => $daysSinceCreation,
                    'days_remaining' => $b->daysRemaining(),
                    'services_count' => $servicesCount,
                    'professionals_count' => $professionalsCount,
                    'appointments_count' => $appointmentsCount,
                    'needs_attention' => $needsAttention,
                    'wa_url' => $waUrl,
                    'sso_url' => route('tenant.sso.issue', ['barbershopId' => $b->id]),
                ];
            })
            ->values()
            ->all();

        // Radar de Conversão: Leads novos aguardando retorno
        $this->pendingLeads = LandingLead::query()
            ->where('status', 'novo')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (LandingLead $lead): array => [
                'id' => $lead->id,
                'name' => $lead->name,
                'barbershop_name' => $lead->barbershop_name,
                'phone' => $lead->phone,
                'city' => $lead->city ?: 'Cidade não informada',
                'selected_plan' => $lead->selected_plan ?: 'Sem plano',
                'age_label' => $lead->created_at?->diffForHumans() ?? 'agora',
                'is_overdue' => $lead->created_at !== null && $lead->created_at->lt(now()->subHours(2)),
                'wa_url' => $lead->getWhatsAppUrl(),
            ])
            ->all();

        $this->recentBarbershops = $allBarbershops
            ->take(15)
            ->map(fn (Barbershop $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'city' => $b->city ?? 'Não informada',
                'is_branch' => (bool) $b->parent_id,
                'parent_id' => $b->parent_id,
                'parent_name' => $b->parent?->name,
                'parent_slug' => $b->parent?->slug,
                'branches_count' => $b->branches->count(),
                'owner_name' => $b->owner?->name ?? 'Sem proprietário',
                'owner_email' => $b->owner?->email ?? '-',
                'created_at' => $b->created_at?->format('d/m/Y H:i') ?? '-',
                'is_active' => (bool) $b->is_active,
                'is_suspended' => $b->isSuspended(),
                'is_in_grace' => $b->isInGracePeriod(),
                'grace_days_remaining' => $b->graceDaysRemaining(),
                'days_remaining' => $b->daysRemaining(),
                'expires_at_formatted' => $b->license_expires_at?->format('d/m/Y') ?? 'Não definido',
                'monthly_price' => number_format((float) ($b->monthly_price ?? 120.00), 2, ',', '.'),
                'admin_url' => null,
            ])
            ->toArray();
    }

    public function markLeadInContact(int $leadId): void
    {
        abort_unless(auth()->user()?->role === 'master_admin', 403);

        $lead = LandingLead::query()->find($leadId);
        if (! $lead) {
            return;
        }

        $lead->update(['status' => 'em_contato']);
        $this->loadMetrics();

        Notification::make()
            ->title('Lead marcado como "Em Contato"!')
            ->success()
            ->send();
    }

    public function renew30(int $barbershopId): void
    {
        abort_unless(auth()->user()?->role === 'master_admin', 403);

        $b = Barbershop::find($barbershopId);
        if (! $b) {
            return;
        }

        $b->renew(30);
        $this->loadMetrics();

        Notification::make()
            ->title('Licença renovada por +30 dias!')
            ->body("A barbearia {$b->name} teve o vencimento estendido para {$b->license_expires_at->format('d/m/Y')}.")
            ->success()
            ->send();
    }

    public function toggleStatus(int $barbershopId): void
    {
        abort_unless(auth()->user()?->role === 'master_admin', 403);

        $b = Barbershop::find($barbershopId);
        if (! $b) {
            return;
        }

        if ($b->isSuspended()) {
            $b->activate();
            Notification::make()
                ->title('Barbearia reativada!')
                ->body("O acesso de {$b->name} foi restabelecido.")
                ->success()
                ->send();
        } else {
            $b->suspend('Suspensão manual por inadimplência via Painel SaaS');
            Notification::make()
                ->title('Barbearia suspensa!')
                ->body("O acesso de {$b->name} foi bloqueado imediatamente.")
                ->warning()
                ->send();
        }

        $this->loadMetrics();
    }
}
