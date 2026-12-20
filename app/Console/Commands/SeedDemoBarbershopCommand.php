<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\CashMovement;
use App\Models\ClientSubscription;
use App\Models\ClubPlan;
use App\Models\CommissionPayout;
use App\Models\FinancialType;
use App\Models\Payable;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Services\TenantRoleService;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class SeedDemoBarbershopCommand extends Command
{
    protected $signature = 'aurobarber:seed-demo-barbershop
                            {--reset : Limpa todos os dados da demonstração e recria usuários, serviços, clientes, clube e agenda padrão}';

    protected $description = 'Cria, atualiza ou reseta completamente o Ambiente de Demonstração (/demo e /demo/painel)';

    public function handle(TenantService $tenantService, TenantRoleService $tenantRoleService): int
    {
        $slug = strtolower(trim((string) config('demo.slug', 'demo'))) ?: 'demo';
        $isReset = (bool) $this->option('reset');

        $defaultShopAttributes = [
            'name' => 'Barbearia AuroBarber Demo',
            'slug' => $slug,
            'headline' => 'Experimente como seu cliente agenda em menos de 30 segundos',
            'description' => 'Barbearia modelo para demonstração interativa do AuroBarber — agendamento online sem senha, WhatsApp automático e Clube de Assinatura.',
            'city' => 'Fortaleza / CE',
            'address' => 'Av. Beira Mar, 1500 — Meireles',
            'instagram' => '@aurobarber.demo',
            'brand_color' => '#d97706',
            'is_active' => true,
            'license_status' => 'active',
            'has_unrestricted_access' => true,
            'loyalty_enabled' => true,
            'loyalty_target_cuts' => 10,
            'return_reminder_days' => 25,
            'allow_client_self_service' => true,
            'client_cancel_min_hours' => 2,
            'whatsapp_status' => 'disconnected',
            'whatsapp_instance_name' => null,
            'whatsapp_connected_at' => null,
            'whatsapp_send_confirmation' => true,
            'whatsapp_send_reminder' => true,
            'whatsapp_reminder_hours' => 2,
            'whatsapp_send_rating' => true,
            'whatsapp_auto_birthday' => false,
            'whatsapp_daily_owner_summary' => false,
            'logo_url' => null,
            'banner_url' => null,
            'onboarding_completed_at' => now(),
            'opening_hours' => [
                'days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
                'start_time' => '08:00',
                'end_time' => '21:00',
                'slot_interval' => 30,
            ],
        ];

        $barbershop = Barbershop::withTrashed()->where('slug', $slug)->first();

        if ($barbershop && $barbershop->trashed()) {
            $barbershop->restore();
        }

        if (! $barbershop) {
            $barbershop = Barbershop::create($defaultShopAttributes);
        } elseif ($isReset) {
            $barbershop->forceFill($defaultShopAttributes)->save();
        } else {
            $barbershop->forceFill([
                'is_active' => true,
                'license_status' => 'active',
                'has_unrestricted_access' => true,
                'whatsapp_status' => 'disconnected',
                'whatsapp_instance_name' => null,
                'whatsapp_connected_at' => null,
                'onboarding_completed_at' => $barbershop->onboarding_completed_at ?? now(),
                'opening_hours' => $defaultShopAttributes['opening_hours'],
            ])->save();
        }

        // 1. Provisionar / restaurar usuários padrão da demonstração (Proprietário + Barbeiro)
        [$ownerUser, $barberUser] = $this->syncDemoUsers($barbershop, $tenantRoleService, $isReset);

        // 2. Garantir schema isolado em PostgreSQL
        if (DB::connection()->getDriverName() === 'pgsql' && ! app()->runningUnitTests() && empty($barbershop->schema_name)) {
            $schemaName = $tenantService->createTenant($barbershop->slug);
            $barbershop->update(['schema_name' => $schemaName]);
            $tenantService->switchToTenant($schemaName);
        } elseif (! empty($barbershop->schema_name)) {
            $tenantService->switchToTenant($barbershop->schema_name);
        }

        try {
            if ($isReset) {
                $this->purgeTenantData($barbershop);
            }

            $professionals = $this->seedProfessionals($barbershop, $barberUser);
            $services = $this->seedServices($barbershop);
            $this->seedProducts($barbershop);
            $this->seedFinancialTypes($barbershop);
            $clients = $this->seedClients($barbershop);
            $this->seedClubPlansAndSubscriptions($barbershop, $services, $clients);

            if ($isReset || Appointment::query()->where('barbershop_id', $barbershop->id)->doesntExist()) {
                $this->seedSampleAgendaAndCash($barbershop, $ownerUser, $professionals, $services, $clients);
            }
        } finally {
            $tenantService->switchToPublic();
        }

        $this->info('Barbearia Demo pronta em: '.url('/'.$barbershop->slug));
        $this->info('Entrada Auto-Login Demo: '.url('/demo/painel'));
        $this->info('Link Assinado (Proprietário): '.URL::signedRoute('demo.signed-login', ['perfil' => 'owner']));

        return self::SUCCESS;
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function syncDemoUsers(Barbershop $barbershop, TenantRoleService $tenantRoleService, bool $isReset): array
    {
        $ownerEmail = strtolower(trim((string) config('demo.owner_email', 'demo@aurobarber.com.br')));
        $ownerPassword = (string) config('demo.owner_password', 'Demo@1234');
        $barberEmail = strtolower(trim((string) config('demo.barber_email', 'barbeiro@aurobarber.com.br')));
        $barberPassword = (string) config('demo.barber_password', 'Demo@1234');

        $ownerUser = User::query()->whereRaw('LOWER(email) = ?', [$ownerEmail])->first();
        $ownerPayload = [
            'name' => 'Carlos Demo (Proprietário)',
            'email' => $ownerEmail,
            'phone' => '85999990000',
            'role' => 'owner',
            'barbershop_id' => $barbershop->id,
            'is_active' => true,
            'must_change_password' => false,
            'app_authentication_secret' => null,
            'app_authentication_recovery_codes' => null,
            'has_email_authentication' => false,
        ];

        if (! $ownerUser) {
            $ownerUser = User::query()->create(array_merge($ownerPayload, [
                'password' => Hash::make($ownerPassword),
                'email_verified_at' => now(),
            ]));
        } else {
            if ($isReset) {
                $ownerPayload['password'] = Hash::make($ownerPassword);
            }
            $ownerUser->forceFill($ownerPayload)->save();
        }

        $barberUser = User::query()->whereRaw('LOWER(email) = ?', [$barberEmail])->first();
        $barberPayload = [
            'name' => 'Lucas Fade (Barbeiro)',
            'email' => $barberEmail,
            'phone' => '85999990010',
            'role' => 'barber',
            'barbershop_id' => $barbershop->id,
            'is_active' => true,
            'must_change_password' => false,
            'app_authentication_secret' => null,
            'app_authentication_recovery_codes' => null,
            'has_email_authentication' => false,
        ];

        if (! $barberUser) {
            $barberUser = User::query()->create(array_merge($barberPayload, [
                'password' => Hash::make($barberPassword),
                'email_verified_at' => now(),
            ]));
        } else {
            if ($isReset) {
                $barberPayload['password'] = Hash::make($barberPassword);
            }
            $barberUser->forceFill($barberPayload)->save();
        }

        if ((int) $barbershop->owner_id !== (int) $ownerUser->id) {
            $barbershop->forceFill(['owner_id' => $ownerUser->id])->save();
        }

        // Garante que contas demo nunca fiquem vinculadas a nenhuma outra barbearia
        $ownerUser->barbershops()->sync([
            $barbershop->id => ['role' => 'owner', 'is_primary' => true],
        ]);
        $barberUser->barbershops()->sync([
            $barbershop->id => ['role' => 'barber', 'is_primary' => false],
        ]);

        if ($isReset) {
            $protectedIds = [$ownerUser->id, $barberUser->id];
            $extraUsers = $barbershop->users()
                ->whereNotIn('users.id', $protectedIds)
                ->where('users.role', '!=', 'master_admin')
                ->get();

            foreach ($extraUsers as $extraUser) {
                $barbershop->users()->detach($extraUser->id);

                $hasOtherShops = $extraUser->barbershops()->where('barbershops.id', '!=', $barbershop->id)->exists()
                    || $extraUser->ownedBarbershops()->where('id', '!=', $barbershop->id)->exists();

                if (! $hasOtherShops && (int) $extraUser->barbershop_id === (int) $barbershop->id) {
                    $extraUser->delete();
                }
            }
        }

        $tenantRoleService->ensureDefaultRoles($barbershop);
        $tenantRoleService->assignRoleForBarbershop($ownerUser, $barbershop, 'barbershop_owner');
        $tenantRoleService->assignRoleForBarbershop($barberUser, $barbershop, 'barber');

        return [$ownerUser, $barberUser];
    }

    private function purgeTenantData(Barbershop $barbershop): void
    {
        $appointmentIds = Appointment::query()
            ->where('barbershop_id', $barbershop->id)
            ->pluck('id');

        if ($appointmentIds->isNotEmpty()) {
            DB::table('appointment_services')->whereIn('appointment_id', $appointmentIds)->delete();
        }

        Appointment::query()->where('barbershop_id', $barbershop->id)->delete();
        ProductSale::query()->where('barbershop_id', $barbershop->id)->delete();
        CashMovement::query()->where('barbershop_id', $barbershop->id)->delete();
        CommissionPayout::query()->where('barbershop_id', $barbershop->id)->delete();
        Payable::query()->where('barbershop_id', $barbershop->id)->delete();
        ClientSubscription::query()->where('barbershop_id', $barbershop->id)->delete();
        ClubPlan::query()->where('barbershop_id', $barbershop->id)->delete();
        BarbershopClient::query()->where('barbershop_id', $barbershop->id)->delete();
        Product::query()->where('barbershop_id', $barbershop->id)->delete();
        Service::query()->where('barbershop_id', $barbershop->id)->delete();
        Professional::query()->where('barbershop_id', $barbershop->id)->delete();
        FinancialType::query()->where('barbershop_id', $barbershop->id)->delete();
    }

    /**
     * @return array<int, Professional>
     */
    private function seedProfessionals(Barbershop $barbershop, User $barberUser): array
    {
        $barbers = [
            ['name' => 'Lucas Fade', 'commission_rate' => 50, 'display_order' => 1, 'user_id' => $barberUser->id],
            ['name' => 'Rafael Navalha', 'commission_rate' => 50, 'display_order' => 2, 'user_id' => null],
            ['name' => 'Bruno Clássico', 'commission_rate' => 45, 'display_order' => 3, 'user_id' => null],
        ];

        $result = [];
        foreach ($barbers as $b) {
            $prof = Professional::firstOrCreate(
                ['barbershop_id' => $barbershop->id, 'name' => $b['name']],
                [
                    'user_id' => $b['user_id'],
                    'commission_rate' => $b['commission_rate'],
                    'display_order' => $b['display_order'],
                    'is_active' => true,
                    'work_start_time' => '08:00:00',
                    'work_end_time' => '21:00:00',
                ]
            );

            if ($b['user_id'] !== null && (int) $prof->user_id !== (int) $b['user_id']) {
                $prof->forceFill(['user_id' => $b['user_id']])->save();
            }

            $result[] = $prof;
        }

        return $result;
    }

    /**
     * @return array<int, Service>
     */
    private function seedServices(Barbershop $barbershop): array
    {
        $services = [
            [
                'name' => 'Corte Degradê / Social',
                'description' => 'Corte personalizado com acabamento na navalha e lavagem.',
                'price' => 45.00,
                'duration_minutes' => 30,
                'display_order' => 1,
            ],
            [
                'name' => 'Barba Terapia (Toalha Quente)',
                'description' => 'Modelagem completa com toalha quente, óleo e pós-barba.',
                'price' => 35.00,
                'duration_minutes' => 30,
                'display_order' => 2,
            ],
            [
                'name' => 'Combo Corte + Barba',
                'description' => 'O combo mais pedido da barbearia com desconto especial.',
                'price' => 70.00,
                'duration_minutes' => 60,
                'display_order' => 3,
            ],
            [
                'name' => 'Sobrancelha na Navalha',
                'description' => 'Alinhamento limpo e natural.',
                'price' => 15.00,
                'duration_minutes' => 15,
                'display_order' => 4,
            ],
            [
                'name' => 'Acabamento / Pezinho',
                'description' => 'Manutenção rápida de contorno e nuca.',
                'price' => 20.00,
                'duration_minutes' => 15,
                'display_order' => 5,
            ],
            [
                'name' => 'Hidratação & Selagem Capilar',
                'description' => 'Tratamento nutritivo para maciez, brilho e redução de volume.',
                'price' => 65.00,
                'duration_minutes' => 45,
                'display_order' => 6,
            ],
        ];

        $result = [];
        foreach ($services as $s) {
            $result[] = Service::firstOrCreate(
                ['barbershop_id' => $barbershop->id, 'name' => $s['name']],
                [
                    'description' => $s['description'],
                    'price' => $s['price'],
                    'duration_minutes' => $s['duration_minutes'],
                    'display_order' => $s['display_order'],
                    'is_active' => true,
                ]
            );
        }

        return $result;
    }

    private function seedProducts(Barbershop $barbershop): void
    {
        $products = [
            ['name' => 'Pomada Modeladora Matte 120g', 'category' => 'Finalizadores', 'price' => 45.00, 'cost_price' => 18.00, 'stock_quantity' => 18, 'min_stock_alert' => 5, 'commission_rate' => 10],
            ['name' => 'Óleo para Barba Premium 30ml', 'category' => 'Barba', 'price' => 39.90, 'cost_price' => 15.00, 'stock_quantity' => 14, 'min_stock_alert' => 4, 'commission_rate' => 10],
            ['name' => 'Balm Hidratante Pós-Barba', 'category' => 'Barba', 'price' => 42.00, 'cost_price' => 16.50, 'stock_quantity' => 10, 'min_stock_alert' => 3, 'commission_rate' => 10],
            ['name' => 'Shampoo Refrescante Mentolado', 'category' => 'Cabelo', 'price' => 36.00, 'cost_price' => 14.00, 'stock_quantity' => 12, 'min_stock_alert' => 4, 'commission_rate' => 10],
        ];

        foreach ($products as $p) {
            Product::firstOrCreate(
                ['barbershop_id' => $barbershop->id, 'name' => $p['name']],
                array_merge($p, ['is_active' => true])
            );
        }
    }

    private function seedFinancialTypes(Barbershop $barbershop): void
    {
        if (FinancialType::query()->where('barbershop_id', $barbershop->id)->exists()) {
            return;
        }

        $defaults = [
            ['name' => 'Serviços de Barbearia', 'type' => 'inflow'],
            ['name' => 'Venda de Produtos (PDV)', 'type' => 'inflow'],
            ['name' => 'Clube de Assinatura', 'type' => 'inflow'],
            ['name' => 'Aluguel e Contas Fixas', 'type' => 'outflow'],
            ['name' => 'Reposição de Estoque', 'type' => 'outflow'],
            ['name' => 'Comissões da Equipe', 'type' => 'outflow'],
        ];

        foreach ($defaults as $item) {
            FinancialType::firstOrCreate(
                ['barbershop_id' => $barbershop->id, 'name' => $item['name']],
                ['type' => $item['type'], 'is_active' => true]
            );
        }
    }

    /**
     * @return array<int, BarbershopClient>
     */
    private function seedClients(Barbershop $barbershop): array
    {
        $clients = [
            [
                'name' => 'João Pedro Silva',
                'phone' => '85999990001',
                'birth_date' => now()->subYears(29)->toDateString(), // Aniversariante hoje!
                'loyalty_stamps' => 7,
                'total_visits' => 7,
                'total_spent' => 420.00,
                'last_visit_at' => now()->subDays(5),
            ],
            [
                'name' => 'Matheus Oliveira',
                'phone' => '85999990002',
                'birth_date' => now()->subYears(32)->addDays(2)->toDateString(),
                'loyalty_stamps' => 4,
                'total_visits' => 4,
                'total_spent' => 280.00,
                'last_visit_at' => now()->subDays(3),
            ],
            [
                'name' => 'Gabriel Ferreira',
                'phone' => '85999990003',
                'birth_date' => '1995-08-14',
                'loyalty_stamps' => 9,
                'total_visits' => 9,
                'total_spent' => 540.00,
                'last_visit_at' => now()->subDays(38), // Sumido para tela de Retenção
            ],
            [
                'name' => 'Diego Costa',
                'phone' => '85999990004',
                'birth_date' => '1991-03-22',
                'loyalty_stamps' => 3,
                'total_visits' => 3,
                'total_spent' => 195.00,
                'last_visit_at' => now()->subDays(44), // Sumido para tela de Retenção
            ],
            [
                'name' => 'Felipe Almeida',
                'phone' => '85999990005',
                'birth_date' => '1998-11-05',
                'loyalty_stamps' => 5,
                'total_visits' => 5,
                'total_spent' => 350.00,
                'last_visit_at' => now()->subDays(12),
            ],
            [
                'name' => 'Thiago Rocha',
                'phone' => '85999990006',
                'birth_date' => '1989-06-19',
                'loyalty_stamps' => 2,
                'total_visits' => 2,
                'total_spent' => 115.00,
                'last_visit_at' => now()->subDays(8),
            ],
        ];

        $result = [];
        foreach ($clients as $c) {
            $existing = BarbershopClient::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('name', $c['name'])
                ->first();

            $result[] = $existing ?: BarbershopClient::create(array_merge($c, [
                'barbershop_id' => $barbershop->id,
            ]));
        }

        return $result;
    }

    /**
     * @param  array<int, Service>  $services
     * @param  array<int, BarbershopClient>  $clients
     */
    private function seedClubPlansAndSubscriptions(Barbershop $barbershop, array $services, array $clients): void
    {
        if (empty($services)) {
            return;
        }

        $corteId = $services[0]->id;
        $barbaId = $services[1]->id ?? $corteId;
        $comboId = $services[2]->id ?? $corteId;

        $planCorte = ClubPlan::firstOrCreate(
            ['barbershop_id' => $barbershop->id, 'name' => 'Clube Corte Ilimitado'],
            [
                'description' => 'Corte quantas vezes quiser no mês com agendamento prioritário.',
                'monthly_price' => 119.90,
                'billing_cycle_days' => 30,
                'monthly_limit' => null,
                'included_service_ids' => [$corteId],
                'commission_service_value' => 35.00,
                'is_active' => true,
            ]
        );

        $planVip = ClubPlan::firstOrCreate(
            ['barbershop_id' => $barbershop->id, 'name' => 'Clube VIP Corte + Barba'],
            [
                'description' => 'Corte + Barba terapia ilimitados durante o mês inteiro.',
                'monthly_price' => 189.90,
                'billing_cycle_days' => 30,
                'monthly_limit' => null,
                'included_service_ids' => [$corteId, $barbaId, $comboId],
                'commission_service_value' => 55.00,
                'is_active' => true,
            ]
        );

        if (isset($clients[0])) {
            ClientSubscription::firstOrCreate(
                [
                    'barbershop_id' => $barbershop->id,
                    'barbershop_client_id' => $clients[0]->id,
                    'club_plan_id' => $planVip->id,
                ],
                [
                    'status' => 'active',
                    'started_at' => now()->subDays(10)->toDateString(),
                    'expires_at' => now()->addDays(20)->toDateString(),
                    'last_paid_at' => now()->subDays(10),
                    'payment_method' => 'pix',
                ]
            );
        }

        if (isset($clients[1])) {
            ClientSubscription::firstOrCreate(
                [
                    'barbershop_id' => $barbershop->id,
                    'barbershop_client_id' => $clients[1]->id,
                    'club_plan_id' => $planCorte->id,
                ],
                [
                    'status' => 'active',
                    'started_at' => now()->subDays(25)->toDateString(),
                    'expires_at' => now()->addDays(5)->toDateString(),
                    'last_paid_at' => now()->subDays(25),
                    'payment_method' => 'credit_card',
                ]
            );
        }
    }

    /**
     * @param  array<int, Professional>  $professionals
     * @param  array<int, Service>  $services
     * @param  array<int, BarbershopClient>  $clients
     */
    private function seedSampleAgendaAndCash(
        Barbershop $barbershop,
        User $ownerUser,
        array $professionals,
        array $services,
        array $clients,
    ): void {
        if (empty($professionals) || empty($services) || count($clients) < 4) {
            return;
        }

        $lucas = $professionals[0];
        $rafael = $professionals[1] ?? $lucas;
        $bruno = $professionals[2] ?? $lucas;

        $corte = $services[0];
        $barba = $services[1] ?? $corte;
        $combo = $services[2] ?? $corte;

        $completedToday1 = Appointment::create([
            'barbershop_id' => $barbershop->id,
            'professional_id' => $lucas->id,
            'service_id' => $combo->id,
            'client_name' => $clients[0]->name,
            'client_phone' => '85999990001',
            'scheduled_at' => now()->setTime(9, 0),
            'ends_at' => now()->setTime(10, 0),
            'status' => 'completed',
            'service_price' => $combo->price,
            'commission_rate' => $lucas->commission_rate,
            'commission_amount' => round(((float) $combo->price) * (((float) $lucas->commission_rate) / 100), 2),
            'payment_method' => 'pix',
            'public_token' => Str::random(40),
        ]);
        $completedToday1->services()->attach($combo->id, ['price' => $combo->price, 'duration_minutes' => $combo->duration_minutes]);

        $completedToday2 = Appointment::create([
            'barbershop_id' => $barbershop->id,
            'professional_id' => $rafael->id,
            'service_id' => $corte->id,
            'client_name' => $clients[1]->name,
            'client_phone' => '85999990002',
            'scheduled_at' => now()->setTime(10, 30),
            'ends_at' => now()->setTime(11, 0),
            'status' => 'completed',
            'service_price' => $corte->price,
            'commission_rate' => $rafael->commission_rate,
            'commission_amount' => round(((float) $corte->price) * (((float) $rafael->commission_rate) / 100), 2),
            'payment_method' => 'credit_card',
            'public_token' => Str::random(40),
        ]);
        $completedToday2->services()->attach($corte->id, ['price' => $corte->price, 'duration_minutes' => $corte->duration_minutes]);

        $upcomingToday = Appointment::create([
            'barbershop_id' => $barbershop->id,
            'professional_id' => $lucas->id,
            'service_id' => $corte->id,
            'client_name' => $clients[4]->name,
            'client_phone' => '85999990005',
            'scheduled_at' => now()->setTime(15, 0),
            'ends_at' => now()->setTime(15, 30),
            'status' => 'confirmed',
            'service_price' => $corte->price,
            'commission_rate' => $lucas->commission_rate,
            'commission_amount' => 0,
            'public_token' => Str::random(40),
        ]);
        $upcomingToday->services()->attach($corte->id, ['price' => $corte->price, 'duration_minutes' => $corte->duration_minutes]);

        $upcomingTomorrow = Appointment::create([
            'barbershop_id' => $barbershop->id,
            'professional_id' => $bruno->id,
            'service_id' => $barba->id,
            'client_name' => $clients[5]->name,
            'client_phone' => '85999990006',
            'scheduled_at' => now()->addDay()->setTime(11, 0),
            'ends_at' => now()->addDay()->setTime(11, 30),
            'status' => 'confirmed',
            'service_price' => $barba->price,
            'commission_rate' => $bruno->commission_rate,
            'commission_amount' => 0,
            'public_token' => Str::random(40),
        ]);
        $upcomingTomorrow->services()->attach($barba->id, ['price' => $barba->price, 'duration_minutes' => $barba->duration_minutes]);

        CashMovement::create([
            'barbershop_id' => $barbershop->id,
            'user_id' => $ownerUser->id,
            'type' => 'inflow',
            'description' => 'Corte/Serviço: '.$clients[0]->name.' (Combo Corte + Barba)',
            'amount' => $combo->price,
            'date' => now()->toDateString(),
        ]);

        CashMovement::create([
            'barbershop_id' => $barbershop->id,
            'user_id' => $ownerUser->id,
            'type' => 'inflow',
            'description' => 'Corte/Serviço: '.$clients[1]->name.' (Corte Degradê / Social)',
            'amount' => $corte->price,
            'date' => now()->toDateString(),
        ]);
    }
}
