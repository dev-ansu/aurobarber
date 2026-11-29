<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\Professional;
use App\Models\Service;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedDemoBarbershopCommand extends Command
{
    protected $signature = 'aurobarber:seed-demo-barbershop
                            {--reset : Limpa agendamentos de demonstração e recria serviços/barbeiros padrão}';

    protected $description = 'Cria ou atualiza a Barbearia Demo pública (/demo) para visitantes testarem o agendamento online';

    public function handle(TenantService $tenantService): int
    {
        $barbershop = Barbershop::withTrashed()->where('slug', 'demo')->first();

        if ($barbershop && $barbershop->trashed()) {
            $barbershop->restore();
        }

        if (! $barbershop) {
            $barbershop = Barbershop::create([
                'name' => 'Barbearia AuroBarber Demo',
                'slug' => 'demo',
                'headline' => 'Experimente como seu cliente agenda em menos de 30 segundos',
                'description' => 'Barbearia modelo para demonstração interativa do AuroBarber — agendamento online sem senha, WhatsApp automático e Clube de Assinatura.',
                'city' => 'Fortaleza / CE',
                'brand_color' => '#d97706',
                'is_active' => true,
                'license_status' => 'active',
                'has_unrestricted_access' => true,
                'loyalty_enabled' => true,
                'loyalty_target_cuts' => 10,
                'allow_client_self_service' => true,
                'client_cancel_min_hours' => 2,
                'onboarding_completed_at' => now(),
                'opening_hours' => [
                    'days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
                    'start_time' => '08:00',
                    'end_time' => '21:00',
                    'slot_interval' => 30,
                ],
            ]);
        } else {
            $barbershop->update([
                'is_active' => true,
                'license_status' => 'active',
                'has_unrestricted_access' => true,
                'onboarding_completed_at' => $barbershop->onboarding_completed_at ?? now(),
                'opening_hours' => [
                    'days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
                    'start_time' => '08:00',
                    'end_time' => '21:00',
                    'slot_interval' => 30,
                ],
            ]);
        }

        if (DB::connection()->getDriverName() === 'pgsql' && ! app()->runningUnitTests() && empty($barbershop->schema_name)) {
            $schemaName = $tenantService->createTenant($barbershop->slug);
            $barbershop->update(['schema_name' => $schemaName]);
            $tenantService->switchToTenant($schemaName);
        } elseif (! empty($barbershop->schema_name)) {
            $tenantService->switchToTenant($barbershop->schema_name);
        }

        try {
            if ($this->option('reset')) {
                Appointment::query()->where('barbershop_id', $barbershop->id)->delete();
            }

            $barbers = [
                ['name' => 'Lucas Fade', 'commission_rate' => 50, 'display_order' => 1],
                ['name' => 'Rafael Navalha', 'commission_rate' => 50, 'display_order' => 2],
                ['name' => 'Bruno Clássico', 'commission_rate' => 50, 'display_order' => 3],
            ];

            foreach ($barbers as $b) {
                Professional::firstOrCreate(
                    ['barbershop_id' => $barbershop->id, 'name' => $b['name']],
                    [
                        'commission_rate' => $b['commission_rate'],
                        'display_order' => $b['display_order'],
                        'is_active' => true,
                        'work_start_time' => '08:00:00',
                        'work_end_time' => '21:00:00',
                    ]
                );
            }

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
            ];

            foreach ($services as $s) {
                Service::firstOrCreate(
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
        } finally {
            $tenantService->switchToPublic();
        }

        $this->info('Barbearia Demo pronta em: '.url('/demo'));

        return self::SUCCESS;
    }
}
