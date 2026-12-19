<?php

declare(strict_types=1);

use App\Filament\Pages\DailySchedule;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Services\CheckoutService;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
});

test('open tab lets staff add extra services and products before checkout and carries them into completion', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 14, 0, 0));

    $shop = Barbershop::create([
        'name' => 'Barbearia Comanda',
        'slug' => 'barbearia-comanda',
        'is_active' => true,
    ]);

    $owner = User::create([
        'name' => 'Dono Comanda',
        'email' => 'dono-comanda@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $pro = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Thiago',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $cut = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte',
        'price' => 50,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    $eyebrow = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Sobrancelha',
        'price' => 20,
        'duration_minutes' => 15,
        'is_active' => true,
    ]);

    $beer = Product::create([
        'barbershop_id' => $shop->id,
        'name' => 'Cerveja Artesanal',
        'price' => 15,
        'stock_quantity' => 10,
        'commission_rate' => 10,
        'is_active' => true,
    ]);

    $appointment = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $cut->id,
        'client_name' => 'Eduardo',
        'client_phone' => '11977776666',
        'scheduled_at' => '2026-11-11 14:00:00',
        'ends_at' => '2026-11-11 14:30:00',
        'status' => 'in_progress',
        'service_price' => 50,
        'commission_rate' => 50,
        'commission_amount' => 25,
    ]);
    $appointment->services()->sync([$cut->id => ['price' => 50, 'duration_minutes' => 30]]);

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($owner);

    // 1. Lança sobrancelha + cerveja na Comanda Aberta
    Livewire::test(DailySchedule::class)
        ->callAction('manageTab', [
            'service_ids' => [$cut->id, $eyebrow->id],
            'tab_product_ids' => [$beer->id],
        ], ['appointmentId' => $appointment->id]);

    $appointment->refresh();
    expect((float) $appointment->service_price)->toBe(70.0)
        ->and($appointment->tab_product_ids)->toBe([$beer->id])
        ->and($appointment->services()->count())->toBe(2);

    // 2. Finaliza atendimento aproveitando itens da comanda
    Livewire::test(DailySchedule::class)
        ->callAction('completeAppointment', [
            'service_price' => 70,
            'payment_method' => 'pix',
            'consumed_product_ids' => [$beer->id],
        ], ['appointmentId' => $appointment->id]);

    $appointment->refresh();
    expect($appointment->status)->toBe('completed')
        ->and((float) $appointment->service_price)->toBe(70.0)
        ->and((float) $appointment->products_total)->toBe(15.0)
        ->and($beer->fresh()->stock_quantity)->toBe(9)
        ->and(ProductSale::where('appointment_id', $appointment->id)->count())->toBe(1);
});

test('loyalty reward redemption zeroes service charge, preserves barber commission, debits stamps and prevents double redemption', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 15, 0, 0));

    $shop = Barbershop::create([
        'name' => 'Barbearia Fidelidade',
        'slug' => 'barbearia-fidelidade',
        'is_active' => true,
        'loyalty_enabled' => true,
        'loyalty_target_cuts' => 3,
    ]);

    $pro = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Matheus',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $cut = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte Premium',
        'price' => 60,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    $pomade = Product::create([
        'barbershop_id' => $shop->id,
        'name' => 'Pomada',
        'price' => 20,
        'stock_quantity' => 5,
        'commission_rate' => 10,
        'is_active' => true,
    ]);

    $phone = '11966665555';

    // Simula 3 cortes já concluídos para atingir a meta de 3 selos
    for ($i = 1; $i <= 3; $i++) {
        Appointment::create([
            'barbershop_id' => $shop->id,
            'professional_id' => $pro->id,
            'service_id' => $cut->id,
            'client_name' => 'Fidelizado',
            'client_phone' => $phone,
            'scheduled_at' => "2026-10-0{$i} 10:00:00",
            'ends_at' => "2026-10-0{$i} 10:30:00",
            'status' => 'completed',
            'payment_status' => 'paid',
            'service_price' => 60,
            'commission_rate' => 50,
            'commission_amount' => 30,
        ]);
    }

    $client = BarbershopClient::where('barbershop_id', $shop->id)->sole();
    expect($client->loyalty_stamps)->toBe(3)
        ->and($client->isEligibleForLoyaltyReward($shop))->toBeTrue();

    // 4º atendimento: resgata prêmio de fidelidade + compra pomada de R$ 20
    $fourthAppt = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $cut->id,
        'client_name' => 'Fidelizado',
        'client_phone' => $phone,
        'scheduled_at' => '2026-11-11 15:00:00',
        'ends_at' => '2026-11-11 15:30:00',
        'status' => 'in_progress',
        'service_price' => 60,
        'commission_rate' => 50,
        'commission_amount' => 30,
    ]);

    $grandTotal = app(CheckoutService::class)->completeAppointment(
        appointment: $fourthAppt,
        servicePrice: 60.0,
        primaryPaymentMethod: 'pix',
        productIds: [$pomade->id],
        redeemLoyalty: true,
    );

    $fourthAppt->refresh();
    $client->refresh();

    // Serviço grátis (R$ 0), cliente paga apenas a pomada (R$ 20); comissão do barbeiro preservada (50% de 60 = 30 + 10% de 20 = 2 -> R$ 32)
    expect($grandTotal)->toBe(20.0)
        ->and($fourthAppt->loyalty_redeemed)->toBeTrue()
        ->and((float) $fourthAppt->service_price)->toBe(0.0)
        ->and((float) $fourthAppt->products_total)->toBe(20.0)
        ->and((float) $fourthAppt->commission_amount)->toBe(32.0)
        ->and((int) $client->loyalty_rewards_redeemed)->toBe(1)
        ->and((int) $client->loyalty_stamps)->toBe(0)
        ->and((int) $client->total_visits)->toBe(4);

    // 5º atendimento: tentar resgatar novamente sem selos deve falhar no servidor
    $fifthAppt = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $cut->id,
        'client_name' => 'Fidelizado',
        'client_phone' => $phone,
        'scheduled_at' => '2026-11-12 15:00:00',
        'ends_at' => '2026-11-12 15:30:00',
        'status' => 'in_progress',
        'service_price' => 60,
        'commission_rate' => 50,
        'commission_amount' => 30,
    ]);

    expect(fn () => app(CheckoutService::class)->completeAppointment(
        appointment: $fifthAppt,
        servicePrice: 60.0,
        primaryPaymentMethod: 'pix',
        redeemLoyalty: true,
    ))->toThrow(ValidationException::class);
});
