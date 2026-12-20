<?php

declare(strict_types=1);

use App\Filament\Pages\Tenancy\RegisterBarbershop;
use App\Filament\Resources\UserResource;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\CashMovement;
use App\Models\ClientSubscription;
use App\Models\ClubPlan;
use App\Models\Product;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Services\EvolutionApiService;
use App\Services\WhatsAppNotificationService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('provisiona e reseta completamente o ambiente de demonstracao com usuarios e dados realistas', function () {
    $this->artisan('aurobarber:seed-demo-barbershop --reset')
        ->assertSuccessful();

    $demo = Barbershop::query()->where('slug', 'demo')->firstOrFail();
    $owner = User::query()->where('email', config('demo.owner_email'))->firstOrFail();
    $barber = User::query()->where('email', config('demo.barber_email'))->firstOrFail();

    expect($demo->isDemo())->toBeTrue()
        ->and($owner->isDemoAccount())->toBeTrue()
        ->and($barber->isDemoAccount())->toBeTrue()
        ->and($owner->canAccessTenant($demo))->toBeTrue()
        ->and($barber->canAccessTenant($demo))->toBeTrue()
        ->and(Professional::where('barbershop_id', $demo->id)->count())->toBe(3)
        ->and(Service::where('barbershop_id', $demo->id)->count())->toBe(6)
        ->and(Product::where('barbershop_id', $demo->id)->count())->toBe(4)
        ->and(BarbershopClient::where('barbershop_id', $demo->id)->count())->toBe(6)
        ->and(ClubPlan::where('barbershop_id', $demo->id)->count())->toBe(2)
        ->and(ClientSubscription::where('barbershop_id', $demo->id)->count())->toBe(2)
        ->and(Appointment::where('barbershop_id', $demo->id)->count())->toBe(4)
        ->and(CashMovement::where('barbershop_id', $demo->id)->count())->toBe(2);

    // Simular "bagunca" feita por visitantes na demo
    $demo->update(['name' => 'Barbearia Baguncada', 'whatsapp_status' => 'open']);
    $owner->forceFill(['password' => Hash::make('SenhaErrada999!'), 'has_email_authentication' => true])->save();

    $extraUser = User::factory()->create([
        'name' => 'Visitante Extra',
        'barbershop_id' => $demo->id,
        'role' => 'receptionist',
    ]);
    $demo->users()->attach($extraUser->id, ['role' => 'receptionist', 'is_primary' => false]);

    Service::create([
        'barbershop_id' => $demo->id,
        'name' => 'Servico Spam',
        'price' => 999,
        'duration_minutes' => 10,
        'is_active' => true,
    ]);

    // Rodar reset completo
    $this->artisan('aurobarber:seed-demo-barbershop --reset')
        ->assertSuccessful();

    $demo->refresh();
    $owner->refresh();

    expect($demo->name)->toBe('Barbearia AuroBarber Demo')
        ->and($demo->whatsapp_status)->toBe('disconnected')
        ->and(Hash::check((string) config('demo.owner_password'), $owner->password))->toBeTrue()
        ->and((bool) $owner->has_email_authentication)->toBeFalse()
        ->and(User::find($extraUser->id))->toBeNull()
        ->and(Service::where('barbershop_id', $demo->id)->where('name', 'Servico Spam')->exists())->toBeFalse()
        ->and(Service::where('barbershop_id', $demo->id)->count())->toBe(6);
});

it('permite autologin seguro via POST e via link assinado, bloqueando link sem assinatura', function () {
    $this->artisan('aurobarber:seed-demo-barbershop --reset')
        ->assertSuccessful();

    $this->get('/demo/painel')
        ->assertOk()
        ->assertSee('Entrar como Proprietário');

    // GET sem assinatura e bloqueado
    $this->get('/demo/acesso?perfil=owner')
        ->assertForbidden();

    $demo = Barbershop::query()->where('slug', 'demo')->firstOrFail();

    // Link assinado faz login direto como proprietario
    $signedUrl = URL::signedRoute('demo.signed-login', ['perfil' => 'owner']);
    $this->get($signedUrl)
        ->assertRedirect($demo->panelUrl());

    expect(auth()->check())->toBeTrue()
        ->and(auth()->user()->email)->toBe(config('demo.owner_email'));

    // POST com perfil barber troca a sessao para o barbeiro demo
    $this->post('/demo/entrar', ['perfil' => 'barber'])
        ->assertRedirect($demo->panelUrl());

    expect(auth()->check())->toBeTrue()
        ->and(auth()->user()->email)->toBe(config('demo.barber_email'));
});

it('bloqueia 100% qualquer chamada real a Evolution API no ambiente de demonstracao', function () {
    config([
        'services.evolution.url' => 'https://evolution.example.test',
        'services.evolution.api_key' => 'test-key',
    ]);
    Http::fake();

    $this->artisan('aurobarber:seed-demo-barbershop --reset')
        ->assertSuccessful();

    $demo = Barbershop::query()->where('slug', 'demo')->firstOrFail();

    // Mesmo forcando status conectado no banco, demo nunca pode enviar WhatsApp real
    $demo->forceFill([
        'whatsapp_status' => 'open',
        'whatsapp_instance_name' => Barbershop::demoInstanceName(),
        'whatsapp_send_confirmation' => true,
        'whatsapp_send_reminder' => true,
        'whatsapp_send_rating' => true,
        'whatsapp_auto_birthday' => true,
        'whatsapp_daily_owner_summary' => true,
    ])->save();

    expect($demo->canSendRealWhatsApp())->toBeFalse();

    $evolution = app(EvolutionApiService::class);
    $instance = Barbershop::demoInstanceName();

    expect($evolution->createOrConnectInstance($instance)['ok'])->toBeFalse()
        ->and($evolution->connectInstance($instance)['ok'])->toBeFalse()
        ->and($evolution->sendText($instance, '85999990001', 'Teste')['ok'])->toBeFalse()
        ->and($evolution->fetchConnectionState($instance))->toBe('disconnected')
        ->and($evolution->logoutInstance($instance))->toBeFalse();

    $appointment = Appointment::where('barbershop_id', $demo->id)->firstOrFail();
    $sent = app(WhatsAppNotificationService::class)
        ->sendAppointmentMessage($demo, $appointment, WhatsAppNotificationService::TYPE_CONFIRMATION);

    expect($sent)->toBeFalse();

    $this->artisan('aurobarber:send-appointment-reminders --sync')->assertSuccessful();
    $this->artisan('aurobarber:send-birthday-messages')->assertSuccessful();
    $this->artisan('aurobarber:send-daily-owner-summary')->assertSuccessful();

    Http::assertNothingSent();
});

it('aplica travas anti-abuso para conta demo, filiais, usuarios e comprovantes SaaS', function () {
    Notification::fake();

    $this->artisan('aurobarber:seed-demo-barbershop --reset')
        ->assertSuccessful();

    $demo = Barbershop::query()->where('slug', 'demo')->firstOrFail();
    $owner = User::query()->where('email', config('demo.owner_email'))->firstOrFail();
    $barber = User::query()->where('email', config('demo.barber_email'))->firstOrFail();

    // Reset de senha por e-mail ignorado para conta demo
    $owner->sendPasswordResetNotification('fake-token');
    Notification::assertNothingSent();

    $this->actingAs($owner);

    // Nao pode abrir registro de nova filial
    expect(RegisterBarbershop::canView())->toBeFalse();

    // Nao pode editar ou excluir contas demo pelo UserResource
    expect(UserResource::canEdit($owner))->toBeFalse()
        ->and(UserResource::canDelete($owner))->toBeFalse()
        ->and(UserResource::canEdit($barber))->toBeFalse()
        ->and(UserResource::canDelete($barber))->toBeFalse();

    // Nao pode enviar comprovante PIX para a barbearia demo
    $this->post('/painel/'.$demo->id.'/assinatura/comprovante')
        ->assertForbidden();
});

it('impede absolutamente que conta demo acesse qualquer outra barbearia real mesmo com vinculo acidental', function () {
    $this->artisan('aurobarber:seed-demo-barbershop --reset')
        ->assertSuccessful();

    $marinho = Barbershop::create([
        'name' => 'Barbearia Marinho',
        'slug' => 'marinho',
        'schema_name' => 'tenant_marinho',
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addMonths(6),
    ]);

    $demoOwner = User::query()->where('email', config('demo.owner_email'))->firstOrFail();

    // Mesmo forçando um vínculo acidental no pivot barbershop_user, canAccessTenant DEVE negar
    $demoOwner->barbershops()->syncWithoutDetaching([$marinho->id => ['role' => 'owner']]);

    expect($demoOwner->canAccessTenant($marinho))->toBeFalse();

    $adminPanel = Filament::getPanel('admin');
    $tenants = collect($demoOwner->getTenants($adminPanel))->pluck('slug')->all();
    expect($tenants)->toBe(['demo']);

    // Tentar acessar /painel/{id} de outra barbearia estando logado como demo e bloqueado por anti-IDOR (403)
    $this->actingAs($demoOwner)
        ->get($marinho->panelUrl())
        ->assertForbidden();
});
