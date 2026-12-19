<?php

declare(strict_types=1);

use App\Filament\Pages\ReceivedPaymentsPage;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\CashMovement;
use App\Models\Payable;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Services\ReceivedPaymentsService;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
});

test('received payments page blocks restricted barbers and isolates tenant data', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 14, 0, 0));

    $shopA = Barbershop::create(['name' => 'Barbearia A', 'slug' => 'barbearia-a']);
    $shopB = Barbershop::create(['name' => 'Barbearia B', 'slug' => 'barbearia-b']);

    $owner = User::create([
        'name' => 'Dono A',
        'email' => 'dono-a@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shopA->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shopA->id, ['role' => 'owner', 'is_primary' => true]);

    $barber = User::create([
        'name' => 'Barbeiro A',
        'email' => 'barbeiro-a@example.test',
        'password' => 'password',
        'role' => 'barber',
        'barbershop_id' => $shopA->id,
        'is_active' => true,
    ]);
    $barber->barbershops()->attach($shopA->id, ['role' => 'barber', 'is_primary' => true]);

    Filament::setTenant($shopA, isQuiet: true);

    $this->actingAs($barber);
    expect(ReceivedPaymentsPage::canAccess())->toBeFalse();

    $this->actingAs($owner);
    expect(ReceivedPaymentsPage::canAccess())->toBeTrue();

    // Entrada de outra barbearia não deve aparecer
    CashMovement::create([
        'barbershop_id' => $shopB->id,
        'user_id' => $owner->id,
        'type' => 'inflow',
        'amount' => 999.00,
        'description' => ReceivedPaymentsService::formatManualIncomeDescription('Receita secreta B', 'pix'),
        'date' => '2026-11-11',
    ]);

    $report = app(ReceivedPaymentsService::class)->generate(
        $shopA->id,
        Carbon::create(2026, 11, 1),
        Carbon::create(2026, 11, 30),
    );

    expect($report['total_received'])->toBe(0.0)
        ->and($report['entries_count'])->toBe(0);
});

test('received payments consolidates appointments, standalone products, club and manual income without double counting', function () {
    // Quarta-feira 11/11/2026 -> semana seg 09/11 a dom 15/11
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 14, 0, 0));

    $shop = Barbershop::create(['name' => 'Barbearia Central', 'slug' => 'barbearia-central']);
    $owner = User::create([
        'name' => 'Dono Central',
        'email' => 'dono-central@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $pro = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Carlos',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte + Barba',
        'price' => 80,
        'duration_minutes' => 45,
        'is_active' => true,
    ]);

    $product = Product::create([
        'barbershop_id' => $shop->id,
        'name' => 'Pomada Matte',
        'price' => 50,
        'stock_quantity' => 10,
        'is_active' => true,
    ]);

    // 1. Atendimento concluído e pago (R$ 80 serviço + R$ 20 produto = R$ 100 divididos em R$ 60 PIX + R$ 40 Dinheiro)
    $appointment = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $service->id,
        'client_name' => 'João Silva',
        'scheduled_at' => '2026-11-11 10:00:00',
        'ends_at' => '2026-11-11 10:45:00',
        'status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'split',
        'payment_details' => [
            ['method' => 'pix', 'amount' => 60.0],
            ['method' => 'dinheiro', 'amount' => 40.0],
        ],
        'service_price' => 80.0,
        'products_total' => 20.0,
        'commission_rate' => 50.0,
        'commission_amount' => 50.0,
        'paid_at' => '2026-11-11 10:45:00',
    ]);

    // Movimentação automática do checkout e ProductSale vinculada ao atendimento (NÃO devem duplicar!)
    CashMovement::create([
        'barbershop_id' => $shop->id,
        'user_id' => $owner->id,
        'type' => 'inflow',
        'amount' => 100.0,
        'description' => 'Corte/Serviço: João Silva (+ produtos: R$ 20,00)',
        'date' => '2026-11-11',
    ]);

    ProductSale::create([
        'barbershop_id' => $shop->id,
        'product_id' => $product->id,
        'professional_id' => $pro->id,
        'appointment_id' => $appointment->id,
        'quantity' => 1,
        'unit_price' => 20.0,
        'total_price' => 20.0,
        'commission_rate' => 10.0,
        'commission_amount' => 2.0,
        'payment_method' => 'pix',
    ]);

    // 2. Venda avulsa de produto no balcão (R$ 50 Crédito, comissão R$ 5) + movimentação automática
    ProductSale::create([
        'barbershop_id' => $shop->id,
        'product_id' => $product->id,
        'professional_id' => $pro->id,
        'appointment_id' => null,
        'quantity' => 1,
        'unit_price' => 50.0,
        'total_price' => 50.0,
        'commission_rate' => 10.0,
        'commission_amount' => 5.0,
        'payment_method' => 'credito',
        'client_name' => 'Pedro Balcão',
    ]);

    CashMovement::create([
        'barbershop_id' => $shop->id,
        'user_id' => $owner->id,
        'type' => 'inflow',
        'amount' => 50.0,
        'description' => 'Venda de produto: Pomada Matte',
        'date' => '2026-11-11',
    ]);

    // 3. Assinatura do Clube (R$ 120)
    CashMovement::create([
        'barbershop_id' => $shop->id,
        'user_id' => $owner->id,
        'type' => 'inflow',
        'amount' => 120.0,
        'description' => 'Clube (Plano VIP): Marcos',
        'date' => '2026-11-10',
    ]);

    // 4. Conta paga no mês (R$ 200)
    Payable::create([
        'barbershop_id' => $shop->id,
        'description' => 'Energia Elétrica',
        'amount' => 200.0,
        'due_date' => '2026-11-10',
        'status' => 'paid',
        'payment_date' => '2026-11-10',
        'amount_paid' => 200.0,
    ]);

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($owner);

    // 5. Lança recebimento avulso via modal da página (R$ 300 PIX)
    Livewire::test(ReceivedPaymentsPage::class)
        ->assertSet('periodPreset', 'month')
        ->callAction('registerIncome', [
            'description' => 'Aluguel de cadeira',
            'amount' => 300,
            'date' => '2026-11-11',
            'payment_method' => 'pix',
        ])
        ->assertSee('Aluguel de cadeira')
        ->assertSee('João Silva')
        ->assertSee('Pedro Balcão')
        ->assertSee('Clube (Plano VIP): Marcos');

    $serviceObj = app(ReceivedPaymentsService::class);
    $monthReport = $serviceObj->generate($shop->id, Carbon::create(2026, 11, 1), Carbon::create(2026, 11, 30));

    // Total = 100 (atendimento) + 50 (produto avulso) + 120 (clube) + 300 (avulso) = 570
    // Comissões = 50 (atendimento) + 5 (produto avulso) = 55
    // Contas pagas = 200
    // Saldo líquido = 570 - 55 - 200 = 315
    expect($monthReport['total_received'])->toBe(570.0)
        ->and($monthReport['entries_count'])->toBe(4)
        ->and($monthReport['by_origin']['appointment'])->toBe(100.0)
        ->and($monthReport['by_origin']['product'])->toBe(50.0)
        ->and($monthReport['by_origin']['club'])->toBe(120.0)
        ->and($monthReport['by_origin']['manual'])->toBe(300.0)
        ->and($monthReport['by_method']['pix'])->toBe(360.0)
        ->and($monthReport['by_method']['dinheiro'])->toBe(40.0)
        ->and($monthReport['by_method']['credito'])->toBe(50.0)
        ->and($monthReport['by_method']['outros'])->toBe(120.0)
        ->and($monthReport['commissions_total'])->toBe(55.0)
        ->and($monthReport['paid_payables_total'])->toBe(200.0)
        ->and($monthReport['net_result'])->toBe(315.0);

    // Filtro por PIX deve considerar R$ 60 da parte PIX do pagamento dividido + R$ 300 do avulso = R$ 360
    $pixReport = $serviceObj->generate(
        $shop->id,
        Carbon::create(2026, 11, 1),
        Carbon::create(2026, 11, 30),
        paymentMethod: 'pix',
    );

    expect($pixReport['total_received'])->toBe(360.0)
        ->and($pixReport['entries_count'])->toBe(2);
});
