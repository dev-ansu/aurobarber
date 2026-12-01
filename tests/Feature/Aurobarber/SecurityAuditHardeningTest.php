<?php

declare(strict_types=1);

use App\Filament\Pages\ClientRetentionPage;
use App\Filament\Pages\Tenancy\RegisterBarbershop;
use App\Http\Middleware\ResolveTenantSchema;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\Permission;
use App\Models\Professional;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Services\SensitiveClientDataAccess;
use App\Services\TenantRoleService;
use App\Services\TenantService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

test('spatie teams isolates roles per barbershop and protects system roles from deletion', function () {
    $ownerA = User::create([
        'name' => 'Owner A',
        'email' => 'owner-a@example.test',
        'password' => 'password',
        'role' => 'owner',
        'is_active' => true,
    ]);
    $shopA = Barbershop::create([
        'name' => 'Barbearia A',
        'slug' => 'barbearia-a',
        'owner_id' => $ownerA->id,
    ]);
    $ownerA->barbershops()->attach($shopA->id, ['role' => 'owner', 'is_primary' => true]);

    $shopB = Barbershop::create([
        'name' => 'Barbearia B',
        'slug' => 'barbearia-b',
    ]);

    $roleService = app(TenantRoleService::class);
    $roleService->ensureDefaultRoles($shopA);
    $roleService->ensureDefaultRoles($shopB);

    $roleBarberA = Role::query()->where('barbershop_id', $shopA->id)->where('name', 'barber')->firstOrFail();
    $roleBarberB = Role::query()->where('barbershop_id', $shopB->id)->where('name', 'barber')->firstOrFail();
    $customRoleA = Role::create([
        'name' => 'auxiliar_a',
        'guard_name' => 'web',
        'barbershop_id' => $shopA->id,
    ]);
    $customRoleB = Role::create([
        'name' => 'auxiliar_b',
        'guard_name' => 'web',
        'barbershop_id' => $shopB->id,
    ]);

    Filament::setTenant($shopA, isQuiet: true);
    $this->actingAs($ownerA);

    // Owner A gerencia cargos da própria barbearia, mas não pode excluir cargos protegidos nem tocar na Barbearia B
    expect(Gate::forUser($ownerA)->allows('update', $roleBarberA))->toBeTrue()
        ->and(Gate::forUser($ownerA)->allows('delete', $roleBarberA))->toBeFalse()
        ->and(Gate::forUser($ownerA)->allows('delete', $customRoleA))->toBeTrue()
        ->and(Gate::forUser($ownerA)->allows('view', $roleBarberB))->toBeFalse()
        ->and(Gate::forUser($ownerA)->allows('update', $roleBarberB))->toBeFalse()
        ->and(Gate::forUser($ownerA)->allows('delete', $customRoleB))->toBeFalse();
});

test('resolve tenant schema ignores spoofed admin referer for unauthorized tenant', function () {
    $ownerA = User::create([
        'name' => 'Owner A',
        'email' => 'owner-ref-a@example.test',
        'password' => 'password',
        'role' => 'owner',
        'is_active' => true,
    ]);
    $shopA = Barbershop::create([
        'name' => 'Barbearia Ref A',
        'slug' => 'barbearia-ref-a',
        'owner_id' => $ownerA->id,
    ]);
    $shopB = Barbershop::create([
        'name' => 'Barbearia Ref B',
        'slug' => 'barbearia-ref-b',
    ]);
    $ownerA->barbershops()->attach($shopA->id, ['role' => 'owner', 'is_primary' => true]);

    $request = Request::create('/livewire/update', 'POST', [], [], [], [
        'HTTP_REFERER' => 'https://barber.aurosoft.com.br/admin/barbearia-ref-b/appointments',
    ]);
    $request->setUserResolver(fn () => $ownerA);
    $session = app('session.store');
    $session->put('aurobarber.active_tenant_id', $shopA->id);
    $request->setLaravelSession($session);

    $middleware = new ResolveTenantSchema(app(TenantService::class));
    $middleware->handle($request, fn () => new Response('OK'));

    expect(app('current_tenant_barbershop')->id)->toBe($shopA->id)
        ->and($session->get('aurobarber.active_tenant_id'))->toBe($shopA->id);
});

test('restricted barber cannot view RegisterBarbershop page', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia Filial',
        'slug' => 'barbearia-filial',
    ]);
    $barber = User::create([
        'name' => 'Barbeiro Comum',
        'email' => 'barber-reg@example.test',
        'password' => 'password',
        'role' => 'barber',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner = User::create([
        'name' => 'Dono Legítimo',
        'email' => 'owner-reg@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);

    $this->actingAs($barber);
    expect(RegisterBarbershop::canView())->toBeFalse();

    $this->actingAs($owner);
    expect(RegisterBarbershop::canView())->toBeTrue();
});

test('public rating route requires tenant slug, public_token, and completed status', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia Rating',
        'slug' => 'barbearia-rating',
        'is_active' => true,
    ]);
    $prof = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Prof Rating',
        'is_active' => true,
    ]);
    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte',
        'price' => 45,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    $pending = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $prof->id,
        'service_id' => $service->id,
        'service_price' => 45,
        'commission_rate' => 50,
        'commission_amount' => 22.5,
        'scheduled_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addMinutes(30),
        'client_name' => 'Cliente Pendente',
        'client_phone' => '85988776655',
        'status' => 'confirmed',
    ]);

    // Rota antiga por ID sequencial não existe mais (404)
    $this->get("/avaliar/{$pending->id}")->assertNotFound();

    // Agendamento ainda não concluído não pode ser avaliado
    $this->get("/{$shop->slug}/avaliar/{$pending->public_token}")->assertNotFound();
    $this->post("/{$shop->slug}/avaliar/{$pending->public_token}", ['rating' => 5])->assertNotFound();

    // Após concluir, o link com token funciona
    $pending->update(['status' => 'completed']);
    $this->get("/{$shop->slug}/avaliar/{$pending->public_token}")->assertOk();
    $this->post("/{$shop->slug}/avaliar/{$pending->public_token}", [
        'rating' => 5,
        'rating_comment' => 'Excelente!',
    ])->assertSessionHas('rated_success', true);

    expect($pending->fresh()->rating)->toBe(5);
});

test('client retention page gates manual whatsapp links behind LGPD permission', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia LGPD',
        'slug' => 'barbearia-lgpd',
    ]);
    $receptionist = User::create([
        'name' => 'Recepcionista',
        'email' => 'recep-lgpd@example.test',
        'password' => 'password',
        'role' => 'receptionist',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $receptionist->barbershops()->attach($shop->id, ['role' => 'receptionist', 'is_primary' => true]);

    $client = BarbershopClient::create([
        'barbershop_id' => $shop->id,
        'name' => 'João Cliente',
        'phone' => '85999887766',
        'last_visit_at' => now()->subDays(45),
    ]);

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($receptionist);

    $page = new ClientRetentionPage;

    // Sem permissão View:SensitiveClientData, o link com telefone real não é gerado
    expect($page->manualWhatsAppUrl($client, 'reactivation'))->toBeNull();

    // Com a permissão concedida no team da barbearia, o link é permitido e auditado
    $permission = Permission::findOrCreate(SensitiveClientDataAccess::PERMISSION, 'web');
    $receptionist->givePermissionTo($permission);

    expect($page->manualWhatsAppUrl($client, 'reactivation'))
        ->toContain('api.whatsapp.com/send?phone=5585999887766');

    app(SensitiveClientDataAccess::class)->record($client, ['phone']);
    expect(DB::table('sensitive_data_access_logs')->count())->toBe(1);
});

test('user serialization hides MFA secrets and recovery codes', function () {
    $user = new User([
        'name' => 'MFA User',
        'email' => 'mfa@example.test',
        'app_authentication_secret' => 'SECRET_TOTP_KEY',
        'app_authentication_recovery_codes' => ['code-1', 'code-2'],
    ]);

    $array = $user->toArray();

    expect($array)->not->toHaveKey('app_authentication_secret')
        ->and($array)->not->toHaveKey('app_authentication_recovery_codes');
});

test('saas webhook rejects secret in query string and accepts header', function () {
    config(['saas.webhook_secret' => 'super-secret-token-123']);

    $this->postJson('/api/v1/saas/license-webhook?secret=super-secret-token-123', [
        'action' => 'clear_landing_cache',
    ])->assertUnauthorized();

    $this->withHeader('X-Auro-Secret', 'super-secret-token-123')
        ->postJson('/api/v1/saas/license-webhook', [
            'action' => 'clear_landing_cache',
        ])->assertOk()
        ->assertJsonPath('success', true);
});
