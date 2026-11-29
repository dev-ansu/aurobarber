<?php

declare(strict_types=1);

use App\Models\SaasPlan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $currentSchema = (string) (DB::selectOne('SELECT current_schema() AS s')?->s ?? 'public');
            if ($currentSchema !== 'public') {
                return;
            }
        }

        if (Schema::hasTable('saas_plans') && ! Schema::hasColumn('saas_plans', 'max_professionals')) {
            Schema::table('saas_plans', function (Blueprint $table): void {
                $table->unsignedInteger('max_professionals')->nullable()->after('max_units');
            });
        }

        if (! Schema::hasTable('saas_plans')) {
            return;
        }

        $plans = [
            [
                'slug' => 'solo',
                'name' => 'Plano Solo',
                'badge' => 'Autônomo',
                'description' => 'Ideal para o barbeiro que trabalha sozinho e quer agenda profissional sem pagar por cadeiras extras.',
                'monthly_price' => 49.90,
                'billing_cycle_months' => 1,
                'renewal_days' => 30,
                'max_units' => 1,
                'max_professionals' => 1,
                'whatsapp_enabled' => false,
                'features' => [
                    '1 profissional (barbeiro autônomo)',
                    'Página pública White-Label + App PWA',
                    'Agendamentos online ilimitados',
                    'Caixa diário + PDV de produtos',
                    'Cartão fidelidade digital',
                ],
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'mensal',
                'name' => 'Plano Equipe',
                'badge' => 'Sem taxa por cadeira',
                'description' => 'Para barbearias com 2 ou mais cadeiras que querem liberdade mensal e equipe ilimitada.',
                'monthly_price' => 89.90,
                'billing_cycle_months' => 1,
                'renewal_days' => 30,
                'max_units' => 1,
                'max_professionals' => null,
                'whatsapp_enabled' => false,
                'features' => [
                    'Barbeiros e cadeiras ilimitados',
                    'Tudo do Plano Solo + Comissões & Recibo Jurídico',
                    'Acesso restrito por barbeiro no celular',
                    'Clube de Assinatura da barbearia',
                    'Contas a pagar e controle de estoque',
                ],
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'slug' => 'semestral',
                'name' => 'Semestral Pro',
                'badge' => 'Mais Escolhido',
                'description' => 'Agenda no piloto automático com WhatsApp próprio, 11% de desconto e até 3 unidades.',
                'monthly_price' => 79.90,
                'billing_cycle_months' => 6,
                'renewal_days' => 180,
                'max_units' => 3,
                'max_professionals' => null,
                'whatsapp_enabled' => true,
                'features' => [
                    'Barbeiros e cadeiras ilimitados',
                    'WhatsApp Automático (QR Code próprio)',
                    'Confirmação, lembrete anti-falta e avaliação 5★',
                    'Parabéns automático + resumo diário do dono',
                    'Economia de 11% no ciclo semestral',
                ],
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'slug' => 'anual',
                'name' => 'Anual VIP',
                'badge' => '22% OFF',
                'description' => 'Economize R$ 240 no ano (pague menos de 10 meses e use 12) com até 6 unidades e suporte VIP.',
                'monthly_price' => 69.90,
                'billing_cycle_months' => 12,
                'renewal_days' => 365,
                'max_units' => 6,
                'max_professionals' => null,
                'whatsapp_enabled' => true,
                'features' => [
                    'Barbeiros e cadeiras ilimitados',
                    'WhatsApp Automático completo incluso',
                    'Economize R$ 240/ano (22% OFF real)',
                    'Pague menos de 10 meses e use 12',
                    'Suporte VIP prioritário direto',
                ],
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($plans as $planData) {
            $slug = $planData['slug'];
            unset($planData['slug']);

            SaasPlan::query()->updateOrCreate(
                ['slug' => $slug],
                $planData
            );
        }

        Cache::forget('aurobarber_landing_cms');
        Cache::forget('cms_page_'.md5('/'));
    }

    public function down(): void
    {
        // Não destrutiva em produção
    }
};
