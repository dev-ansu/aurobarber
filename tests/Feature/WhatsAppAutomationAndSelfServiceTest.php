<?php

use App\Filament\Pages\WhatsAppAutomationPage;
use App\Filament\Saas\Pages\SaasWhatsAppPage;
use App\Jobs\SendAppointmentWhatsAppJob;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\Professional;
use App\Models\SaasPlan;
use App\Models\Service;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\EvolutionApiService;
use App\Services\WhatsAppNotificationService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function makeWhatsAppShop(array $overrides = []): array
{
    $plan = SaasPlan::create([
        'name' => 'Pro',
        'slug' => 'pro-'.uniqid(),
        'monthly_price' => 99.00,
        'billing_cycle_months' => 1,
        'renewal_days' => 30,
        'max_units' => 1,
        'whatsapp_enabled' => $overrides['plan_whatsapp_enabled'] ?? true,
        'is_active' => true,
    ]);
    unset($overrides['plan_whatsapp_enabled']);

    $shop = Barbershop::create(array_merge([
        'name' => 'Barbearia Central',
        'slug' => 'barbearia-central-'.uniqid(),
        'saas_plan_id' => $plan->id,
        'is_active' => true,
        'license_status' => 'active',
        'whatsapp' => '11988887777',
        'whatsapp_instance_name' => 'aurobarber_central',
        'whatsapp_status' => 'open',
        'whatsapp_connected_at' => now(),
        'whatsapp_send_confirmation' => true,
        'whatsapp_send_reminder' => true,
        'whatsapp_reminder_hours' => 2,
        'whatsapp_send_rating' => true,
        'allow_client_self_service' => true,
        'client_cancel_min_hours' => 2,
        'opening_hours' => [
            'days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            'start_time' => '08:00',
            'end_time' => '20:00',
            'slot_interval' => 30,
        ],
    ], $overrides));

    $professional = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Carlos Barber',
        'commission_rate' => 50,
        'is_active' => true,
        'work_start_time' => '08:00:00',
        'work_end_time' => '20:00:00',
    ]);

    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte Degradê',
        'price' => 45.00,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    return [$shop, $professional, $service];
}

test('evolution api service creates instance, checks state, normalizes phone and sends text', function () {
    config([
        'services.evolution.url' => 'https://evo.aurosoft.test',
        'services.evolution.api_key' => 'test-secret-key',
    ]);

    Http::fake([
        'https://evo.aurosoft.test/instance/create' => Http::response([
            'instance' => ['status' => 'connecting'],
            'qrcode' => ['base64' => 'iVBORw0KGgoAAAANSUhEUg=='],
        ], 201),
        'https://evo.aurosoft.test/instance/connectionState/*' => Http::response([
            'instance' => ['state' => 'open'],
        ], 200),
        'https://evo.aurosoft.test/message/sendText/*' => Http::response([
            'key' => ['id' => 'msg-1'],
        ], 201),
    ]);

    $service = app(EvolutionApiService::class);

    $created = $service->createOrConnectInstance('aurobarber_demo');
    expect($created['ok'])->toBeTrue()
        ->and($created['state'])->toBe('connecting')
        ->and($created['qrcode'])->toStartWith('data:image/png;base64,');

    expect($service->fetchConnectionState('aurobarber_demo'))->toBe('open');
    expect($service->normalizePhone('(11) 99999-1234'))->toBe('5511999991234');

    $sent = $service->sendText('aurobarber_demo', '(11) 99999-1234', 'Olá cliente!');
    expect($sent['ok'])->toBeTrue();

    Http::assertSent(function ($request) {
        return str_contains($request->url(), '/message/sendText/aurobarber_demo')
            && $request->hasHeader('apikey', 'test-secret-key')
            && $request['number'] === '5511999991234'
            && $request['text'] === 'Olá cliente!';
    });
});

test('whatsapp notification service sends once idempotently and respects saas plan toggle', function () {
    config([
        'services.evolution.url' => 'https://evo.aurosoft.test',
        'services.evolution.api_key' => 'test-secret-key',
    ]);

    Http::fake([
        'https://evo.aurosoft.test/message/sendText/*' => Http::response(['key' => ['id' => 'msg-1']], 201),
    ]);

    [$shop, $professional, $service] = makeWhatsAppShop();

    $appointment = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $professional->id,
        'service_id' => $service->id,
        'client_name' => 'João Silva',
        'client_phone' => '11977776666',
        'scheduled_at' => now()->addHours(4),
        'ends_at' => now()->addHours(4)->addMinutes(30),
        'status' => 'confirmed',
        'service_price' => 45.00,
        'commission_rate' => 50.00,
        'commission_amount' => 22.50,
    ]);

    $notifier = app(WhatsAppNotificationService::class);

    expect($notifier->sendAppointmentMessage($shop, $appointment, WhatsAppNotificationService::TYPE_CONFIRMATION))->toBeTrue();
    expect($appointment->fresh()->confirmation_sent_at)->not->toBeNull();

    // Segunda chamada não deve reenviar (idempotente)
    expect($notifier->sendAppointmentMessage($shop, $appointment->fresh(), WhatsAppNotificationService::TYPE_CONFIRMATION))->toBeFalse();

    Http::assertSentCount(1);

    // Plano sem WhatsApp bloqueia envio
    [$blockedShop, $prof2, $srv2] = makeWhatsAppShop(['plan_whatsapp_enabled' => false]);
    $appointment2 = Appointment::create([
        'barbershop_id' => $blockedShop->id,
        'professional_id' => $prof2->id,
        'service_id' => $srv2->id,
        'client_name' => 'Pedro',
        'client_phone' => '11966665555',
        'scheduled_at' => now()->addHours(4),
        'ends_at' => now()->addHours(4)->addMinutes(30),
        'status' => 'confirmed',
        'service_price' => 45.00,
        'commission_rate' => 50.00,
        'commission_amount' => 22.50,
    ]);

    expect($notifier->sendAppointmentMessage($blockedShop, $appointment2, WhatsAppNotificationService::TYPE_CONFIRMATION))->toBeFalse();
    Http::assertSentCount(1);
});

test('reminder command sends reminders only for upcoming appointments within window', function () {
    config([
        'services.evolution.url' => 'https://evo.aurosoft.test',
        'services.evolution.api_key' => 'test-secret-key',
    ]);

    Http::fake([
        'https://evo.aurosoft.test/message/sendText/*' => Http::response(['key' => ['id' => 'rem-1']], 201),
    ]);

    [$shop, $professional, $service] = makeWhatsAppShop(['whatsapp_reminder_hours' => 2]);

    $upcoming = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $professional->id,
        'service_id' => $service->id,
        'client_name' => 'Lucas',
        'client_phone' => '11955554444',
        'scheduled_at' => now()->addHour(),
        'ends_at' => now()->addHour()->addMinutes(30),
        'status' => 'confirmed',
        'service_price' => 45.00,
        'commission_rate' => 50.00,
        'commission_amount' => 22.50,
    ]);

    $farFuture = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $professional->id,
        'service_id' => $service->id,
        'client_name' => 'Marcos',
        'client_phone' => '11944443333',
        'scheduled_at' => now()->addHours(8),
        'ends_at' => now()->addHours(8)->addMinutes(30),
        'status' => 'confirmed',
        'service_price' => 45.00,
        'commission_rate' => 50.00,
        'commission_amount' => 22.50,
    ]);

    $this->artisan('aurobarber:send-appointment-reminders --sync')
        ->assertExitCode(0);

    expect($upcoming->fresh()->reminder_sent_at)->not->toBeNull();
    expect($farFuture->fresh()->reminder_sent_at)->toBeNull();
    Http::assertSentCount(1);
});

test('booking and checkout dispatch whatsapp jobs when barbershop is connected', function () {
    Queue::fake();

    [$shop, $professional, $service] = makeWhatsAppShop();

    $bookingDate = now()->addDays(2)->format('Y-m-d');

    // Garante que /{slug}/slots retorna JSON com horários disponíveis (aceita tanto array quanto string separada por vírgula)
    $this->getJson(route('barbershop.slots', [
        'slug' => $shop->slug,
        'date' => $bookingDate,
        'service_ids' => [$service->id],
        'professional_id' => (string) $professional->id,
    ]))
        ->assertOk()
        ->assertJsonStructure(['date', 'slots']);

    $this->getJson("/{$shop->slug}/slots?date={$bookingDate}&service_ids={$service->id}&professional_id={$professional->id}")
        ->assertOk()
        ->assertJsonStructure(['date', 'slots']);

    $response = $this->postJson(route('barbershop.book', ['slug' => $shop->slug]), [
        'service_ids' => [$service->id],
        'professional_id' => (string) $professional->id,
        'date' => $bookingDate,
        'time' => '10:00',
        'client_name' => 'Rafael Costa',
        'client_phone' => '(11) 98888-1111',
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true);

    expect($response->json('manage_url'))->toContain('/agendamento/');

    Queue::assertPushed(SendAppointmentWhatsAppJob::class, function (SendAppointmentWhatsAppJob $job) use ($shop) {
        return $job->barbershopId === $shop->id
            && $job->type === WhatsAppNotificationService::TYPE_CONFIRMATION;
    });

    $appointment = Appointment::query()->where('barbershop_id', $shop->id)->firstOrFail();

    app(CheckoutService::class)->completeAppointment($appointment, 45.00, 'pix');

    Queue::assertPushed(SendAppointmentWhatsAppJob::class, function (SendAppointmentWhatsAppJob $job) use ($shop, $appointment) {
        return $job->barbershopId === $shop->id
            && $job->appointmentId === $appointment->id
            && $job->type === WhatsAppNotificationService::TYPE_RATING;
    });
});

test('client self service allows rescheduling and cancelling within policy and blocks late changes', function () {
    [$shop, $professional, $service] = makeWhatsAppShop([
        'allow_client_self_service' => true,
        'client_cancel_min_hours' => 2,
    ]);

    $appointment = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $professional->id,
        'service_id' => $service->id,
        'client_name' => 'Bruno',
        'client_phone' => '11933332222',
        'scheduled_at' => now()->addDays(2)->setTime(10, 0),
        'ends_at' => now()->addDays(2)->setTime(10, 30),
        'status' => 'confirmed',
        'service_price' => 45.00,
        'commission_rate' => 50.00,
        'commission_amount' => 22.50,
        'reminder_sent_at' => now(),
    ]);

    // Visualização
    $this->get(route('appointment.manage.show', ['slug' => $shop->slug, 'token' => $appointment->public_token]))
        ->assertOk()
        ->assertSee('Bruno')
        ->assertSee('Corte Degradê');

    // Reagendamento
    $newDate = now()->addDays(3)->format('Y-m-d');
    $this->post(route('appointment.manage.reschedule', ['slug' => $shop->slug, 'token' => $appointment->public_token]), [
        'date' => $newDate,
        'time' => '14:00',
    ])->assertRedirect();

    $appointment->refresh();
    expect($appointment->scheduled_at->format('Y-m-d H:i'))->toBe($newDate.' 14:00')
        ->and($appointment->reminder_sent_at)->toBeNull();

    // Cancelamento
    $this->post(route('appointment.manage.cancel', ['slug' => $shop->slug, 'token' => $appointment->public_token]))
        ->assertRedirect();

    expect($appointment->fresh()->status)->toBe('cancelled');

    // Bloqueio por antecedência mínima (< 2h)
    $lateAppointment = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $professional->id,
        'service_id' => $service->id,
        'client_name' => 'Diego',
        'client_phone' => '11922221111',
        'scheduled_at' => now()->addMinutes(45),
        'ends_at' => now()->addMinutes(75),
        'status' => 'confirmed',
        'service_price' => 45.00,
        'commission_rate' => 50.00,
        'commission_amount' => 22.50,
    ]);

    $this->post(route('appointment.manage.cancel', ['slug' => $shop->slug, 'token' => $lateAppointment->public_token]))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($lateAppointment->fresh()->status)->toBe('confirmed');
});

test('whatsapp automation filament page renders and saves settings', function () {
    [$shop] = makeWhatsAppShop();

    $owner = User::factory()->create([
        'name' => 'Dono Teste',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
    ]);
    $shop->users()->attach($owner->id);

    $this->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant($shop, isQuiet: true);

    Livewire::test(WhatsAppAutomationPage::class)
        ->assertSuccessful()
        ->assertSee('Conexão do WhatsApp da Barbearia')
        ->call('saveSettings')
        ->assertHasNoErrors();
});

test('saas master can connect global system whatsapp from saas panel', function () {
    config([
        'services.evolution.url' => 'https://evo.aurosoft.test',
        'services.evolution.api_key' => 'test-secret-key',
    ]);

    Http::fake([
        'https://evo.aurosoft.test/instance/create' => Http::response([
            'instance' => ['status' => 'connecting'],
            'qrcode' => ['base64' => 'iVBORw0KGgoAAAANSUhEUg=='],
        ], 201),
        'https://evo.aurosoft.test/instance/connectionState/*' => Http::response([
            'instance' => ['state' => 'open'],
        ], 200),
    ]);

    $master = User::factory()->create([
        'name' => 'Master Admin',
        'role' => 'master_admin',
    ]);

    $this->actingAs($master);

    Livewire::test(SaasWhatsAppPage::class)
        ->assertSuccessful()
        ->set('data.instance_name', 'aurosoft_sistema')
        ->call('connectSystemWhatsApp')
        ->assertSet('connectionStatus', 'connecting')
        ->call('refreshStatus')
        ->assertSet('connectionStatus', 'open');

    expect(app(EvolutionApiService::class)->resolveSystemInstance())->toBe('aurosoft_sistema');
});
