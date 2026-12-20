<?php

declare(strict_types=1);

use App\Models\Barbershop;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePreviewService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('owner e master_admin podem testar um cargo via RolePreviewService e sair restaurando acesso total', function () {
    $owner = User::factory()->create(['name' => 'Dono Preview', 'role' => 'owner']);
    $shop = Barbershop::create([
        'owner_id' => $owner->id,
        'name' => 'Barbearia Preview Test',
        'slug' => 'barbearia-preview-test',
        'is_active' => true,
        'license_status' => 'active',
    ]);
    $owner->forceFill(['barbershop_id' => $shop->id])->saveQuietly();
    $shop->users()->syncWithoutDetaching([$owner->id => ['role' => 'owner', 'is_primary' => true]]);

    $permViewAppointments = Permission::firstOrCreate(['name' => 'ViewAny:Appointment', 'guard_name' => 'web']);
    $permViewPayables = Permission::firstOrCreate(['name' => 'ViewAny:Payable', 'guard_name' => 'web']);

    $barberRole = Role::create([
        'name' => 'barber',
        'guard_name' => 'web',
        'barbershop_id' => $shop->id,
    ]);
    $barberRole->syncPermissions([$permViewAppointments]);

    $this->actingAs($owner);
    session()->start();
    Filament::setTenant($shop, isQuiet: true);

    $service = app(RolePreviewService::class);

    // Antes do preview: owner tem acesso total
    expect($owner->can('ViewAny:Payable'))->toBeTrue()
        ->and($owner->isRestrictedBarber())->toBeFalse();

    // Inicia preview do cargo barbeiro
    expect($service->start($owner, $shop, $barberRole))->toBeTrue()
        ->and($service->activeRole($owner, $shop)?->id)->toBe($barberRole->id)
        ->and($owner->isRestrictedBarber())->toBeTrue()
        ->and($owner->can('ViewAny:Appointment'))->toBeTrue()
        ->and($owner->can('ViewAny:Payable'))->toBeFalse();

    // Banner renderiza o botão "Sair do Preview"
    $bannerHtml = view('filament.partials.role-preview-banner')->render();
    expect($bannerHtml)
        ->toContain('Sair do Preview')
        ->toContain(route('admin.role-preview.stop'));

    // Sai do preview: restaura acesso total
    $service->stop();
    expect($service->activeRole($owner, $shop))->toBeNull()
        ->and($owner->isRestrictedBarber())->toBeFalse()
        ->and($owner->can('ViewAny:Payable'))->toBeTrue();
});

test('barbeiro comum nao pode ativar role preview e nao e possivel testar cargo de outro tenant', function () {
    $owner = User::factory()->create(['name' => 'Dono Preview', 'role' => 'owner']);
    $barberUser = User::factory()->create(['name' => 'Barbeiro Comum', 'role' => 'barber']);

    $shopA = Barbershop::create([
        'owner_id' => $owner->id,
        'name' => 'Shop A',
        'slug' => 'shop-a-preview',
        'is_active' => true,
        'license_status' => 'active',
    ]);
    $shopB = Barbershop::create([
        'owner_id' => $owner->id,
        'name' => 'Shop B',
        'slug' => 'shop-b-preview',
        'is_active' => true,
        'license_status' => 'active',
    ]);
    $shopA->users()->syncWithoutDetaching([$owner->id => ['role' => 'owner', 'is_primary' => true]]);

    $roleA = Role::create(['name' => 'receptionist', 'guard_name' => 'web', 'barbershop_id' => $shopA->id]);
    $roleB = Role::create(['name' => 'receptionist', 'guard_name' => 'web', 'barbershop_id' => $shopB->id]);

    session()->start();
    $service = app(RolePreviewService::class);

    expect($service->start($barberUser, $shopA, $roleA))->toBeFalse()
        ->and($service->start($owner, $shopA, $roleB))->toBeFalse();
});
