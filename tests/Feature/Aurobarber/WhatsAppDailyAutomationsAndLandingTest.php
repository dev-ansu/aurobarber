<?php

declare(strict_types=1);

use App\Filament\Pages\ClientRetentionPage;
use App\Filament\Pages\ClubManagementPage;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\CashMovement;
use App\Models\ClubPlan;
use App\Models\Professional;
use App\Models\SaasPlan;
use App\Models\Service;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('landing page displays 14-day trial and highlights whatsapp automation and club', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('WhatsApp Automático')
        ->assertSee('Clube de Assinatura')
        ->assertSee('14 dias')
        ->assertDontSee('teste grátis de 7 dias');
});

test('send birthday messages command sends once per day for opted-in connected barbershops', function () {
    config([
        'services.evolution.url' => 'https://evolution.example.test',
        'services.evolution.api_key' => 'test-key',
    ]);

    Http::fake([
        'https://evolution.example.test/message/sendText/*' => Http::response(['key' => ['id' => 'msg-1']], 200),
    ]);

    $shop = Barbershop::create([
        'name' => 'Barbearia Aniversário',
        'slug' => 'barbearia-aniversario',
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addDays(30),
        'has_unrestricted_access' => true,
        'whatsapp_status' => 'open',
        'whatsapp_instance_name' => 'aurobarber_aniversario',
        'whatsapp_auto_birthday' => true,
    ]);

    $birthdayClient = BarbershopClient::create([
        'barbershop_id' => $shop->id,
        'name' => 'Carlos Aniversariante',
        'phone' => '85999112233',
        'birth_date' => now()->subYears(28)->toDateString(),
    ]);

    BarbershopClient::create([
        'barbershop_id' => $shop->id,
        'name' => 'Outro Dia',
        'phone' => '85999445566',
        'birth_date' => now()->addDays(3)->subYears(25)->toDateString(),
    ]);

    $this->artisan('aurobarber:send-birthday-messages')
        ->expectsOutput('Mensagens de aniversário enviadas: 1.')
        ->assertSuccessful();

    // Segunda execução no mesmo dia deve ser idempotente (0 envios)
    $this->artisan('aurobarber:send-birthday-messages')
        ->expectsOutput('Mensagens de aniversário enviadas: 0.')
        ->assertSuccessful();

    expect($birthdayClient->fresh()->last_retention_contact_at)->not->toBeNull();
    Http::assertSentCount(1);
});

test('send daily owner summary command sends financial closing once per day', function () {
    config([
        'services.evolution.url' => 'https://evolution.example.test',
        'services.evolution.api_key' => 'test-key',
    ]);

    Http::fake([
        'https://evolution.example.test/message/sendText/*' => Http::response(['key' => ['id' => 'msg-summary']], 200),
    ]);

    $owner = User::create([
        'name' => 'Dono Resumo',
        'email' => 'dono-resumo@example.test',
        'phone' => '85988001122',
        'password' => 'password',
        'role' => 'owner',
        'is_active' => true,
    ]);

    $shop = Barbershop::create([
        'name' => 'Barbearia Resumo',
        'slug' => 'barbearia-resumo',
        'owner_id' => $owner->id,
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addDays(30),
        'has_unrestricted_access' => true,
        'whatsapp_status' => 'open',
        'whatsapp_instance_name' => 'aurobarber_resumo',
        'whatsapp_daily_owner_summary' => true,
    ]);

    $prof = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'João',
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
        'professional_id' => $prof->id,
        'service_id' => $service->id,
        'service_price' => 50,
        'products_total' => 25,
        'commission_rate' => 50,
        'commission_amount' => 25,
        'scheduled_at' => now()->setTime(10, 0),
        'ends_at' => now()->setTime(10, 30),
        'client_name' => 'Cliente Hoje',
        'client_phone' => '85988112233',
        'status' => 'completed',
    ]);

    CashMovement::create([
        'barbershop_id' => $shop->id,
        'type' => 'inflow',
        'description' => 'Corte + Pomada',
        'amount' => 75,
        'payment_method' => 'pix',
        'date' => now()->toDateString(),
    ]);

    $this->artisan('aurobarber:send-daily-owner-summary')
        ->expectsOutput('Resumos diários enviados: 1.')
        ->assertSuccessful();

    // Segunda execução no mesmo dia deve ser idempotente (0 envios)
    $this->artisan('aurobarber:send-daily-owner-summary')
        ->expectsOutput('Resumos diários enviados: 0.')
        ->assertSuccessful();

    expect($shop->fresh()->whatsapp_owner_summary_last_sent_date?->toDateString())->toBe(now()->toDateString());
    Http::assertSentCount(1);
});

test('saas pricing ladder has solo plan with 1 professional limit and accurate annual copy', function () {
    $plans = SaasPlan::query()->where('is_active', true)->orderBy('sort_order')->get();

    expect($plans->pluck('slug')->all())->toBe(['solo', 'mensal', 'semestral', 'anual']);

    $solo = $plans->firstWhere('slug', 'solo');
    $anual = $plans->firstWhere('slug', 'anual');

    expect((float) $solo->monthly_price)->toBe(49.90)
        ->and($solo->max_professionals)->toBe(1)
        ->and($solo->whatsapp_enabled)->toBeFalse()
        ->and($anual->description)->not->toContain('2 meses grátis')
        ->and($anual->description)->toContain('240');

    $shop = Barbershop::create([
        'name' => 'Barbearia Solo',
        'slug' => 'barbearia-solo',
        'saas_plan_id' => $solo->id,
        'is_active' => true,
    ]);

    expect($shop->getAllowedProfessionals())->toBe(1)
        ->and($shop->canAddProfessional())->toBeTrue();

    Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Barbeiro Único',
        'is_active' => true,
    ]);

    expect($shop->fresh()->canAddProfessional())->toBeFalse()
        ->and($shop->fresh()->canUseClubFeature())->toBeFalse()
        ->and($shop->fresh()->canUseWhatsAppAutomation())->toBeFalse();

    $equipe = $plans->firstWhere('slug', 'mensal');
    $semestral = $plans->firstWhere('slug', 'semestral');

    $shop->update(['saas_plan_id' => $equipe->id]);
    expect($shop->fresh()->canAddProfessional())->toBeTrue()
        ->and($shop->fresh()->canUseClubFeature())->toBeTrue()
        ->and($shop->fresh()->canUseWhatsAppAutomation())->toBeFalse();

    $shop->update(['saas_plan_id' => $semestral->id]);
    expect($shop->fresh()->canUseWhatsAppAutomation())->toBeTrue();
});

test('solo plan blocks club creation and manual retention whatsapp via evolution api', function () {
    Http::fake();

    $solo = SaasPlan::query()->where('slug', 'solo')->firstOrFail();
    $owner = User::create([
        'name' => 'Dono Solo',
        'email' => 'dono-solo-lock@example.test',
        'password' => 'password',
        'role' => 'owner',
        'is_active' => true,
    ]);
    $shop = Barbershop::create([
        'name' => 'Barbearia Solo Travada',
        'slug' => 'barbearia-solo-travada',
        'owner_id' => $owner->id,
        'saas_plan_id' => $solo->id,
        'is_active' => true,
        'whatsapp_status' => 'open',
        'whatsapp_instance_name' => 'aurobarber_solo_travada',
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $client = BarbershopClient::create([
        'barbershop_id' => $shop->id,
        'name' => 'Cliente Sumido',
        'phone' => '85999001122',
        'last_visit_at' => now()->subDays(40),
    ]);

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($owner);

    $clubPage = new ClubManagementPage;
    $clubPage->planName = 'Plano Proibido';
    $clubPage->planMonthlyPrice = '99.90';
    $clubPage->createPlan();

    expect(ClubPlan::query()->where('barbershop_id', $shop->id)->count())->toBe(0);

    $retentionPage = new ClientRetentionPage;
    $retentionPage->sendRetentionWhatsApp($client->id, 'reactivation');

    Http::assertNothingSent();
});

test('barbershop public page renders search, category filters, service image, and club whatsapp cta', function () {
    $equipe = SaasPlan::query()->where('slug', 'mensal')->firstOrFail();

    $shop = Barbershop::create([
        'name' => 'Barbearia Vitrine Pro',
        'slug' => 'vitrine-pro',
        'saas_plan_id' => $equipe->id,
        'whatsapp' => '85999887766',
        'is_active' => true,
    ]);

    Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte Degradê',
        'category' => 'cabelo',
        'image_url' => 'services/corte-degrade.webp',
        'price' => 45,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Barboterapia',
        'category' => 'barba',
        'price' => 35,
        'duration_minutes' => 25,
        'is_active' => true,
    ]);

    ClubPlan::create([
        'barbershop_id' => $shop->id,
        'name' => 'Clube Corte Ilimitado',
        'description' => 'Cortes ilimitados de segunda a quinta.',
        'monthly_price' => 119.90,
        'billing_cycle_days' => 30,
        'is_active' => true,
    ]);

    $this->get('/vitrine-pro')
        ->assertOk()
        ->assertSee('Buscar serviço')
        ->assertSee('Cabelo')
        ->assertSee('Barba')
        ->assertSee('corte-degrade.webp')
        ->assertSee('Clube de Assinatura')
        ->assertSee('Clube Corte Ilimitado')
        ->assertSee('Quero saber mais no WhatsApp')
        ->assertSee('api.whatsapp.com/send?phone=5585999887766');
});
