<?php

use App\Filament\Pages\QuickOnboardingPage;
use App\Models\Barbershop;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Services\TrialProvisioningService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('public trial signup page renders successfully', function () {
    $this->get(route('trial.signup.show'))
        ->assertOk()
        ->assertSee('Criar conta grátis');
});

test('self service trial signup provisions owner, barbershop, professional, services and logs in', function () {
    config(['services.turnstile.site_key' => null]);

    $response = $this->post(route('trial.signup.store'), [
        'barbershop_name' => 'Barbearia Dom Pedro',
        'owner_name' => 'Pedro Almeida',
        'owner_email' => 'pedro@dompedro.test',
        'whatsapp' => '(85) 99999-1234',
        'city' => 'Fortaleza / CE',
        'password' => 'SenhaForte@2026!',
        'password_confirmation' => 'SenhaForte@2026!',
        'accept_terms' => '1',
        'website_url' => '',
    ]);

    $barbershop = Barbershop::query()->where('slug', 'barbearia-dom-pedro')->first();
    expect($barbershop)->not->toBeNull()
        ->and($barbershop->license_status)->toBe('trial')
        ->and($barbershop->isOnTrial())->toBeTrue()
        ->and($barbershop->needsOnboarding())->toBeTrue()
        ->and($barbershop->isLicenseActive())->toBeTrue();

    $response->assertRedirect("/admin/{$barbershop->slug}/primeiros-passos");

    $user = User::query()->where('email', 'pedro@dompedro.test')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('owner');

    $this->assertAuthenticatedAs($user);

    // Profissional inicial + 3 serviços pré-carregados
    expect(Professional::query()->where('barbershop_id', $barbershop->id)->count())->toBe(1)
        ->and(Service::query()->where('barbershop_id', $barbershop->id)->count())->toBe(3);

    // Página pública já funciona imediatamente
    $this->get("/{$barbershop->slug}")
        ->assertOk()
        ->assertSee('Barbearia Dom Pedro')
        ->assertSee('Corte Masculino');
});

test('trial signup rejects honeypot spam and reserved slugs are avoided', function () {
    config(['services.turnstile.site_key' => null]);

    $this->post(route('trial.signup.store'), [
        'barbershop_name' => 'Spam Shop',
        'owner_name' => 'Bot',
        'owner_email' => 'bot@spam.test',
        'whatsapp' => '85999990000',
        'password' => 'SenhaForte@2026!',
        'password_confirmation' => 'SenhaForte@2026!',
        'accept_terms' => '1',
        'website_url' => 'https://spam.example',
    ])->assertSessionHasErrors('website_url');

    $slug = app(TrialProvisioningService::class)->resolveUniqueSlug('admin');
    expect($slug)->not->toBe('admin')
        ->and($slug)->toStartWith('barbearia-');
});

test('quick onboarding filament page renders, updates data and completes onboarding', function () {
    ['user' => $owner, 'barbershop' => $shop] = app(TrialProvisioningService::class)->provision([
        'barbershop_name' => 'Barbearia Estilo',
        'owner_name' => 'Carlos Souza',
        'owner_email' => 'carlos@estilo.test',
        'whatsapp' => '85988887777',
        'password' => 'SenhaForte@2026!',
    ]);

    $this->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setTenant($shop, isQuiet: true);

    Livewire::test(QuickOnboardingPage::class)
        ->assertSuccessful()
        ->assertSee('Dados principais da barbearia')
        ->set('data.name', 'Barbearia Estilo VIP')
        ->set('data.professional_name', 'Carlos Master')
        ->call('saveProgress')
        ->assertHasNoErrors()
        ->call('completeOnboarding')
        ->assertHasNoErrors();

    $shop->refresh();
    expect($shop->name)->toBe('Barbearia Estilo VIP')
        ->and($shop->needsOnboarding())->toBeFalse()
        ->and($shop->onboarding_completed_at)->not->toBeNull();

    $professional = Professional::query()->where('barbershop_id', $shop->id)->first();
    expect($professional?->name)->toBe('Carlos Master');
});

test('purge test account command permanently deletes soft-deleted barbershop and owner user', function () {
    ['user' => $owner, 'barbershop' => $shop] = app(TrialProvisioningService::class)->provision([
        'barbershop_name' => 'Barbearia Temporaria',
        'owner_name' => 'Teste Purge',
        'owner_email' => 'purge@teste.local',
        'whatsapp' => '85999998888',
        'password' => 'SenhaForte@2026!',
    ]);

    $shop->delete(); // soft delete

    $this->artisan('aurobarber:purge-test-account', [
        '--email' => 'purge@teste.local',
        '--force' => true,
    ])->assertExitCode(0);

    expect(Barbershop::withTrashed()->where('id', $shop->id)->exists())->toBeFalse()
        ->and(User::query()->where('id', $owner->id)->exists())->toBeFalse();
});
