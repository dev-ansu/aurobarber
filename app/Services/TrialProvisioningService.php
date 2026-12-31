<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Barbershop;
use App\Models\BarbershopModule;
use App\Models\Professional;
use App\Models\SaasPlan;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TrialProvisioningService
{
    public const RESERVED_SLUGS = [
        'admin',
        'api',
        'login',
        'auth',
        'saas',
        'storage',
        'up',
        'pwa',
        'livewire',
        'termos',
        'termos-de-uso',
        'privacidade',
        'politica-de-privacidade',
        'comecar',
        'cadastro',
        'teste-gratis',
        'demo',
        'avaliar',
        'landing',
    ];

    public function __construct(
        private readonly TenantService $tenantService,
    ) {}

    /**
     * Provisiona uma conta completa de teste grátis (usuário proprietário, barbearia em trial,
     * schema isolado em PostgreSQL, profissional inicial e 3 serviços padrão).
     *
     * @param  array{
     *     owner_name: string,
     *     owner_email: string,
     *     password?: string,
     *     password_hash?: string,
     *     barbershop_name: string,
     *     slug?: ?string,
     *     whatsapp?: ?string,
     *     city?: ?string
     * }  $data
     * @return array{user: User, barbershop: Barbershop}
     */
    public function provision(array $data): array
    {
        $trialDays = max(1, (int) config('services.saas_master.trial_days', 14));
        $slug = $this->resolveUniqueSlug($data['slug'] ?? $data['barbershop_name']);
        $selectedPlan = ! empty($data['saas_plan_id'])
            ? SaasPlan::query()->where('is_active', true)->find((int) $data['saas_plan_id'])
            : null;

        [$owner, $barbershop] = DB::transaction(function () use ($data, $slug, $trialDays, $selectedPlan): array {
            $passwordHash = ! empty($data['password_hash'])
                ? (string) $data['password_hash']
                : Hash::make((string) ($data['password'] ?? Str::random(24)));

            $owner = User::create([
                'name' => trim($data['owner_name']),
                'email' => strtolower(trim($data['owner_email'])),
                'phone' => isset($data['whatsapp']) ? trim((string) $data['whatsapp']) : null,
                'password' => $passwordHash,
                'role' => 'owner',
                'must_change_password' => false,
                'email_verified_at' => now(),
                'is_active' => true,
            ]);

            $barbershop = Barbershop::create([
                'owner_id' => $owner->id,
                'name' => trim($data['barbershop_name']),
                'slug' => $slug,
                'whatsapp' => isset($data['whatsapp']) ? trim((string) $data['whatsapp']) : null,
                'city' => isset($data['city']) ? trim((string) $data['city']) : null,
                'brand_color' => '#d97706',
                'is_active' => true,
                'license_status' => 'trial',
                'saas_plan_id' => $selectedPlan?->id,
                'license_expires_at' => now()->addDays($trialDays),
                'grace_period_days' => 3,
                'monthly_price' => $selectedPlan ? (float) $selectedPlan->monthly_price : 0.00,
                'max_units' => null,
                'loyalty_enabled' => true,
                'loyalty_target_cuts' => 10,
                'allow_client_self_service' => true,
                'client_cancel_min_hours' => 2,
                'opening_hours' => [
                    'days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
                    'start_time' => '09:00',
                    'end_time' => '19:00',
                    'slot_interval' => 30,
                ],
                'onboarding_completed_at' => null,
            ]);

            $owner->forceFill(['barbershop_id' => $barbershop->id])->saveQuietly();

            $barbershop->users()->syncWithoutDetaching([
                $owner->id => [
                    'role' => 'owner',
                    'is_primary' => true,
                ],
            ]);

            app(TenantRoleService::class)->assignRoleForBarbershop($owner, $barbershop, 'barbershop_owner');

            app(WhatsAppEntitlementService::class)->grantAddon(
                barbershop: $barbershop,
                expiresAt: $barbershop->license_expires_at,
                source: BarbershopModule::SOURCE_TRIAL,
                notes: 'Módulo WhatsApp liberado automaticamente durante o período de teste grátis.',
                priceSnapshot: 0.00,
            );

            return [$owner, $barbershop];
        });

        if (DB::connection()->getDriverName() === 'pgsql' && ! app()->runningUnitTests() && empty($barbershop->schema_name)) {
            $schemaName = $this->tenantService->createTenant($barbershop->slug);
            $barbershop->update(['schema_name' => $schemaName]);
            $this->tenantService->switchToTenant($schemaName);
        }

        try {
            $this->seedInitialCatalog($barbershop, $owner);
        } finally {
            $this->tenantService->switchToPublic();
        }

        return [
            'user' => $owner,
            'barbershop' => $barbershop->fresh(),
        ];
    }

    public function resolveUniqueSlug(string $raw): string
    {
        $base = Str::slug($raw);
        if ($base === '' || is_numeric($base) || in_array($base, self::RESERVED_SLUGS, true)) {
            $base = 'barbearia-'.Str::lower(Str::random(5));
        }

        $candidate = substr($base, 0, 60);
        $suffix = 2;

        while (
            in_array($candidate, self::RESERVED_SLUGS, true)
            || Barbershop::query()->where('slug', $candidate)->exists()
        ) {
            $candidate = substr($base, 0, 54).'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function seedInitialCatalog(Barbershop $barbershop, User $owner): void
    {
        Professional::firstOrCreate(
            ['barbershop_id' => $barbershop->id, 'name' => $owner->name],
            [
                'user_id' => $owner->id,
                'commission_rate' => 50.00,
                'is_active' => true,
                'work_start_time' => '09:00:00',
                'work_end_time' => '19:00:00',
                'display_order' => 1,
            ]
        );

        $defaults = [
            [
                'name' => 'Corte Masculino',
                'description' => 'Degradê, social ou navalhado com finalização.',
                'price' => 40.00,
                'duration_minutes' => 30,
                'display_order' => 1,
            ],
            [
                'name' => 'Barba Tradicional',
                'description' => 'Alinhamento com toalha quente, navalha e óleo pós-barba.',
                'price' => 30.00,
                'duration_minutes' => 30,
                'display_order' => 2,
            ],
            [
                'name' => 'Combo Corte + Barba',
                'description' => 'Experiência completa de corte e cuidados com a barba.',
                'price' => 65.00,
                'duration_minutes' => 60,
                'display_order' => 3,
            ],
        ];

        foreach ($defaults as $item) {
            Service::firstOrCreate(
                ['barbershop_id' => $barbershop->id, 'name' => $item['name']],
                [
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'duration_minutes' => $item['duration_minutes'],
                    'display_order' => $item['display_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
