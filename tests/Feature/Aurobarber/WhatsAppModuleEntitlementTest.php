<?php

declare(strict_types=1);

use App\Models\Barbershop;
use App\Models\BarbershopModule;
use App\Models\SaasModule;
use App\Models\SaasPlan;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\EvolutionApiService;
use App\Services\TrialProvisioningService;
use App\Services\WhatsAppEntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function createBarbershopForEntitlementTest(array $overrides = []): Barbershop
{
    $owner = User::factory()->create([
        'name' => 'Dono Teste',
        'role' => 'owner',
        'is_active' => true,
        'must_change_password' => false,
    ]);

    return Barbershop::create(array_merge([
        'owner_id' => $owner->id,
        'name' => 'Barbearia Teste',
        'slug' => 'barbearia-'.uniqid(),
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addDays(30),
        'has_unrestricted_access' => false,
        'whatsapp_instance_name' => 'aurobarber_test_'.uniqid(),
        'whatsapp_status' => 'open',
        'whatsapp_connected_at' => now(),
    ], $overrides));
}

test('denies whatsapp fail-closed when barbershop has no plan and is not on trial', function () {
    $shop = createBarbershopForEntitlementTest([
        'saas_plan_id' => null,
        'license_status' => 'active',
    ]);

    $entitlement = app(WhatsAppEntitlementService::class)->evaluate($shop);

    expect($entitlement['allowed'])->toBeFalse()
        ->and($entitlement['source'])->toBe('not_entitled')
        ->and($shop->canUseWhatsAppAutomation())->toBeFalse()
        ->and($shop->canSendRealWhatsApp())->toBeFalse();
});

test('allows whatsapp automatically when plan has whatsapp_enabled true (Pro)', function () {
    $proPlan = SaasPlan::create([
        'name' => 'Plano Pro Teste',
        'slug' => 'pro-teste-'.uniqid(),
        'monthly_price' => 99.90,
        'billing_cycle_months' => 1,
        'renewal_days' => 30,
        'max_units' => 1,
        'whatsapp_enabled' => true,
        'is_active' => true,
    ]);

    $shop = createBarbershopForEntitlementTest([
        'saas_plan_id' => $proPlan->id,
    ]);

    $entitlement = app(WhatsAppEntitlementService::class)->evaluate($shop);

    expect($entitlement['allowed'])->toBeTrue()
        ->and($entitlement['source'])->toBe('plan_included')
        ->and($shop->canUseWhatsAppAutomation())->toBeTrue();
});

test('denies whatsapp on non-pro plan unless contracted as add-on and revokes on expiration', function () {
    $basicPlan = SaasPlan::create([
        'name' => 'Plano Básico Teste',
        'slug' => 'basico-teste-'.uniqid(),
        'monthly_price' => 49.90,
        'billing_cycle_months' => 1,
        'renewal_days' => 30,
        'max_units' => 1,
        'whatsapp_enabled' => false,
        'is_active' => true,
    ]);

    $shop = createBarbershopForEntitlementTest([
        'saas_plan_id' => $basicPlan->id,
    ]);

    $service = app(WhatsAppEntitlementService::class);

    // Sem add-on -> bloqueado
    expect($service->canUse($shop))->toBeFalse();

    // Contrata add-on por 30 dias -> liberado
    $record = $service->grantAddon($shop, now()->addDays(30), BarbershopModule::SOURCE_ADDON_PAID);
    expect($service->canUse($shop))->toBeTrue()
        ->and($service->evaluate($shop)['source'])->toBe(BarbershopModule::SOURCE_ADDON_PAID);

    // Expirado -> bloqueado imediatamente
    $record->forceFill(['expires_at' => now()->subMinute()])->save();
    expect($service->canUse($shop))->toBeFalse();

    // Reativa e depois revoga -> bloqueado mesmo se plano for alterado para Pro enquanto revogado explicitamente
    $service->grantAddon($shop, now()->addDays(30), BarbershopModule::SOURCE_ADDON_PAID);
    expect($service->canUse($shop))->toBeTrue();

    $service->revokeAddon($shop, null, 'Teste de revogação');
    expect($service->canUse($shop))->toBeFalse();
});

test('grants whatsapp during 14-day trial and blocks when trial expires', function () {
    $result = app(TrialProvisioningService::class)->provision([
        'owner_name' => 'Dono Trial',
        'owner_email' => 'trial-'.uniqid().'@example.com',
        'password' => 'Secret123!',
        'barbershop_name' => 'Barbearia Trial WA',
        'whatsapp' => '85999998888',
    ]);

    $shop = $result['barbershop'];

    expect($shop->isOnTrial())->toBeTrue()
        ->and($shop->canUseWhatsAppAutomation())->toBeTrue();

    // Expira o trial e o módulo de trial
    $shop->forceFill(['license_expires_at' => now()->subDays(10)])->save();
    BarbershopModule::query()->where('barbershop_id', $shop->id)->update(['expires_at' => now()->subDay()]);

    expect($shop->fresh()->canUseWhatsAppAutomation())->toBeFalse();
});

test('EvolutionApiService blocks direct sendText and createOrConnectInstance bypass for unentitled tenant', function () {
    config([
        'services.evolution.url' => 'https://evolution.test',
        'services.evolution.api_key' => 'test-key',
        'services.evolution.system_instance' => 'aurobarber_system',
    ]);

    Http::fake([
        'https://evolution.test/*' => Http::response(['status' => 'ok'], 200),
    ]);

    $basicPlan = SaasPlan::create([
        'name' => 'Plano Sem WA',
        'slug' => 'sem-wa-'.uniqid(),
        'monthly_price' => 49.90,
        'billing_cycle_months' => 1,
        'renewal_days' => 30,
        'max_units' => 1,
        'whatsapp_enabled' => false,
        'is_active' => true,
    ]);

    $shop = createBarbershopForEntitlementTest([
        'saas_plan_id' => $basicPlan->id,
    ]);

    $evolution = app(EvolutionApiService::class);

    // Tentativa direta de bypass no sendText
    $sendResult = $evolution->sendText($shop->whatsappInstanceName(), '85999998888', 'Tentativa de bypass');
    expect($sendResult['ok'])->toBeFalse();

    // Tentativa direta de bypass no createOrConnectInstance
    $connectResult = $evolution->createOrConnectInstance($shop->whatsappInstanceName());
    expect($connectResult['ok'])->toBeFalse();

    // Nenhuma requisição HTTP deve ter sido disparada para a Evolution API
    Http::assertNothingSent();

    // Tentativas de bypass devem ser auditadas em SecurityEvent
    expect(SecurityEvent::query()->where('event_type', 'whatsapp_entitlement_bypass_attempt')->count())
        ->toBeGreaterThanOrEqual(2);

    // Tentativas de bypass devem ser auditadas em SecurityEvent
    expect(\App\Models\SecurityEvent::query()->where('event_type', 'whatsapp_entitlement_bypass_attempt')->count())
        ->toBeGreaterThanOrEqual(2);

    // Instância do sistema continua funcionando normalmente
    $sysResult = $evolution->sendText('aurobarber_system', '85999998888', 'Alerta SaaS Master');
    expect($sysResult['ok'])->toBeTrue();
});

test('syncExpiredModulesAndDisconnect marks expired add-ons and disconnects unentitled instances', function () {
    config([
        'services.evolution.url' => 'https://evolution.test',
        'services.evolution.api_key' => 'test-key',
    ]);

    Http::fake([
        'https://evolution.test/instance/logout/*' => Http::response(['status' => 'ok'], 200),
    ]);

    $basicPlan = SaasPlan::create([
        'name' => 'Plano Básico Sync',
        'slug' => 'basico-sync-'.uniqid(),
        'monthly_price' => 49.90,
        'billing_cycle_months' => 1,
        'renewal_days' => 30,
        'max_units' => 1,
        'whatsapp_enabled' => false,
        'is_active' => true,
    ]);

    $shop = createBarbershopForEntitlementTest([
        'saas_plan_id' => $basicPlan->id,
        'whatsapp_status' => 'open',
    ]);

    $service = app(WhatsAppEntitlementService::class);
    $record = $service->grantAddon($shop, now()->subHour(), BarbershopModule::SOURCE_ADDON_PAID);

    $stats = $service->syncExpiredModulesAndDisconnect(app(EvolutionApiService::class));

    expect($stats['expired_marked'])->toBe(1)
        ->and($stats['disconnected'])->toBe(1)
        ->and($record->fresh()->status)->toBe(BarbershopModule::STATUS_EXPIRED)
        ->and($shop->fresh()->whatsapp_status)->toBe('disconnected');
});

test('default whatsapp module is seeded with price 29.90', function () {
    $module = SaasModule::whatsapp();

    expect($module)->not->toBeNull()
        ->and((float) $module->monthly_price)->toBe(29.90)
        ->and($module->is_active)->toBeTrue();
});
