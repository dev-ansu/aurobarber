<?php

declare(strict_types=1);

use App\Filament\Auth\EditOwnProfile;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\Professional;
use App\Models\Role;
use App\Models\SaasPaymentSubmission;
use App\Models\Service;
use App\Models\User;
use App\Services\EvolutionApiService;
use App\Services\SaasPaymentProofStorage;
use App\Services\TenantService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

test('SEC-01: tenant cannot assign super_admin, master_admin, or another tenants role via UserResource logic', function () {
    $shopA = Barbershop::create(['name' => 'Barbearia Alpha', 'slug' => 'alpha-sec01', 'is_active' => true]);
    $shopB = Barbershop::create(['name' => 'Barbearia Beta', 'slug' => 'beta-sec01', 'is_active' => true]);

    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web', 'barbershop_id' => 0]);
    $otherTenantRole = Role::firstOrCreate(['name' => 'barbershop_manager', 'guard_name' => 'web', 'barbershop_id' => $shopB->id]);
    $validRoleA = Role::firstOrCreate(['name' => 'barber', 'guard_name' => 'web', 'barbershop_id' => $shopA->id]);

    $collaborator = User::create([
        'name' => 'Colab A',
        'email' => 'colab-sec01@example.test',
        'password' => 'password',
        'role' => 'barber',
        'barbershop_id' => $shopA->id,
        'is_active' => true,
    ]);

    app(PermissionRegistrar::class)->setPermissionsTeamId($shopA->id);

    $allowedRoleNames = Role::query()
        ->where('barbershop_id', $shopA->id)
        ->whereNotIn('name', ['super_admin', 'master_admin'])
        ->whereIn('id', [$superAdminRole->id, $otherTenantRole->id, $validRoleA->id])
        ->pluck('name')
        ->all();

    expect($allowedRoleNames)->toBe(['barber']);

    $collaborator->syncRoles($allowedRoleNames);
    expect($collaborator->hasRole('super_admin'))->toBeFalse();
    expect($collaborator->hasRole('barbershop_manager'))->toBeFalse();
    expect($collaborator->hasRole('barber'))->toBeTrue();
});

test('SEC-02: EditOwnProfile boot ignores unauthorized tenant query parameter', function () {
    $shopA = Barbershop::create(['name' => 'Shop A', 'slug' => 'shop-a-sec02', 'is_active' => true]);
    $shopB = Barbershop::create(['name' => 'Shop B', 'slug' => 'shop-b-sec02', 'is_active' => true]);

    $ownerA = User::create([
        'name' => 'Owner A',
        'email' => 'owner-a-sec02@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shopA->id,
        'is_active' => true,
    ]);
    $ownerA->barbershops()->attach($shopA->id, ['role' => 'owner', 'is_primary' => true]);

    $this->actingAs($ownerA);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant(null, isQuiet: true);

    request()->query->set('tenant', $shopB->slug);

    $page = new EditOwnProfile;
    $page->boot();

    expect(Filament::getTenant()?->id)->toBe($shopA->id);
});

test('SEC-03: TenantService resolveTenantFromHost never hijacks primary app host or reserved subdomains', function () {
    config(['app.url' => 'https://barber.aurosoft.com.br']);

    Barbershop::create([
        'name' => 'Barbearia Maliciosa',
        'slug' => 'barber',
        'is_active' => true,
    ]);

    $service = app(TenantService::class);

    expect($service->resolveTenantFromHost('barber.aurosoft.com.br'))->toBeNull();
    expect($service->resolveTenantFromHost('barber.localhost'))->toBeNull();
});

test('SEC-04: financial report print blocks inactive users, expired licenses, and users with must_change_password', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia Relatório',
        'slug' => 'barbearia-relatorio-sec04',
        'is_active' => true,
        'license_status' => 'suspended',
        'license_expires_at' => now()->subDays(30),
    ]);

    $owner = User::create([
        'name' => 'Dono Sec04',
        'email' => 'dono-sec04@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
        'must_change_password' => true,
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $this->actingAs($owner)
        ->get(route('reports.monthly-dre.print', ['slug' => $shop->slug]))
        ->assertForbidden();

    $owner->forceFill(['must_change_password' => false])->save();

    $this->actingAs($owner)
        ->get(route('reports.monthly-dre.print', ['slug' => $shop->slug]))
        ->assertForbidden();

    $shop->forceFill(['license_status' => 'active', 'license_expires_at' => now()->addDays(30)])->save();
    $owner->forceFill(['is_active' => false])->save();

    $this->actingAs($owner)
        ->get(route('reports.monthly-dre.print', ['slug' => $shop->slug]))
        ->assertRedirect('/login');
});

test('SEC-05: EnsurePasswordIsChanged rejects spoofed Referer substring on non-livewire or cross-host requests', function () {
    $shop = Barbershop::create(['name' => 'Shop Sec05', 'slug' => 'shop-sec05', 'is_active' => true]);
    $user = User::create([
        'name' => 'User Sec05',
        'email' => 'user-sec05@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
        'must_change_password' => true,
    ]);
    $user->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $this->actingAs($user);

    $middleware = new EnsurePasswordIsChanged;

    $spoofedRequest = Request::create('https://barber.aurosoft.com.br/admin/shop-sec05/financeiro', 'POST', [], [], [], [
        'HTTP_X_LIVEWIRE' => 'true',
        'HTTP_REFERER' => 'https://evil.example/force-password-change',
    ]);

    $response = $middleware->handle($spoofedRequest, fn () => response('ALLOWED', 200));
    expect($response->getStatusCode())->toBe(302);
});

test('SEC-09: client portal OTP does not send WhatsApp to unknown phone numbers (anti-pumping)', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia OTP Guard',
        'slug' => 'barbearia-otp-guard',
        'is_active' => true,
        'has_unrestricted_access' => true,
        'whatsapp_instance_name' => 'barber_otp_guard',
        'whatsapp_status' => 'open',
    ]);

    $mockEvolution = Mockery::mock(EvolutionApiService::class);
    $mockEvolution->shouldNotReceive('sendText');
    app()->instance(EvolutionApiService::class, $mockEvolution);

    Cache::flush();

    $this->post('/barbearia-otp-guard/meus-agendamentos/enviar-codigo', [
        'phone' => '(85) 98888-7777',
    ])->assertRedirect(route('client.portal.index', ['slug' => 'barbearia-otp-guard']))
        ->assertSessionHas('success');
});

test('SEC-10: public booking rejects inactive services', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia Inativa Svc',
        'slug' => 'barbearia-inativa-svc',
        'is_active' => true,
    ]);

    $inactiveService = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Serviço Arquivado',
        'price' => 40,
        'duration_minutes' => 30,
        'is_active' => false,
    ]);

    $this->postJson(route('barbershop.book', ['slug' => $shop->slug]), [
        'service_id' => $inactiveService->id,
        'date' => now()->addDay()->toDateString(),
        'time' => '10:00',
        'client_name' => 'Cliente Teste',
        'client_phone' => '85999990000',
    ])->assertStatus(422);
});

test('SEC-11: payment proof endpoint sets no-store and nosniff headers', function () {
    Storage::fake('saas_private');

    $shop = Barbershop::create(['name' => 'Shop Proof', 'slug' => 'shop-proof-sec11', 'is_active' => true]);
    $master = User::create([
        'name' => 'Master Admin',
        'email' => 'master-sec11@example.test',
        'password' => 'password',
        'role' => 'master_admin',
        'is_active' => true,
    ]);

    $file = UploadedFile::fake()->create('comprovante.pdf', 10, 'application/pdf');
    $path = app(SaasPaymentProofStorage::class)->store($file, (int) $shop->id);

    $submission = SaasPaymentSubmission::create([
        'barbershop_id' => $shop->id,
        'submitted_by_name' => 'Dono',
        'submitted_by_email' => 'dono@example.test',
        'amount' => 89.90,
        'proof_path' => $path,
        'status' => 'pending',
    ]);

    $signedUrl = URL::signedRoute('saas.billing.proofs.show', ['submission' => $submission->id]);

    $response = $this->actingAs($master)->get($signedUrl)->assertOk();
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');
    expect((string) $response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

test('SEC-19: SaaS webhook rejects reserved slugs and master_admin owner hijacking on provision', function () {
    config(['saas.webhook_secret' => 'test-webhook-secret-sec19']);

    User::create([
        'name' => 'Master Root',
        'email' => 'master-root-sec19@example.test',
        'password' => 'password',
        'role' => 'master_admin',
        'is_active' => true,
    ]);

    $this->withHeaders(['X-Auro-Secret' => 'test-webhook-secret-sec19'])
        ->postJson('/api/v1/saas/license-webhook', [
            'action' => 'provision',
            'name' => 'Admin Fake',
            'slug' => 'admin',
            'owner_name' => 'Fake',
            'owner_email' => 'fake-admin@example.test',
        ])
        ->assertStatus(422);

    $this->withHeaders(['X-Auro-Secret' => 'test-webhook-secret-sec19'])
        ->postJson('/api/v1/saas/license-webhook', [
            'action' => 'provision',
            'name' => 'Barbearia Legit',
            'slug' => 'barbearia-legit-sec19',
            'owner_name' => 'Master Root',
            'owner_email' => 'master-root-sec19@example.test',
        ])
        ->assertStatus(422);
});

test('SEC-20: Gate::before blocks restricted barber from viewing or updating another barbers appointment', function () {
    $shop = Barbershop::create(['name' => 'Shop Sec20', 'slug' => 'shop-sec20', 'is_active' => true]);

    $barberA = User::create([
        'name' => 'Barbeiro A',
        'email' => 'barber-a-sec20@example.test',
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

    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte',
        'price' => 45,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    $aptA = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $proA->id,
        'service_id' => $service->id,
        'client_name' => 'Cliente A',
        'service_price' => 45,
        'commission_rate' => 50,
        'commission_amount' => 22.5,
        'scheduled_at' => now()->addHour(),
        'ends_at' => now()->addMinutes(90),
        'status' => 'confirmed',
    ]);

    $aptB = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $proB->id,
        'service_id' => $service->id,
        'client_name' => 'Cliente B',
        'service_price' => 45,
        'commission_rate' => 50,
        'commission_amount' => 22.5,
        'scheduled_at' => now()->addHours(2),
        'ends_at' => now()->addMinutes(150),
        'status' => 'confirmed',
    ]);

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($barberA);

    expect(Gate::forUser($barberA)->allows('Update:Appointment', $aptA))->toBeTrue();
    expect(Gate::forUser($barberA)->allows('Update:Appointment', $aptB))->toBeFalse();
    expect(Gate::forUser($barberA)->allows('View:Appointment', $aptB))->toBeFalse();
});
