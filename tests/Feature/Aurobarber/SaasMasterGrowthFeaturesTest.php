<?php

declare(strict_types=1);

use App\Filament\Saas\Pages\SaasDashboard;
use App\Filament\Saas\Resources\SaasCoupons\Pages\ManageSaasCoupons;
use App\Models\Barbershop;
use App\Models\LandingLead;
use App\Models\SaasCoupon;
use App\Models\SaasPaymentReceipt;
use App\Models\SaasSetting;
use App\Models\User;
use App\Services\EvolutionApiService;
use App\Services\SaasMasterAlertService;
use App\Services\SaasSupportContact;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('SaasDashboard computes lean financial KPIs and conversion radar for master admin', function () {
    $admin = User::create([
        'name' => 'Master Admin',
        'email' => 'master-radar@aurobarber.com',
        'password' => bcrypt('secret123'),
        'role' => 'master_admin',
        'is_active' => true,
    ]);

    $owner = User::create([
        'name' => 'João Dono',
        'email' => 'joao-radar@aurobarber.com',
        'password' => bcrypt('secret123'),
        'role' => 'owner',
        'is_active' => true,
    ]);

    $activeShop = Barbershop::create([
        'name' => 'Barbearia Ativa',
        'slug' => 'barbearia-ativa',
        'owner_id' => $owner->id,
        'monthly_price' => 89.90,
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addDays(4),
    ]);

    $trialShop = Barbershop::create([
        'name' => 'Barbearia Em Teste',
        'slug' => 'barbearia-em-teste',
        'owner_id' => $owner->id,
        'whatsapp' => '85999998888',
        'monthly_price' => 89.90,
        'is_active' => true,
        'license_status' => 'trial',
        'license_expires_at' => now()->addDays(12),
    ]);

    SaasPaymentReceipt::create([
        'barbershop_id' => $activeShop->id,
        'amount' => 89.90,
        'received_on' => now()->toDateString(),
        'competence' => now()->startOfMonth()->toDateString(),
        'recorded_by_user_id' => $admin->id,
    ]);

    $lead = LandingLead::create([
        'name' => 'Carlos Lead',
        'barbershop_name' => 'Navalha Prime',
        'phone' => '(85) 98888-7777',
        'email' => 'carlos@navalha.com',
        'status' => 'novo',
    ]);

    Filament::setCurrentPanel(Filament::getPanel('saas'));
    $this->actingAs($admin);

    $component = Livewire::test(SaasDashboard::class)
        ->assertSuccessful()
        ->assertSet('mrrAmount', 89.90)
        ->assertSet('receivedThisMonth', 89.90)
        ->assertSet('expiringSoonCount', 1);

    expect($component->get('stalledTrials'))->toHaveCount(1);
    expect($component->get('stalledTrials')[0]['name'])->toBe($trialShop->name);
    expect($component->get('stalledTrials')[0]['needs_attention'])->toBeTrue();
    expect($component->get('pendingLeads'))->toHaveCount(1);

    $component->call('markLeadInContact', $lead->id);

    expect($lead->fresh()->status)->toBe('em_contato');
    expect($component->get('pendingLeads'))->toHaveCount(0);
});

test('SaasCoupon normalizes code, calculates discounts and applies to barbershop', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia Cupom',
        'slug' => 'barbearia-cupom',
        'monthly_price' => 100.00,
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addDays(10),
    ]);

    $percentCoupon = SaasCoupon::create([
        'code' => ' marinho 50 ',
        'name' => 'Indicação Marinho',
        'discount_type' => SaasCoupon::TYPE_PERCENT,
        'discount_value' => 50,
        'max_uses' => 2,
        'is_active' => true,
    ]);

    expect($percentCoupon->code)->toBe('MARINHO50');
    expect($percentCoupon->isValidNow())->toBeTrue();
    expect($percentCoupon->calculateDiscountedPrice(100.00))->toBe(50.00);

    $percentCoupon->applyToBarbershop($shop);

    expect((float) $shop->fresh()->monthly_price)->toBe(50.00);
    expect($shop->fresh()->license_notes)->toContain('MARINHO50');
    expect($percentCoupon->fresh()->uses_count)->toBe(1);

    $daysCoupon = SaasCoupon::create([
        'code' => 'BONUS15',
        'name' => '+15 dias grátis',
        'discount_type' => SaasCoupon::TYPE_TRIAL_DAYS,
        'discount_value' => 15,
        'is_active' => true,
    ]);

    $beforeExpiry = $shop->fresh()->license_expires_at->copy();
    $daysCoupon->applyToBarbershop($shop->fresh());

    expect((int) $beforeExpiry->diffInDays($shop->fresh()->license_expires_at))->toBeGreaterThanOrEqual(15);
    expect($daysCoupon->fresh()->uses_count)->toBe(1);
});

test('ManageSaasCoupons renders for master admin and lists coupons', function () {
    $admin = User::create([
        'name' => 'Master Admin',
        'email' => 'master-coupons@aurobarber.com',
        'password' => bcrypt('secret123'),
        'role' => 'master_admin',
        'is_active' => true,
    ]);

    $coupon = SaasCoupon::create([
        'code' => 'BOASVINDAS20',
        'name' => 'Desconto Boas-Vindas',
        'discount_type' => SaasCoupon::TYPE_FIXED,
        'discount_value' => 20,
        'is_active' => true,
    ]);

    Filament::setCurrentPanel(Filament::getPanel('saas'));
    $this->actingAs($admin);

    Livewire::test(ManageSaasCoupons::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$coupon]);
});

test('SaasMasterAlertService sends alert via system WhatsApp and respects enabled toggle', function () {
    SaasSetting::updateOrCreate(['key' => 'support_phone'], ['value' => '5585999991111']);
    SaasSetting::updateOrCreate(['key' => 'master_alerts_enabled'], ['value' => '1']);

    $evolutionMock = Mockery::mock(EvolutionApiService::class);
    $evolutionMock->shouldReceive('isConfigured')->andReturn(true);
    $evolutionMock->shouldReceive('resolveSystemInstance')->andReturn('aurobarber_sistema');
    $evolutionMock->shouldReceive('sendText')
        ->once()
        ->with('aurobarber_sistema', '5585999991111', Mockery::on(fn (string $msg): bool => str_contains($msg, 'Novo Lead')))
        ->andReturn(['ok' => true, 'message' => 'sent']);

    $service = new SaasMasterAlertService($evolutionMock, app(SaasSupportContact::class));

    $lead = LandingLead::create([
        'name' => 'Pedro Barbeiro',
        'barbershop_name' => 'Corte Fino',
        'phone' => '(85) 99999-0000',
        'email' => 'pedro@cortefino.com',
        'status' => 'novo',
    ]);

    expect($service->notifyNewLead($lead))->toBeTrue();

    // Quando desativado, não envia nada
    SaasSetting::updateOrCreate(['key' => 'master_alerts_enabled'], ['value' => '0']);
    expect($service->notifyNewLead($lead))->toBeFalse();
});
