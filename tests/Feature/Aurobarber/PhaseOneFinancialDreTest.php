<?php

declare(strict_types=1);

use App\Filament\Pages\CommissionsPage;
use App\Filament\Pages\MonthlyDrePage;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\CashMovement;
use App\Models\CommissionPayout;
use App\Models\FinancialType;
use App\Models\Payable;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Services\CashFlowForecastService;
use App\Services\MonthlyDreService;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
});

test('commission payout optionally logs cash outflow and cash flow forecast never double counts payouts', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 15, 0, 0));

    $shop = Barbershop::create(['name' => 'Barbearia Fase 1', 'slug' => 'barbearia-fase-1']);
    $owner = User::create([
        'name' => 'Dono Fase 1',
        'email' => 'dono-f1@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $proA = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Barbeiro Dinheiro',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $proB = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Barbeiro Pix',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte',
        'price' => 100,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    // Atendimento Pro A: R$ 100 (comissão R$ 50)
    Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $proA->id,
        'service_id' => $service->id,
        'client_name' => 'Cliente A',
        'scheduled_at' => '2026-11-11 10:00:00',
        'ends_at' => '2026-11-11 10:30:00',
        'status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'dinheiro',
        'service_price' => 100.0,
        'products_total' => 0.0,
        'commission_rate' => 50.0,
        'commission_amount' => 50.0,
        'commission_status' => 'pending',
        'paid_at' => '2026-11-11 10:30:00',
    ]);

    // Atendimento Pro B: R$ 200 (comissão R$ 100)
    Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $proB->id,
        'service_id' => $service->id,
        'client_name' => 'Cliente B',
        'scheduled_at' => '2026-11-11 11:00:00',
        'ends_at' => '2026-11-11 11:30:00',
        'status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'pix',
        'service_price' => 200.0,
        'products_total' => 0.0,
        'commission_rate' => 50.0,
        'commission_amount' => 100.0,
        'commission_status' => 'pending',
        'paid_at' => '2026-11-11 11:30:00',
    ]);

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($owner);

    // 1. Liquida Pro A com dinheiro + sangria no caixa (R$ 50)
    Livewire::test(CommissionsPage::class)
        ->set('selectedProfessionalId', $proA->id)
        ->callAction('payoutCommission', [
            'payment_method' => 'dinheiro',
            'register_cash_outflow' => true,
            'notes' => 'Pago na gaveta',
        ]);

    // 2. Liquida Pro B com PIX sem sangria no caixa (R$ 100)
    Livewire::test(CommissionsPage::class)
        ->set('selectedProfessionalId', $proB->id)
        ->callAction('payoutCommission', [
            'payment_method' => 'pix',
            'register_cash_outflow' => false,
            'notes' => 'Pago via PIX',
        ]);

    expect(CommissionPayout::where('barbershop_id', $shop->id)->count())->toBe(2)
        ->and(CashMovement::where('barbershop_id', $shop->id)->where('type', 'outflow')->count())->toBe(1);

    // Receita histórica = 100 + 200 = 300
    // Saída no Caixa (Pro A) = -50
    // Comissão fora do Caixa (Pro B) = -100
    // Saldo líquido esperado = 300 - 50 - 100 = 150 (sem dupla contagem!)
    $forecast = app(CashFlowForecastService::class)->generate(
        Carbon::create(2026, 11, 11),
        Carbon::create(2026, 11, 30),
        $shop->id,
    );

    expect($forecast['current_liquid_balance'])->toBe(150.0);
});

test('monthly dre calculates gross revenue, commissions, cmv, categorized expenses, net profit and month comparison', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 20, 10, 0, 0));

    $shop = Barbershop::create(['name' => 'Barbearia DRE', 'slug' => 'barbearia-dre']);
    $owner = User::create([
        'name' => 'Dono DRE',
        'email' => 'dono-dre@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $barber = User::create([
        'name' => 'Barbeiro DRE',
        'email' => 'barbeiro-dre@example.test',
        'password' => 'password',
        'role' => 'barber',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $barber->barbershops()->attach($shop->id, ['role' => 'barber', 'is_primary' => true]);

    $pro = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Lucas',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte Degradê',
        'price' => 100,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    $product = Product::create([
        'barbershop_id' => $shop->id,
        'name' => 'Pomada',
        'price' => 60,
        'cost_price' => 25,
        'stock_quantity' => 10,
        'is_active' => true,
    ]);

    $rentType = FinancialType::create([
        'barbershop_id' => $shop->id,
        'code' => '4.01',
        'name' => 'Aluguel',
        'type' => 'expense',
        'is_active' => true,
        'is_synthetic' => false,
    ]);

    $energyType = FinancialType::create([
        'barbershop_id' => $shop->id,
        'code' => '4.02',
        'name' => 'Energia Elétrica',
        'type' => 'expense',
        'is_active' => true,
        'is_synthetic' => false,
    ]);

    // Mês anterior (Outubro/2026): Receita R$ 500, Comissão R$ 250, Lucro R$ 250
    Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $service->id,
        'client_name' => 'Cliente Outubro',
        'scheduled_at' => '2026-10-15 10:00:00',
        'ends_at' => '2026-10-15 10:30:00',
        'status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'pix',
        'service_price' => 500.0,
        'products_total' => 0.0,
        'commission_rate' => 50.0,
        'commission_amount' => 250.0,
        'paid_at' => '2026-10-15 10:30:00',
    ]);

    // Mês atual (Novembro/2026):
    // 1. Atendimento R$ 1000 (comissão R$ 500)
    Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $service->id,
        'client_name' => 'Cliente Novembro',
        'scheduled_at' => '2026-11-10 10:00:00',
        'ends_at' => '2026-11-10 10:30:00',
        'status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'pix',
        'service_price' => 1000.0,
        'products_total' => 0.0,
        'commission_rate' => 50.0,
        'commission_amount' => 500.0,
        'paid_at' => '2026-11-10 10:30:00',
    ]);

    // 2. Venda avulsa de 2 pomadas (total R$ 120, CMV = 2 * 25 = R$ 50, comissão R$ 12)
    ProductSale::create([
        'barbershop_id' => $shop->id,
        'product_id' => $product->id,
        'professional_id' => $pro->id,
        'appointment_id' => null,
        'quantity' => 2,
        'unit_price' => 60.0,
        'total_price' => 120.0,
        'cost_price' => 25.0,
        'commission_rate' => 10.0,
        'commission_amount' => 12.0,
        'payment_method' => 'credito',
    ]);

    // 3. Despesas pagas em Novembro: Aluguel R$ 300 + Energia R$ 100 = R$ 400
    Payable::create([
        'barbershop_id' => $shop->id,
        'description' => 'Aluguel Novembro',
        'financial_type_id' => $rentType->id,
        'amount' => 300.0,
        'due_date' => '2026-11-05',
        'status' => 'paid',
        'payment_date' => '2026-11-05',
        'amount_paid' => 300.0,
    ]);

    Payable::create([
        'barbershop_id' => $shop->id,
        'description' => 'Conta de Luz Novembro',
        'financial_type_id' => $energyType->id,
        'amount' => 100.0,
        'due_date' => '2026-11-12',
        'status' => 'paid',
        'payment_date' => '2026-11-12',
        'amount_paid' => 100.0,
    ]);

    $dre = app(MonthlyDreService::class)->generate($shop->id, 2026, 11);

    // Receita Bruta = 1000 + 120 = 1120
    // Comissões = 500 + 12 = 512
    // CMV = 50
    // Margem Contribuição = 1120 - 512 - 50 = 558
    // Despesas Operacionais = 300 + 100 = 400
    // Lucro Líquido Real = 558 - 400 = 158
    expect($dre['gross_revenue'])->toBe(1120.0)
        ->and($dre['commissions_total'])->toBe(512.0)
        ->and($dre['cmv_total'])->toBe(50.0)
        ->and($dre['contribution_margin'])->toBe(558.0)
        ->and($dre['operating_expenses_total'])->toBe(400.0)
        ->and($dre['net_profit'])->toBe(158.0)
        ->and($dre['expenses_by_category'])->toHaveCount(2)
        ->and($dre['expenses_by_category'][0]['category'])->toBe('4.01 - Aluguel')
        ->and($dre['previous']['gross_revenue'])->toBe(500.0)
        ->and($dre['previous']['net_profit'])->toBe(250.0)
        ->and($dre['gross_revenue_delta_pct'])->toBe(124.0);

    Filament::setTenant($shop, isQuiet: true);

    $this->actingAs($barber);
    expect(MonthlyDrePage::canAccess())->toBeFalse();

    $this->actingAs($owner);
    expect(MonthlyDrePage::canAccess())->toBeTrue();

    Livewire::test(MonthlyDrePage::class)
        ->assertSet('selectedMonth', '2026-11')
        ->assertSee('4.01 - Aluguel')
        ->assertSee('4.02 - Energia Elétrica')
        ->assertSee('1.120,00')
        ->assertSee('158,00');

    // Rotas dedicadas de impressão A4 (sem sidebar/header Filament)
    $this->get(route('reports.monthly-dre.print', ['slug' => $shop->slug, 'month' => '2026-11']))
        ->assertOk()
        ->assertSee('DRE Mensal Simplificado')
        ->assertSee('4.01 - Aluguel')
        ->assertSee('1.120,00')
        ->assertDontSee('fi-sidebar');

    $this->get(route('reports.received-payments.print', [
        'slug' => $shop->slug,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-30',
    ]))
        ->assertOk()
        ->assertSee('Relatório de Contas Recebidas')
        ->assertSee('Cliente Novembro')
        ->assertSee('1.120,00')
        ->assertDontSee('fi-sidebar');

    // Barbeiro restrito e usuário de outra barbearia são bloqueados (403)
    $this->actingAs($barber);
    $this->get(route('reports.monthly-dre.print', ['slug' => $shop->slug, 'month' => '2026-11']))
        ->assertForbidden();
    $this->get(route('reports.received-payments.print', ['slug' => $shop->slug]))
        ->assertForbidden();

    $otherShop = Barbershop::create(['name' => 'Outra Shop', 'slug' => 'outra-shop-dre']);
    $otherOwner = User::create([
        'name' => 'Outro Dono',
        'email' => 'outro-dono-dre@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $otherShop->id,
        'is_active' => true,
    ]);
    $otherOwner->barbershops()->attach($otherShop->id, ['role' => 'owner', 'is_primary' => true]);

    $this->actingAs($otherOwner);
    expect(in_array(
        $this->get(route('reports.monthly-dre.print', ['slug' => $shop->slug, 'month' => '2026-11']))->status(),
        [302, 403],
        true,
    ))->toBeTrue();

    $this->actingAs($otherOwner);
    expect(in_array(
        $this->get(route('reports.received-payments.print', ['slug' => $shop->slug]))->status(),
        [302, 403],
        true,
    ))->toBeTrue();
});
