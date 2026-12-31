<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Barbershop;
use App\Models\BarbershopModule;
use App\Models\SaasModule;
use App\Models\SecurityEvent;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class WhatsAppEntitlementService
{
    /**
     * Avalia de forma rigorosa (fail-closed) se a barbearia tem direito ativo ao módulo WhatsApp.
     *
     * @return array{
     *     allowed: bool,
     *     source: string,
     *     reason: string,
     *     expires_at: ?CarbonInterface,
     *     module_record: ?BarbershopModule
     * }
     */
    public function evaluate(Barbershop $barbershop): array
    {
        if ($barbershop->isDemo()) {
            return [
                'allowed' => false,
                'source' => 'demo_blocked',
                'reason' => 'Modo Demonstração: WhatsApp real desativado.',
                'expires_at' => null,
                'module_record' => null,
            ];
        }

        if (! (bool) $barbershop->is_active) {
            return [
                'allowed' => false,
                'source' => 'inactive_barbershop',
                'reason' => 'Barbearia inativa.',
                'expires_at' => null,
                'module_record' => null,
            ];
        }

        if ((bool) $barbershop->has_unrestricted_access) {
            return [
                'allowed' => true,
                'source' => 'unrestricted_access',
                'reason' => 'Acesso irrestrito liberado pela administração.',
                'expires_at' => null,
                'module_record' => null,
            ];
        }

        if (! $barbershop->isLicenseActive()) {
            return [
                'allowed' => false,
                'source' => 'license_inactive',
                'reason' => 'Licença da barbearia vencida ou suspensa.',
                'expires_at' => null,
                'module_record' => null,
            ];
        }

        $moduleRecord = $this->findModuleRecord($barbershop);

        if ($moduleRecord !== null && in_array($moduleRecord->status, [BarbershopModule::STATUS_REVOKED, BarbershopModule::STATUS_SUSPENDED], true)) {
            return [
                'allowed' => false,
                'source' => 'module_'.$moduleRecord->status,
                'reason' => 'Módulo WhatsApp revogado ou suspenso pela administração.',
                'expires_at' => $moduleRecord->expires_at,
                'module_record' => $moduleRecord,
            ];
        }

        if ($barbershop->saas_plan_id !== null) {
            $plan = $barbershop->relationLoaded('saasPlan')
                ? $barbershop->saasPlan
                : $barbershop->saasPlan()->first();

            if ($plan && (bool) $plan->is_active && (bool) $plan->whatsapp_enabled) {
                return [
                    'allowed' => true,
                    'source' => 'plan_included',
                    'reason' => 'Módulo WhatsApp incluso no plano atual.',
                    'expires_at' => $barbershop->license_expires_at,
                    'module_record' => $moduleRecord,
                ];
            }
        }

        if ($moduleRecord !== null && $moduleRecord->isCurrentlyActive()) {
            $moduleIsActive = $moduleRecord->module ? (bool) $moduleRecord->module->is_active : true;
            if ($moduleIsActive) {
                return [
                    'allowed' => true,
                    'source' => $moduleRecord->source,
                    'reason' => $moduleRecord->source === BarbershopModule::SOURCE_TRIAL
                        ? 'Liberado durante o período de teste grátis.'
                        : 'Módulo WhatsApp contratado à parte.',
                    'expires_at' => $moduleRecord->expires_at,
                    'module_record' => $moduleRecord,
                ];
            }
        }

        if ($barbershop->isOnTrial() && $moduleRecord === null) {
            return [
                'allowed' => true,
                'source' => BarbershopModule::SOURCE_TRIAL,
                'reason' => 'Liberado durante o período de teste grátis.',
                'expires_at' => $barbershop->license_expires_at,
                'module_record' => null,
            ];
        }

        return [
            'allowed' => false,
            'source' => 'not_entitled',
            'reason' => 'Módulo WhatsApp não incluso no plano atual e não contratado à parte.',
            'expires_at' => $moduleRecord?->expires_at,
            'module_record' => $moduleRecord,
        ];
    }

    public function canUse(Barbershop $barbershop): bool
    {
        return $this->evaluate($barbershop)['allowed'];
    }

    /**
     * Valida o entitlement diretamente pelo nome da instância Evolution API (barreira final anti-bypass).
     */
    public function canUseByInstanceName(string $instanceName, ?string $systemInstance = null): bool
    {
        $normalized = strtolower(trim($instanceName));
        if ($normalized === '') {
            return false;
        }

        if ($systemInstance !== null && $normalized === strtolower(trim($systemInstance))) {
            return true;
        }

        if ($normalized === strtolower(Barbershop::demoInstanceName())) {
            return false;
        }

        $barbershop = Barbershop::query()
            ->with('saasPlan')
            ->whereRaw('LOWER(whatsapp_instance_name) = ?', [$normalized])
            ->first();

        if (! $barbershop) {
            $prefix = preg_replace('/[^a-z0-9_]/', '', strtolower((string) config('services.evolution.instance_prefix', 'aurobarber'))) ?: 'aurobarber';
            $expectedPrefix = $prefix.'_';
            if (str_starts_with($normalized, $expectedPrefix)) {
                $slugCandidate = str_replace('_', '-', substr($normalized, strlen($expectedPrefix)));
                $barbershop = Barbershop::query()
                    ->with('saasPlan')
                    ->where('slug', $slugCandidate)
                    ->first();
            }
        }

        if (! $barbershop) {
            return false;
        }

        return $this->canUse($barbershop);
    }

    public function grantAddon(
        Barbershop $barbershop,
        ?CarbonInterface $expiresAt = null,
        string $source = BarbershopModule::SOURCE_ADDON_PAID,
        ?int $grantedByUserId = null,
        ?string $notes = null,
        ?float $priceSnapshot = null,
    ): BarbershopModule {
        $module = SaasModule::query()->firstOrCreate(
            ['code' => SaasModule::CODE_WHATSAPP],
            [
                'name' => 'Módulo WhatsApp & Automações',
                'description' => 'Conexão própria via QR Code e automações de WhatsApp.',
                'monthly_price' => 29.90,
                'is_active' => true,
            ]
        );

        return BarbershopModule::query()->updateOrCreate(
            [
                'barbershop_id' => $barbershop->id,
                'saas_module_id' => $module->id,
            ],
            [
                'status' => BarbershopModule::STATUS_ACTIVE,
                'source' => $source,
                'starts_at' => now(),
                'expires_at' => $expiresAt,
                'price_snapshot' => $priceSnapshot ?? (float) $module->monthly_price,
                'granted_by_user_id' => $grantedByUserId,
                'revoked_by_user_id' => null,
                'revoked_at' => null,
                'notes' => $notes,
            ]
        );
    }

    public function revokeAddon(
        Barbershop $barbershop,
        ?int $revokedByUserId = null,
        ?string $notes = null,
    ): ?BarbershopModule {
        $record = $this->findModuleRecord($barbershop);
        if (! $record) {
            return null;
        }

        $record->forceFill([
            'status' => BarbershopModule::STATUS_REVOKED,
            'revoked_by_user_id' => $revokedByUserId,
            'revoked_at' => now(),
            'notes' => $notes ?? $record->notes,
        ])->save();

        return $record;
    }

    public function findModuleRecord(Barbershop $barbershop): ?BarbershopModule
    {
        try {
            if (! Schema::hasTable('barbershop_modules') || ! Schema::hasTable('saas_modules')) {
                return null;
            }

            return BarbershopModule::query()
                ->with('module')
                ->where('barbershop_id', $barbershop->id)
                ->whereHas('module', fn ($q) => $q->where('code', SaasModule::CODE_WHATSAPP))
                ->first();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Marca módulos vencidos como expired e desconecta instâncias que perderam o direito de uso.
     *
     * @return array{expired_marked: int, disconnected: int}
     */
    public function syncExpiredModulesAndDisconnect(EvolutionApiService $evolution): array
    {
        $expiredMarked = 0;
        $disconnected = 0;

        if (Schema::hasTable('barbershop_modules')) {
            $expiredMarked = BarbershopModule::query()
                ->where('status', BarbershopModule::STATUS_ACTIVE)
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->update(['status' => BarbershopModule::STATUS_EXPIRED]);
        }

        $connectedBarbershops = Barbershop::query()
            ->with('saasPlan')
            ->where('whatsapp_status', 'open')
            ->whereNotNull('whatsapp_instance_name')
            ->get();

        foreach ($connectedBarbershops as $barbershop) {
            if ($this->canUse($barbershop)) {
                continue;
            }

            if ($evolution->isConfigured() && ! $barbershop->isDemo()) {
                $evolution->logoutInstance((string) $barbershop->whatsapp_instance_name);
            }

            $barbershop->forceFill([
                'whatsapp_status' => 'disconnected',
                'whatsapp_connected_at' => null,
            ])->saveQuietly();

            $disconnected++;
        }

        return [
            'expired_marked' => $expiredMarked,
            'disconnected' => $disconnected,
        ];
    }

    /**
     * Registra tentativa de uso/bypass sem entitlement válido para auditoria de segurança.
     *
     * @param  array<string, mixed>  $meta
     */
    public function recordBypassAttempt(string $context, ?Barbershop $barbershop = null, array $meta = []): void
    {
        Log::warning('WhatsApp module entitlement denied', array_merge([
            'context' => $context,
            'barbershop_id' => $barbershop?->id,
            'barbershop_slug' => $barbershop?->slug,
            'user_id' => auth()->id(),
            'ip' => request()?->ip(),
        ], $meta));

        try {
            if (Schema::hasTable('security_events')) {
                SecurityEvent::query()->create([
                    'tenant_schema' => $barbershop?->schema_name ?: 'public',
                    'event_type' => 'whatsapp_entitlement_bypass_attempt',
                    'severity' => 'warning',
                    'user_id' => auth()->id() ? (string) auth()->id() : null,
                    'ip_address' => request()?->ip(),
                    'metadata' => array_merge([
                        'context' => $context,
                        'barbershop_id' => $barbershop?->id,
                        'barbershop_slug' => $barbershop?->slug,
                        'user_agent' => substr((string) request()?->userAgent(), 0, 255),
                    ], $meta),
                ]);
            }
        } catch (Throwable) {
            // Não interrompe o fluxo em caso de falha ao gravar log de segurança
        }
    }
}
