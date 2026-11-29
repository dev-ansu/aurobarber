<?php

use App\Filament\Pages\QuickOnboardingPage;
use App\Mail\TrialVerificationCodeMail;
use App\Models\Barbershop;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Services\TrialProvisioningService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('public trial signup page renders successfully', function () {
    $this->get(route('trial.signup.show'))
        ->assertOk()
        ->assertSee('Criar conta grátis');
});

test('self service trial signup requires 6-digit otp via email and whatsapp before provisioning', function () {
    config([
        'services.turnstile.site_key' => null,
        'services.evolution.url' => 'https://evo.aurosoft.test',
        'services.evolution.api_key' => 'test-key',
        'services.evolution.system_instance' => 'aurosoft_system',
    ]);

    Mail::fake();
    Http::fake([
        'https://evo.aurosoft.test/chat/whatsappNumbers/*' => Http::response([
            ['exists' => true, 'jid' => '5585991234567@s.whatsapp.net'],
        ], 200),
        'https://evo.aurosoft.test/message/sendText/*' => Http::response([
            'key' => ['id' => 'otp-1'],
        ], 201),
    ]);

    $response = $this->post(route('trial.signup.store'), [
        'barbershop_name' => 'Barbearia Dom Pedro',
        'owner_name' => 'Pedro Almeida',
        'owner_email' => 'pedro@dompedro.com.br',
        'whatsapp' => '(85) 99123-4567',
        'city' => 'Fortaleza / CE',
        'password' => 'SenhaForte@2026!',
        'password_confirmation' => 'SenhaForte@2026!',
        'accept_terms' => '1',
        'website_url' => '',
    ]);

    $response->assertRedirect(route('trial.verify.show'));

    // Antes da confirmação do código, nada foi criado no banco
    expect(Barbershop::query()->where('slug', 'barbearia-dom-pedro')->exists())->toBeFalse()
        ->and(User::query()->where('email', 'pedro@dompedro.com.br')->exists())->toBeFalse();

    $capturedCode = null;
    Mail::assertSent(TrialVerificationCodeMail::class, function (TrialVerificationCodeMail $mail) use (&$capturedCode) {
        $capturedCode = $mail->code;

        return $mail->hasTo('pedro@dompedro.com.br') && strlen($mail->code) === 6;
    });

    expect($capturedCode)->not->toBeNull();

    // Página de verificação renderiza corretamente
    $this->get(route('trial.verify.show'))
        ->assertOk()
        ->assertSee('Digite o código de 6 dígitos');

    // Código errado é rejeitado
    $this->post(route('trial.verify.submit'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    // Código correto provisiona tudo e autentica
    $verifyResponse = $this->post(route('trial.verify.submit'), ['code' => $capturedCode]);

    $barbershop = Barbershop::query()->where('slug', 'barbearia-dom-pedro')->first();
    expect($barbershop)->not->toBeNull()
        ->and($barbershop->license_status)->toBe('trial')
        ->and($barbershop->saas_plan_id)->toBeNull()
        ->and((float) $barbershop->monthly_price)->toBe(0.0)
        ->and($barbershop->isOnTrial())->toBeTrue()
        ->and($barbershop->needsOnboarding())->toBeTrue()
        ->and($barbershop->isLicenseActive())->toBeTrue();

    $verifyResponse->assertRedirect("/admin/{$barbershop->slug}/primeiros-passos");

    $user = User::query()->where('email', 'pedro@dompedro.com.br')->first();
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

test('trial signup blocks disposable emails, fake phones, non-whatsapp numbers and honeypot', function () {
    config([
        'services.turnstile.site_key' => null,
        'services.evolution.url' => 'https://evo.aurosoft.test',
        'services.evolution.api_key' => 'test-key',
        'services.evolution.system_instance' => 'aurosoft_system',
    ]);

    Http::fake([
        'https://evo.aurosoft.test/chat/whatsappNumbers/*' => Http::response([
            ['exists' => false],
        ], 200),
    ]);

    // E-mail descartável + telefone repetido falso
    $this->post(route('trial.signup.store'), [
        'barbershop_name' => 'Barbearia Fake',
        'owner_name' => 'Fake User',
        'owner_email' => 'temp@mailinator.com',
        'whatsapp' => '(11) 99999-9999',
        'password' => 'SenhaForte@2026!',
        'password_confirmation' => 'SenhaForte@2026!',
        'accept_terms' => '1',
        'website_url' => '',
    ])->assertSessionHasErrors(['owner_email', 'whatsapp']);

    // Número estruturalmente válido mas inexistente no WhatsApp (Evolution API exists=false)
    $this->post(route('trial.signup.store'), [
        'barbershop_name' => 'Barbearia Sem Zap',
        'owner_name' => 'Real Name',
        'owner_email' => 'contato@barbeariasemzap.com.br',
        'whatsapp' => '(85) 99234-5678',
        'password' => 'SenhaForte@2026!',
        'password_confirmation' => 'SenhaForte@2026!',
        'accept_terms' => '1',
        'website_url' => '',
    ])->assertSessionHasErrors(['whatsapp']);

    // Honeypot
    $this->post(route('trial.signup.store'), [
        'barbershop_name' => 'Spam Shop',
        'owner_name' => 'Bot',
        'owner_email' => 'bot@spam.com.br',
        'whatsapp' => '(85) 99234-5678',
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
        'owner_email' => 'carlos@estilo.com.br',
        'whatsapp' => '85988776655',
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
        'owner_email' => 'purge@teste.com.br',
        'whatsapp' => '85999887766',
        'password' => 'SenhaForte@2026!',
    ]);

    $shop->delete(); // soft delete

    $this->artisan('aurobarber:purge-test-account', [
        '--email' => 'purge@teste.com.br',
        '--force' => true,
    ])->assertExitCode(0);

    expect(Barbershop::withTrashed()->where('id', $shop->id)->exists())->toBeFalse()
        ->and(User::query()->where('id', $owner->id)->exists())->toBeFalse();
});

test('seed-demo-barbershop command creates interactive /demo barbershop with working slots', function () {
    $this->artisan('aurobarber:seed-demo-barbershop')
        ->assertExitCode(0);

    $demo = Barbershop::query()->where('slug', 'demo')->first();
    expect($demo)->not->toBeNull()
        ->and(Professional::query()->where('barbershop_id', $demo->id)->count())->toBe(3)
        ->and(Service::query()->where('barbershop_id', $demo->id)->count())->toBe(5);

    $this->get('/demo')
        ->assertOk()
        ->assertSee('Barbearia AuroBarber Demo')
        ->assertSee('Lucas Fade');

    $service = Service::query()->where('barbershop_id', $demo->id)->firstOrFail();
    $date = now()->addDays(2)->format('Y-m-d');

    $this->getJson("/demo/slots?date={$date}&service_ids={$service->id}")
        ->assertOk()
        ->assertJsonStructure(['date', 'slots']);
});
