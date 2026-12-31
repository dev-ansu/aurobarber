<?php

declare(strict_types=1);

use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\ClientSubscription;
use App\Models\ClubPlan;
use App\Models\SaasSatisfactionSurvey;
use App\Models\SecurityEvent;
use App\Services\SaasMasterAlertService;
use App\Services\SensitiveClientData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('adds Cross-Origin-Opener-Policy and X-Permitted-Cross-Domain-Policies headers', function () {
    $response = $this->get('/termos');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
});

it('displays active club subscription in client portal using expires_at and plan relation', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia Clube Portal',
        'slug' => 'clube-portal-'.uniqid(),
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addMonth(),
        'club_enabled' => true,
    ]);

    $plan = ClubPlan::create([
        'barbershop_id' => $shop->id,
        'name' => 'Plano Barba & Cabelo VIP',
        'monthly_price' => 119.90,
        'billing_cycle_days' => 30,
        'monthly_limit' => 4,
        'is_active' => true,
    ]);

    $phone = '11988887777';
    $phoneHash = SensitiveClientData::phoneHash($phone);

    $client = BarbershopClient::create([
        'barbershop_id' => $shop->id,
        'name' => 'Lucas Assinante',
        'phone' => $phone,
        'phone_hash' => $phoneHash,
    ]);

    ClientSubscription::create([
        'barbershop_id' => $shop->id,
        'barbershop_client_id' => $client->id,
        'club_plan_id' => $plan->id,
        'status' => 'active',
        'started_at' => now()->subDays(5),
        'expires_at' => now()->addDays(25),
    ]);

    $response = $this->withSession([
        "client_portal.{$shop->id}" => [
            'phone_hash' => $phoneHash,
            'phone' => $phone,
            'name' => 'Lucas Assinante',
            'verified_at' => now()->toIso8601String(),
        ],
    ])->get("/{$shop->slug}/meus-agendamentos");

    $response->assertOk()
        ->assertSee('Plano Barba &amp; Cabelo VIP', false)
        ->assertSee('0 / 4');
});

it('notifies saas master only once when a satisfaction survey is submitted', function () {
    Http::fake();

    $shop = Barbershop::create([
        'name' => 'Barbearia Pesquisa',
        'slug' => 'pesquisa-'.uniqid(),
        'is_active' => true,
    ]);

    $survey = SaasSatisfactionSurvey::create([
        'barbershop_id' => $shop->id,
        'token' => bin2hex(random_bytes(16)),
        'status' => SaasSatisfactionSurvey::STATUS_PENDING,
        'expires_at' => now()->addDays(7),
    ]);

    $mock = Mockery::mock(SaasMasterAlertService::class);
    $mock->shouldReceive('notifySurveyAnswered')->once();
    app()->instance(SaasMasterAlertService::class, $mock);

    $response = $this->post("/avaliar-aurobarber/{$survey->token}", [
        'rating' => 5,
        'respondent_name' => 'João Dono',
        'comment' => 'Excelente sistema!',
        'allow_public_display' => true,
    ]);

    $response->assertRedirect("/avaliar-aurobarber/{$survey->token}");
});

it('logs a high severity security event on invalid sso signature', function () {
    $this->get('/sso/invalid-token-123')->assertForbidden();

    $event = SecurityEvent::query()
        ->where('event_type', 'sso_invalid_signature')
        ->latest('id')
        ->first();

    expect($event)->not->toBeNull()
        ->and($event->severity)->toBe('high');
});
