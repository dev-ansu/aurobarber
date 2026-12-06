<?php

declare(strict_types=1);

use App\Filament\Pages\CommissionsPage;
use App\Filament\Pages\DailySchedule;
use App\Filament\Pages\ReceivedPaymentsPage;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\CashMovement;
use App\Models\CommissionPayout;
use App\Models\Product;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\ReceivedPaymentsService;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
});

test('restricted barber cannot liquidate own commissions or trigger cash outflow via server action', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 16, 0, 0));

    $shop = Barbershop::create(['name' => 'Barbearia Sec', 'slug' => 'barbearia-sec', 'is_active' => true]);

    $barber = User::create([
        'name' => 'Barbeiro Restrito',
        'email' => 'barber-sec@example.test',
        'password' => 'password',
        'role' => 'barber',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $barber->barbershops()->attach($shop->id, ['role' => 'barber', 'is_primary' => true]);

    $pro = Professional::create([
        'barbershop_id' => $shop->id,
        'user_id' => $barber->id,
        'name' => 'Barbeiro Restrito',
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

    Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $service->id,
        'client_name' => 'Cliente',
        'scheduled_at' => '2026-11-11 10:00:00',
        'ends_at' => '2026-11-11 10:30:00',
        'status' => 'completed',
        'payment_status' => 'paid',
        'service_price' => 100,
        'commission_rate' => 50,
        'commission_amount' => 50,
        'commission_status' => 'pending',
    ]);

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($barber);

    Livewire::test(CommissionsPage::class)
        ->callAction('payoutCommission', [
            'payment_method' => 'dinheiro',
            'register_cash_outflow' => true,
        ])
        ->assertForbidden();

    expect(CommissionPayout::count())->toBe(0)
        ->and(CashMovement::where('type', 'outflow')->count())->toBe(0);
});

test('received payments csv export neutralizes formula injection payloads', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 16, 0, 0));

    $shop = Barbershop::create(['name' => 'Barbearia CSV', 'slug' => 'barbearia-csv', 'is_active' => true]);
    $owner = User::create([
        'name' => 'Dono CSV',
        'email' => 'dono-csv@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $pro = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Pro CSV',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte',
        'price' => 50,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $service->id,
        'client_name' => '=CMD|\' /C calc\'!A0',
        'scheduled_at' => '2026-11-11 10:00:00',
        'ends_at' => '2026-11-11 10:30:00',
        'status' => 'completed',
        'payment_status' => 'paid',
        'payment_method' => 'pix',
        'service_price' => 50,
        'commission_rate' => 50,
        'commission_amount' => 25,
        'paid_at' => '2026-11-11 10:30:00',
    ]);

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($owner);

    $page = new ReceivedPaymentsPage;
    $page->mount();

    $response = $page->exportCsv();
    ob_start();
    $response->sendContent();
    $csv = (string) ob_get_clean();

    expect($csv)->toContain("'=CMD|")
        ->and($csv)->not->toContain(';=CMD|');
});

test('open tab strips foreign tenant products and public waitlist deduplicates same phone on same date', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 14, 0, 0));

    $shopA = Barbershop::create(['name' => 'Shop A', 'slug' => 'shop-a-sec', 'is_active' => true]);
    $shopB = Barbershop::create(['name' => 'Shop B', 'slug' => 'shop-b-sec', 'is_active' => true]);

    $ownerA = User::create([
        'name' => 'Dono A',
        'email' => 'dono-a-sec@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shopA->id,
        'is_active' => true,
    ]);
    $ownerA->barbershops()->attach($shopA->id, ['role' => 'owner', 'is_primary' => true]);

    $proA = Professional::create([
        'barbershop_id' => $shopA->id,
        'name' => 'Pro A',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $serviceA = Service::create([
        'barbershop_id' => $shopA->id,
        'name' => 'Corte',
        'price' => 50,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    $foreignProduct = Product::create([
        'barbershop_id' => $shopB->id,
        'name' => 'Produto B',
        'price' => 99,
        'stock_quantity' => 5,
        'is_active' => true,
    ]);

    $appt = Appointment::create([
        'barbershop_id' => $shopA->id,
        'professional_id' => $proA->id,
        'service_id' => $serviceA->id,
        'client_name' => 'Cliente A',
        'scheduled_at' => '2026-11-11 14:00:00',
        'ends_at' => '2026-11-11 14:30:00',
        'status' => 'in_progress',
        'service_price' => 50,
        'commission_rate' => 50,
        'commission_amount' => 25,
    ]);

    Filament::setTenant($shopA, isQuiet: true);
    $this->actingAs($ownerA);

    Livewire::test(DailySchedule::class)
        ->callAction('manageTab', [
            'service_ids' => [$serviceA->id],
            'tab_product_ids' => [$foreignProduct->id],
        ], ['appointmentId' => $appt->id]);

    expect($appt->fresh()->tab_product_ids ?? [])->toBe([]);

    // Deduplicação na Lista de Espera
    $payload = [
        'client_name' => 'Cliente Repetido',
        'client_phone' => '11955554444',
        'desired_date' => '2026-11-15',
    ];

    $this->postJson(route('barbershop.waitlist.store', ['slug' => $shopA->slug]), $payload)->assertCreated();
    $this->postJson(route('barbershop.waitlist.store', ['slug' => $shopA->slug]), $payload)->assertOk();

    expect(WaitlistEntry::where('barbershop_id', $shopA->id)->count())->toBe(1);
});

test('restricted barber cannot open another barbers commission payout receipt (IDOR)', function () {
    $shop = Barbershop::create(['name' => 'Barbearia IDOR', 'slug' => 'barbearia-idor', 'is_active' => true]);

    $barberA = User::create([
        'name' => 'Barbeiro A',
        'email' => 'barber-idor-a@example.test',
        'password' => 'password',
        'role' => 'barber',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $barberA->barbershops()->attach($shop->id, ['role' => 'barber', 'is_primary' => true]);

    $proA = Professional::create([
        'barbershop_id' => $shop->id,
        'user_id' => $barberA->id,
        'name' => 'Barbeiro A',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $proB = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Barbeiro B',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $payoutB = CommissionPayout::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $proB->id,
        'period_start' => '2026-11-01',
        'period_end' => '2026-11-07',
        'appointments_count' => 5,
        'services_gross' => 500,
        'services_commission' => 250,
        'products_gross' => 0,
        'products_commission' => 0,
        'products_count' => 0,
        'total_gross' => 500,
        'total_commission' => 250,
        'barbershop_cut' => 250,
        'payment_method' => 'pix',
        'paid_at' => now(),
    ]);

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($barberA);

    Livewire::test(CommissionsPage::class)
        ->call('openPrintPayoutModal', $payoutB->id)
        ->assertNotFound();
});

test('received payments clamps oversized date ranges and print endpoints return no-store cache headers', function () {
    $shop = Barbershop::create(['name' => 'Barbearia Headers', 'slug' => 'barbearia-headers', 'is_active' => true]);
    $owner = User::create([
        'name' => 'Dono Headers',
        'email' => 'dono-headers@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $report = app(ReceivedPaymentsService::class)->generate(
        $shop->id,
        Carbon::create(2015, 1, 1),
        Carbon::create(2026, 11, 30),
    );

    expect(Carbon::parse($report['start_date'])->diffInDays(Carbon::parse($report['end_date'])))->toBeLessThanOrEqual(366);

    $this->actingAs($owner);
    $response = $this->get(route('reports.monthly-dre.print', ['slug' => $shop->slug, 'month' => '2026-11']))
        ->assertOk();

    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');
});

test('restricted barber cannot open another barbers commission payout receipt (IDOR)', function () {
    $shop = Barbershop::create(['name' => 'Barbearia IDOR', 'slug' => 'barbearia-idor', 'is_active' => true]);

    $barberA = User::create([
        'name' => 'Barbeiro A',
        'email' => 'barber-idor-a@example.test',
        'password' => 'password',
        'role' => 'barber',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $barberA->barbershops()->attach($shop->id, ['role' => 'barber', 'is_primary' => true]);

    $proA = Professional::create([
        'barbershop_id' => $shop->id,
        'user_id' => $barberA->id,
        'name' => 'Barbeiro A',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $proB = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Barbeiro B',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $payoutB = CommissionPayout::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $proB->id,
        'period_start' => '2026-11-01',
        'period_end' => '2026-11-07',
        'appointments_count' => 5,
        'services_gross' => 500,
        'services_commission' => 250,
        'products_gross' => 0,
        'products_commission' => 0,
        'products_count' => 0,
        'total_gross' => 500,
        'total_commission' => 250,
        'barbershop_cut' => 250,
        'payment_method' => 'pix',
        'paid_at' => now(),
    ]);

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($barberA);

    Livewire::test(CommissionsPage::class)
        ->call('openPrintPayoutModal', $payoutB->id)
        ->assertNotFound();
});

test('received payments clamps oversized date ranges and print endpoints return no-store cache headers', function () {
    $shop = Barbershop::create(['name' => 'Barbearia Headers', 'slug' => 'barbearia-headers', 'is_active' => true]);
    $owner = User::create([
        'name' => 'Dono Headers',
        'email' => 'dono-headers@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $report = app(\App\Services\ReceivedPaymentsService::class)->generate(
        $shop->id,
        Carbon::create(2015, 1, 1),
        Carbon::create(2026, 11, 30),
    );

    expect(Carbon::parse($report['start_date'])->diffInDays(Carbon::parse($report['end_date'])))->toBeLessThanOrEqual(366);

    $this->actingAs($owner);
    $response = $this->get(route('reports.monthly-dre.print', ['slug' => $shop->slug, 'month' => '2026-11']))
        ->assertOk();

    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');
});
