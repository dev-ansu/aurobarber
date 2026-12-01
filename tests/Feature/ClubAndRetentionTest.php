<?php

use App\Filament\Pages\ClientRetentionPage;
use App\Filament\Pages\ClubManagementPage;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\CashMovement;
use App\Models\ClientSubscription;
use App\Models\ClubPlan;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Services\CheckoutService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function makeClubShop(): array
{
    $shop = Barbershop::create([
        'name' => 'Barbearia Clube',
        'slug' => 'barbearia-clube-'.uniqid(),
        'is_active' => true,
        'license_status' => 'active',
        'whatsapp_instance_name' => 'aurobarber_clube',
        'whatsapp_status' => 'open',
        'whatsapp_connected_at' => now(),
        'return_reminder_days' => 30,
    ]);

    $owner = User::factory()->create([
        'name' => 'Dono Clube',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
    ]);
    $shop->users()->attach($owner->id);

    $professional = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'João Barbeiro',
        'commission_rate' => 50.00,
        'is_active' => true,
    ]);

    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte Masculino',
        'price' => 45.00,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    return [$shop, $owner, $professional, $service];
}

test('club management page creates plan, activates subscription with cash inflow and renews', function () {
    [$shop, $owner, $professional, $service] = makeClubShop();

    $client = BarbershopClient::create([
        'barbershop_id' => $shop->id,
        'name' => 'Henrique VIP',
        'phone' => '85991112222',
    ]);

    $this->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant($shop, isQuiet: true);

    Livewire::test(ClubManagementPage::class)
        ->assertSuccessful()
        ->set('planName', 'Clube Corte Ilimitado')
        ->set('planMonthlyPrice', '99.90')
        ->set('planCycleDays', 30)
        ->set('planCommissionValue', '30.00')
        ->call('createPlan')
        ->assertHasNoErrors();

    $plan = ClubPlan::query()->where('barbershop_id', $shop->id)->firstOrFail();
    expect($plan->name)->toBe('Clube Corte Ilimitado')
        ->and((float) $plan->monthly_price)->toBe(99.90);

    Livewire::test(ClubManagementPage::class)
        ->set('selectedClientId', $client->id)
        ->set('selectedPlanId', $plan->id)
        ->set('subscriptionPaymentMethod', 'pix')
        ->set('registerCashInflow', true)
        ->call('createSubscription')
        ->assertHasNoErrors();

    $sub = ClientSubscription::query()->where('barbershop_id', $shop->id)->firstOrFail();
    expect($sub->isCurrentlyActive())->toBeTrue();
    expect((float) CashMovement::query()->where('barbershop_id', $shop->id)->sum('amount'))->toBe(99.90);

    // Renovar soma mais 30 dias e registra nova entrada
    $oldExpiry = $sub->expires_at->copy();
    Livewire::test(ClubManagementPage::class)
        ->call('renewSubscription', $sub->id);

    expect($sub->fresh()->expires_at->toDateString())->toBe($oldExpiry->addDays(30)->toDateString())
        ->and((float) CashMovement::query()->where('barbershop_id', $shop->id)->sum('amount'))->toBe(199.80);
});

test('checkout recognizes active club subscription, zeroes service charge and preserves barber commission', function () {
    [$shop, $owner, $professional, $service] = makeClubShop();

    $client = BarbershopClient::create([
        'barbershop_id' => $shop->id,
        'name' => 'Mateus Clube',
        'phone' => '85992223333',
    ]);

    $plan = ClubPlan::create([
        'barbershop_id' => $shop->id,
        'name' => 'Clube Mensal',
        'monthly_price' => 100.00,
        'billing_cycle_days' => 30,
        'monthly_limit' => 1,
        'included_service_ids' => [$service->id],
        'commission_service_value' => 30.00,
        'is_active' => true,
    ]);

    $sub = ClientSubscription::create([
        'barbershop_id' => $shop->id,
        'barbershop_client_id' => $client->id,
        'club_plan_id' => $plan->id,
        'status' => 'active',
        'started_at' => now()->toDateString(),
        'expires_at' => now()->addDays(25)->toDateString(),
    ]);

    $appointment1 = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $professional->id,
        'service_id' => $service->id,
        'client_name' => 'Mateus Clube',
        'client_phone' => '85992223333',
        'scheduled_at' => now(),
        'ends_at' => now()->addMinutes(30),
        'status' => 'confirmed',
        'service_price' => 45.00,
        'commission_rate' => 50.00,
        'commission_amount' => 22.50,
    ]);

    $this->actingAs($owner);
    $charged1 = app(CheckoutService::class)->completeAppointment($appointment1, 45.00, 'pix');

    $appointment1->refresh();
    expect($charged1)->toBe(0.0)
        ->and($appointment1->covered_by_club)->toBeTrue()
        ->and($appointment1->client_subscription_id)->toBe($sub->id)
        ->and($appointment1->payment_method)->toBe('club')
        ->and((float) $appointment1->service_price)->toBe(0.0)
        ->and((float) $appointment1->commission_amount)->toBe(15.0) // 50% de R$ 30,00 (commission_service_value)
        ->and(CashMovement::query()->where('barbershop_id', $shop->id)->count())->toBe(0);

    // 2º atendimento excede monthly_limit=1 -> cobra normalmente
    $appointment2 = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $professional->id,
        'service_id' => $service->id,
        'client_name' => 'Mateus Clube',
        'client_phone' => '85992223333',
        'scheduled_at' => now()->addHour(),
        'ends_at' => now()->addMinutes(90),
        'status' => 'confirmed',
        'service_price' => 45.00,
        'commission_rate' => 50.00,
        'commission_amount' => 22.50,
    ]);

    $charged2 = app(CheckoutService::class)->completeAppointment($appointment2, 45.00, 'pix');
    expect($charged2)->toBe(45.0)
        ->and($appointment2->fresh()->covered_by_club)->toBeFalse();
});

test('client retention page lists inactive clients and upcoming birthdays and sends whatsapp', function () {
    config([
        'services.evolution.url' => 'https://evo.aurosoft.test',
        'services.evolution.api_key' => 'test-key',
    ]);

    Http::fake([
        'https://evo.aurosoft.test/message/sendText/*' => Http::response(['key' => ['id' => 'ret-1']], 201),
    ]);

    [$shop, $owner] = makeClubShop();

    $inactive = BarbershopClient::create([
        'barbershop_id' => $shop->id,
        'name' => 'Cliente Sumido',
        'phone' => '85993334444',
        'total_visits' => 4,
        'last_visit_at' => now()->subDays(45),
    ]);

    $birthday = BarbershopClient::create([
        'barbershop_id' => $shop->id,
        'name' => 'Aniversariante Hoje',
        'phone' => '85994445555',
        'birth_date' => now()->subYears(28)->toDateString(),
        'last_visit_at' => now()->subDays(5),
    ]);

    $this->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant($shop, isQuiet: true);

    Livewire::test(ClientRetentionPage::class)
        ->assertSuccessful()
        ->assertSee('Cliente Sumido')
        ->assertSee('Aniversariante Hoje')
        ->call('sendRetentionWhatsApp', $inactive->id, 'reactivation')
        ->call('sendRetentionWhatsApp', $birthday->id, 'birthday');

    expect($inactive->fresh()->last_retention_contact_at)->not->toBeNull()
        ->and($birthday->fresh()->last_retention_contact_at)->not->toBeNull();

    Http::assertSentCount(2);
});
