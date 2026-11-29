<?php

use App\Filament\Pages\Tenancy\EditBarbershopProfile;
use App\Models\Barbershop;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('carrega os campos de upload da configuracao da barbearia sem arquivos enviados', function () {
    $user = User::factory()->create([
        'name' => 'Dono Teste',
        'role' => 'owner',
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $barbershop = Barbershop::create([
        'owner_id' => $user->id,
        'name' => 'Barbearia Upload Teste',
        'slug' => 'upload-teste',
        'is_active' => true,
        'license_status' => 'active',
        'logo_url' => null,
        'banner_url' => null,
    ]);

    $barbershop->users()->attach($user->id);
    $user->update(['barbershop_id' => $barbershop->id]);

    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant($barbershop);

    $component = Livewire::test(EditBarbershopProfile::class)
        ->assertOk()
        ->assertSee('Logomarca da Barbearia')
        ->assertSee('Banner / Foto de Capa (Opcional)');

    $component->call('callSchemaComponentMethod', 'form.logo_url', 'getUploadedFiles', [])
        ->assertReturned([]);

    $component->call('callSchemaComponentMethod', 'form.banner_url', 'getUploadedFiles', [])
        ->assertReturned([]);
});

it('mantem os assets publicados do Livewire sincronizados com o vendor', function () {
    $publishedManifest = public_path('vendor/livewire/manifest.json');
    $vendorManifest = base_path('vendor/livewire/livewire/dist/manifest.json');

    expect(file_exists($publishedManifest))->toBeTrue()
        ->and(file_exists($vendorManifest))->toBeTrue()
        ->and(trim((string) file_get_contents($publishedManifest)))
        ->toBe(trim((string) file_get_contents($vendorManifest)));
});
