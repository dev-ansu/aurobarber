<?php

namespace App\Models;

use App\Models\Concerns\UsesPublicSchema;
use App\Services\WhatsAppEntitlementService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barbershop extends Model
{
    use HasFactory, SoftDeletes;
    use UsesPublicSchema;

    protected $fillable = [
        'owner_id',
        'parent_id',
        'name',
        'slug',
        'schema_name',
        'custom_domain',
        'headline',
        'description',
        'logo_url',
        'banner_url',
        'phone',
        'whatsapp',
        'whatsapp_instance_name',
        'whatsapp_status',
        'whatsapp_connected_at',
        'whatsapp_send_confirmation',
        'whatsapp_send_reminder',
        'whatsapp_reminder_hours',
        'whatsapp_send_rating',
        'whatsapp_confirmation_template',
        'whatsapp_reminder_template',
        'whatsapp_rating_template',
        'allow_client_self_service',
        'client_cancel_min_hours',
        'onboarding_completed_at',
        'address',
        'latitude',
        'longitude',
        'city',
        'instagram',
        'brand_color',
        'opening_hours',
        'pix_key',
        'subscription_status',
        'subscription_plan',
        'mercadopago_preapproval_id',
        'is_active',
        'show_in_directory',
        'cached_rating_avg',
        'cached_rating_count',
        // AuroBarber product licensing
        'license_status',
        'saas_plan_id',
        'license_expires_at',
        'grace_period_days',
        'monthly_price',
        'license_notes',
        'suspended_at',
        'suspension_reason',
        'loyalty_enabled',
        'loyalty_target_cuts',
        'return_reminder_days',
        'max_units',
        'has_unrestricted_access',
        'max_professionals',
        'whatsapp_auto_birthday',
        'whatsapp_daily_owner_summary',
        'whatsapp_owner_summary_last_sent_date',
        'whatsapp_daily_finance_alert',
        'whatsapp_finance_alert_last_sent_date',
        'whatsapp_disconnected_alerted_at',
    ];

    protected $casts = [
        'opening_hours' => 'array',
        'is_active' => 'boolean',
        'show_in_directory' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'cached_rating_avg' => 'decimal:2',
        'cached_rating_count' => 'integer',
        'loyalty_enabled' => 'boolean',
        'loyalty_target_cuts' => 'integer',
        'return_reminder_days' => 'integer',
        'license_expires_at' => 'datetime',
        'suspended_at' => 'datetime',
        'grace_period_days' => 'integer',
        'monthly_price' => 'decimal:2',
        'max_units' => 'integer',
        'has_unrestricted_access' => 'boolean',
        'max_professionals' => 'integer',
        'whatsapp_connected_at' => 'datetime',
        'whatsapp_disconnected_alerted_at' => 'datetime',
        'whatsapp_send_confirmation' => 'boolean',
        'whatsapp_send_reminder' => 'boolean',
        'whatsapp_reminder_hours' => 'integer',
        'whatsapp_send_rating' => 'boolean',
        'whatsapp_auto_birthday' => 'boolean',
        'whatsapp_daily_owner_summary' => 'boolean',
        'whatsapp_owner_summary_last_sent_date' => 'date',
        'whatsapp_daily_finance_alert' => 'boolean',
        'whatsapp_finance_alert_last_sent_date' => 'date',
        'allow_client_self_service' => 'boolean',
        'client_cancel_min_hours' => 'integer',
        'onboarding_completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Barbershop $barbershop) {
            // Se a licença estiver ativa ou com data futura, garante que is_active seja true
            if ($barbershop->license_status === 'active' && ! (bool) $barbershop->is_active) {
                $barbershop->is_active = true;
                $barbershop->suspended_at = null;
                $barbershop->suspension_reason = null;
            }
        });
    }

    /**
     * Atualiza o cache leve de nota média e total de avaliações em public.barbershops
     * para consulta rápida no diretório público (/buscar).
     */
    public function refreshCachedRatings(): void
    {
        try {
            $stats = Appointment::query()
                ->where('barbershop_id', $this->id)
                ->where('is_blocked_slot', false)
                ->whereNotNull('rating')
                ->selectRaw('COUNT(*) as total, AVG(rating) as avg_rating')
                ->first();

            $count = (int) ($stats?->total ?? 0);
            $avg = $count > 0 ? round((float) $stats->avg_rating, 2) : null;

            $this->forceFill([
                'cached_rating_avg' => $avg,
                'cached_rating_count' => $count,
            ])->saveQuietly();
        } catch (\Throwable) {
            // Não interrompe o fluxo de avaliação caso colunas ainda não existam
        }
    }

    /**
     * Verifica se a barbearia está com a licença ativa e regular (ou em carência).
     */
    public function isLicenseActive(): bool
    {
        if (! (bool) $this->is_active) {
            return false;
        }

        if ($this->license_status === 'suspended' || $this->license_status === 'cancelled') {
            return false;
        }

        if ($this->license_expires_at === null) {
            return true;
        }

        $graceDays = $this->grace_period_days ?? 5;
        $deadlineWithGrace = $this->license_expires_at->copy()->addDays($graceDays)->endOfDay();

        return now()->lte($deadlineWithGrace);
    }

    /**
     * Verifica se a barbearia está no período de carência (vencida, mas dentro dos 5 dias de tolerância).
     */
    public function isInGracePeriod(): bool
    {
        if (! (bool) $this->is_active || $this->license_status === 'suspended') {
            return false;
        }

        if ($this->license_expires_at === null) {
            return false;
        }

        $graceDays = $this->grace_period_days ?? 5;
        $expiry = $this->license_expires_at->copy()->endOfDay();
        $deadlineWithGrace = $this->license_expires_at->copy()->addDays($graceDays)->endOfDay();

        return now()->gt($expiry) && now()->lte($deadlineWithGrace);
    }

    /**
     * Verifica se está explicitamente suspensa.
     */
    public function isSuspended(): bool
    {
        return ! (bool) $this->is_active || $this->license_status === 'suspended';
    }

    /**
     * Retorna a quantidade de dias restantes até o vencimento oficial (positivo = dias restantes, negativo = dias em atraso).
     */
    public function daysRemaining(): int
    {
        if (! $this->license_expires_at) {
            return 999;
        }

        return (int) now()->startOfDay()->diffInDays($this->license_expires_at->copy()->startOfDay(), false);
    }

    /**
     * Quantidade de dias restantes de carência antes do corte total.
     */
    public function graceDaysRemaining(): int
    {
        if (! $this->isInGracePeriod() || ! $this->license_expires_at) {
            return 0;
        }

        $graceDays = $this->grace_period_days ?? 5;
        $deadline = $this->license_expires_at->copy()->addDays($graceDays)->endOfDay();

        return (int) max(0, now()->diffInDays($deadline, false));
    }

    /**
     * Renova a licença por X dias (padrão: 30 dias).
     */
    public function renew(int $days = 30): void
    {
        $baseDate = ($this->license_expires_at && $this->license_expires_at->isFuture())
            ? $this->license_expires_at
            : now();

        $this->forceFill([
            'license_status' => 'active',
            'license_expires_at' => $baseDate->copy()->addDays($days),
            'is_active' => true,
            'suspended_at' => null,
            'suspension_reason' => null,
        ])->save();
    }

    /**
     * Suspende o acesso ao sistema da barbearia.
     */
    public function suspend(string $reason = 'Suspensão manual por pendência financeira'): void
    {
        $this->forceFill([
            'license_status' => 'suspended',
            'is_active' => false,
            'suspended_at' => now(),
            'suspension_reason' => $reason,
        ])->save();
    }

    /**
     * Reativa o acesso da barbearia.
     */
    public function activate(): void
    {
        $newExpiresAt = ($this->license_expires_at && $this->license_expires_at->isFuture())
            ? $this->license_expires_at
            : now()->addDays(30);

        $this->forceFill([
            'license_status' => 'active',
            'is_active' => true,
            'license_expires_at' => $newExpiresAt,
            'suspended_at' => null,
            'suspension_reason' => null,
        ])->save();
    }

    /**
     * Verifica se a licença já passou da data de vencimento oficial.
     */
    public function isLicenseExpired(): bool
    {
        if ($this->license_expires_at === null) {
            return false;
        }

        return now()->gt($this->license_expires_at->copy()->endOfDay());
    }

    /**
     * Retorna o valor de mensalidade efetivo da barbearia (preço customizado ou preço do plano).
     */
    public function effectiveMonthlyPrice(): float
    {
        // Filiais não pagam mensalidade individual — o faturamento é centralizado na Matriz
        if ($this->isBranch()) {
            return (float) ($this->monthly_price ?? 0.0);
        }

        if ((float) $this->monthly_price > 0) {
            return (float) $this->monthly_price;
        }

        if ($this->saasPlan && (float) $this->saasPlan->monthly_price > 0) {
            return (float) $this->saasPlan->monthly_price;
        }

        return 89.90;
    }

    /**
     * Informa se este registro é uma filial/unidade de outra barbearia.
     */
    public function isBranch(): bool
    {
        return ! is_null($this->parent_id);
    }

    /**
     * Alias semântico em português para isBranch().
     */
    public function isFilial(): bool
    {
        return $this->isBranch();
    }

    /**
     * Informa se este registro é uma barbearia matriz / autônoma.
     */
    public function isMatriz(): bool
    {
        return is_null($this->parent_id);
    }

    /**
     * Informa se a barbearia possui filiais cadastradas.
     */
    public function hasBranches(): bool
    {
        return $this->relationLoaded('branches')
            ? $this->branches->isNotEmpty()
            : $this->branches()->exists();
    }

    /**
     * Scope para filtrar apenas barbearias matrizes (independentes).
     */
    public function scopeMatrizes($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Scope para filtrar apenas filiais.
     */
    public function scopeOnlyBranches($query)
    {
        return $query->whereNotNull('parent_id');
    }

    /**
     * Scope para filtrar apenas filiais (alias em português).
     */
    public function scopeFiliais($query)
    {
        return $query->whereNotNull('parent_id');
    }

    /**
     * Retorna a quantidade de dias padrão para renovação desta barbearia.
     */
    public function effectiveRenewalDays(): int
    {
        $days = (int) ($this->saasPlan?->renewal_days ?? 30);

        return $days > 0 ? $days : 30;
    }

    /**
     * Retorna a barbearia matriz (ou ela mesma se já for a matriz).
     */
    public function getPrimaryShop(): self
    {
        if ($this->parent_id && $this->relationLoaded('parent') && $this->parent) {
            return $this->parent;
        }

        if ($this->parent_id) {
            return $this->parent()->first() ?? $this;
        }

        return $this;
    }

    /**
     * Informa se a barbearia possui acesso irrestrito (Cliente VIP / pioneiro, ex: Barbearia Marinho).
     */
    public function hasUnrestrictedAccess(): bool
    {
        if ((bool) $this->has_unrestricted_access) {
            return true;
        }

        if ($this->parent_id) {
            return $this->getPrimaryShop()->hasUnrestrictedAccess();
        }

        return false;
    }

    /**
     * Retorna a quantidade máxima de unidades permitidas para esta barbearia.
     * Retorna PHP_INT_MAX se possuir acesso irrestrito.
     */
    public function getAllowedUnits(): int
    {
        if ($this->hasUnrestrictedAccess()) {
            return PHP_INT_MAX;
        }

        $primary = $this->getPrimaryShop();

        // 1. Override manual definido diretamente na barbearia
        if ($primary->max_units !== null && (int) $primary->max_units > 0) {
            return (int) $primary->max_units;
        }

        // 2. Cota definida pelo plano contratado
        if ($primary->saasPlan && $primary->saasPlan->max_units !== null && (int) $primary->saasPlan->max_units > 0) {
            return (int) $primary->saasPlan->max_units;
        }

        return 1;
    }

    /**
     * Retorna a quantidade atual de unidades vinculadas à matriz (matriz + filiais).
     */
    public function getCurrentUnitsCount(): int
    {
        $primary = $this->getPrimaryShop();

        return 1 + $primary->branches()->count();
    }

    /**
     * Informa se a barbearia pode adicionar uma nova filial/unidade.
     */
    public function canAddBranch(): bool
    {
        if ($this->hasUnrestrictedAccess()) {
            return true;
        }

        $primary = $this->getPrimaryShop();

        return $primary->getCurrentUnitsCount() < $primary->getAllowedUnits();
    }

    /**
     * Retorna a quantidade restante de unidades que ainda podem ser cadastradas.
     */
    public function getRemainingUnits(): int
    {
        if ($this->hasUnrestrictedAccess()) {
            return 9999;
        }

        $primary = $this->getPrimaryShop();

        return max(0, $primary->getAllowedUnits() - $primary->getCurrentUnitsCount());
    }

    /**
     * Quantidade máxima permitida de profissionais ativos (null = ilimitado).
     */
    public function getAllowedProfessionals(): ?int
    {
        if ($this->hasUnrestrictedAccess()) {
            return null;
        }

        if ($this->max_professionals !== null) {
            return (int) $this->max_professionals;
        }

        $plan = $this->relationLoaded('saasPlan') ? $this->saasPlan : $this->saasPlan()->first();
        if ($plan && $plan->max_professionals !== null) {
            return (int) $plan->max_professionals;
        }

        return null;
    }

    /**
     * Informa se a barbearia pode cadastrar mais um profissional.
     */
    public function canAddProfessional(): bool
    {
        if ($this->hasUnrestrictedAccess()) {
            return true;
        }

        $allowed = $this->getAllowedProfessionals();
        if ($allowed === null) {
            return true;
        }

        return $this->professionals()->count() < $allowed;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function saasPlan(): BelongsTo
    {
        return $this->belongsTo(SaasPlan::class, 'saas_plan_id');
    }

    public function paymentSubmissions(): HasMany
    {
        return $this->hasMany(SaasPaymentSubmission::class, 'barbershop_id');
    }

    public function paymentReceipts(): HasMany
    {
        return $this->hasMany(SaasPaymentReceipt::class, 'barbershop_id');
    }

    public function planChangeRequests(): HasMany
    {
        return $this->hasMany(SaasPlanChangeRequest::class, 'barbershop_id');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(BarbershopModule::class, 'barbershop_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class, 'parent_id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Barbershop::class, 'parent_id');
    }

    public function users(): BelongsToMany
    {
        $pivot = config('database.default') === 'pgsql' ? 'public.barbershop_user' : 'barbershop_user';

        return $this->belongsToMany(User::class, $pivot)
            ->withPivot('role', 'is_primary')
            ->withTimestamps();
    }

    public function professionals(): HasMany
    {
        return $this->hasMany(Professional::class)->orderBy('display_order');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->orderBy('display_order');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function cashMovements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    public function payables(): HasMany
    {
        return $this->hasMany(Payable::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class)->orderBy('name');
    }

    public function clients(): HasMany
    {
        return $this->hasMany(BarbershopClient::class)->orderByDesc('last_visit_at');
    }

    public function clubPlans(): HasMany
    {
        return $this->hasMany(ClubPlan::class)->orderBy('name');
    }

    public function clientSubscriptions(): HasMany
    {
        return $this->hasMany(ClientSubscription::class)->orderByDesc('expires_at');
    }

    public function getFormattedWhatsappAttribute(): ?string
    {
        if (! $this->whatsapp) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $this->whatsapp);

        return str_starts_with($digits, '55') ? $digits : '55'.$digits;
    }

    public function whatsappInstanceName(): string
    {
        if (! empty($this->whatsapp_instance_name)) {
            return $this->whatsapp_instance_name;
        }

        $prefix = preg_replace('/[^a-z0-9_]/', '', strtolower((string) config('services.evolution.instance_prefix', 'aurobarber'))) ?: 'aurobarber';
        $slugPart = preg_replace('/[^a-z0-9_]/', '_', strtolower((string) $this->slug));
        $slugPart = trim((string) preg_replace('/_+/', '_', (string) $slugPart), '_');

        return substr("{$prefix}_{$slugPart}", 0, 60);
    }

    public function canUseClubFeature(): bool
    {
        if ((bool) $this->has_unrestricted_access) {
            return true;
        }

        if ($this->saas_plan_id === null) {
            return true;
        }

        $plan = $this->relationLoaded('saasPlan') ? $this->saasPlan : $this->saasPlan()->first();

        return ! $plan || $plan->slug !== 'solo';
    }

    public function isDemo(): bool
    {
        $demoSlug = strtolower(trim((string) config('demo.slug', 'demo')));

        return $demoSlug !== '' && strtolower(trim((string) $this->slug)) === $demoSlug;
    }

    public static function demoInstanceName(): string
    {
        $prefix = preg_replace('/[^a-z0-9_]/', '', strtolower((string) config('services.evolution.instance_prefix', 'aurobarber'))) ?: 'aurobarber';
        $demoSlug = preg_replace('/[^a-z0-9_]/', '_', strtolower((string) config('demo.slug', 'demo')));
        $demoSlug = trim((string) preg_replace('/_+/', '_', (string) $demoSlug), '_') ?: 'demo';

        return substr("{$prefix}_{$demoSlug}", 0, 60);
    }

    public function canSendRealWhatsApp(): bool
    {
        return $this->canUseWhatsAppAutomation();
    }

    public function canUseWhatsAppAutomation(): bool
    {
        return app(WhatsAppEntitlementService::class)->canUse($this);
    }

    /**
     * @return array{
     *     allowed: bool,
     *     source: string,
     *     reason: string,
     *     expires_at: ?CarbonInterface,
     *     module_record: ?BarbershopModule
     * }
     */
    public function whatsappEntitlement(): array
    {
        return app(WhatsAppEntitlementService::class)->evaluate($this);
    }

    public function isWhatsAppConnected(): bool
    {
        return $this->whatsapp_status === 'open' && ! empty($this->whatsapp_instance_name);
    }

    public function isOnTrial(): bool
    {
        return $this->license_status === 'trial';
    }

    public function needsOnboarding(): bool
    {
        return $this->onboarding_completed_at === null;
    }

    public static function defaultConfirmationTemplate(): string
    {
        return "Olá, {cliente}! Seu horário na *{barbearia}* está confirmado! 💈\n\n"
            ."✂️ *Serviço:* {servico}\n"
            ."👤 *Profissional:* {profissional}\n"
            ."📅 *Data:* {data} às *{hora}*\n\n"
            ."Precisa reagendar ou cancelar? Acesse:\n{link}";
    }

    public static function defaultReminderTemplate(): string
    {
        return "Olá, {cliente}! Passando para lembrar do seu horário hoje na *{barbearia}*! ⏰\n\n"
            ."✂️ *Serviço:* {servico}\n"
            ."👤 *Profissional:* {profissional}\n"
            ."📅 *Horário:* {data} às *{hora}*\n\n"
            ."Se precisar remarcar ou cancelar:\n{link}";
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class, 'barbershop_id');
    }

    /**
     * Retorna a URL pública canônica da barbearia (domínio próprio → subdomínio → path /{slug}).
     */
    public function publicUrl(string $path = ''): string
    {
        $normalizedPath = $path !== '' ? '/'.ltrim($path, '/') : '';
        $scheme = parse_url((string) config('app.url', 'https://aurobarber.com.br'), PHP_URL_SCHEME) ?: 'https';

        if (! empty($this->custom_domain)) {
            return $scheme.'://'.strtolower(trim((string) $this->custom_domain)).$normalizedPath;
        }

        $rootDomain = strtolower(trim((string) config('app.saas_domain', 'aurobarber.com.br')));
        if (config('app.tenant_subdomains_enabled') && $rootDomain !== '' && ! empty($this->slug)) {
            return $scheme.'://'.$this->slug.'.'.$rootDomain.$normalizedPath;
        }

        return url('/'.$this->slug.$normalizedPath);
    }

    /**
     * Retorna a URL pública sem protocolo para exibição amigável na interface (ex: marinho.aurobarber.com.br).
     */
    public function publicDisplayUrl(string $path = ''): string
    {
        return (string) preg_replace('#^https?://#i', '', $this->publicUrl($path));
    }

    /**
     * Retorna a URL canônica do painel administrativo desta unidade (/{id}),
     * respeitando subdomínio da barbearia quando TENANT_SUBDOMAINS_ENABLED=true.
     */
    public function panelUrl(string $path = ''): string
    {
        $normalizedPath = $path !== '' ? '/'.ltrim($path, '/') : '';
        $panelPath = '/'.$this->getKey().$normalizedPath;
        $scheme = parse_url((string) config('app.url', 'https://aurobarber.com.br'), PHP_URL_SCHEME) ?: 'https';

        if (! empty($this->custom_domain)) {
            return $scheme.'://'.strtolower(trim((string) $this->custom_domain)).$panelPath;
        }

        $rootDomain = strtolower(trim((string) config('app.saas_domain', 'aurobarber.com.br')));
        if (config('app.tenant_subdomains_enabled') && $rootDomain !== '' && ! empty($this->slug)) {
            return $scheme.'://'.$this->slug.'.'.$rootDomain.$panelPath;
        }

        return url($panelPath);
    }

    /**
     * Retorna a URL de login amigável desta unidade (ex: https://marinho.aurobarber.com.br/login).
     */
    public function loginUrl(): string
    {
        if (! empty($this->custom_domain) || (config('app.tenant_subdomains_enabled') && ! empty($this->slug))) {
            return $this->publicUrl('/login');
        }

        return url('/login');
    }

    /**
     * Prefixo visual para o campo Slug nos formulários Filament.
     */
    public static function publicSlugPrefix(): string
    {
        if (config('app.tenant_subdomains_enabled')) {
            return 'https://';
        }

        $appHost = strtolower((string) parse_url((string) config('app.url', ''), PHP_URL_HOST));
        $fallbackHost = strtolower(trim((string) config('app.saas_domain', 'aurobarber.com.br')));

        return ($appHost !== '' && $appHost !== 'localhost' ? $appHost : $fallbackHost).'/';
    }

    /**
     * Sufixo visual para o campo Slug nos formulários Filament (ex: .aurobarber.com.br quando subdomínios ativos).
     */
    public static function publicSlugSuffix(): ?string
    {
        if (! config('app.tenant_subdomains_enabled')) {
            return null;
        }

        $rootDomain = strtolower(trim((string) config('app.saas_domain', 'aurobarber.com.br')));

        return $rootDomain !== '' ? '.'.$rootDomain : null;
    }

    public static function defaultRatingTemplate(): string
    {
        return "Obrigado pela visita na *{barbearia}*, {cliente}! 🙌\n\n"
            ."Como foi seu atendimento com *{profissional}*? Sua avaliação leva menos de 10 segundos:\n{link_avaliacao}";
    }
}
