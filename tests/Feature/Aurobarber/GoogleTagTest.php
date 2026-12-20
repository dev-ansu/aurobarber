<?php

declare(strict_types=1);

use App\Mail\TrialVerificationCodeMail;
use App\Models\Barbershop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('renderiza a tag do Google exatamente uma vez logo apos head nas paginas do site', function (string $uri) {
    $response = $this->get($uri);

    $response->assertOk();

    $html = (string) $response->getContent();
    $scriptTag = '<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-PP9RF2SG"></script>';

    expect(substr_count($html, $scriptTag))->toBe(1)
        ->and($html)->toContain("gtag('js', new Date());")
        ->and(preg_match('/<head>\s*<script async src="https:\/\/www\.googletagmanager\.com\/gtm\.js\?id=GTM-PP9RF2SG"><\/script>/', $html))
        ->toBe(1);
})->with([
    'landing page' => ['/'],
    'cadastro trial' => ['/comecar'],
    'termos de uso' => ['/termos'],
    'privacidade' => ['/privacidade'],
    'login admin' => ['/painel/login'],
]);

it('renderiza a tag do Google na vitrine publica da barbearia e na entrada da demo', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia Tag Test',
        'slug' => 'tag-test',
        'is_active' => true,
        'schema_name' => 'tenant_tag_test',
    ]);

    $this->artisan('aurobarber:seed-demo-barbershop --reset')->assertSuccessful();

    foreach (["/{$shop->slug}", '/demo/painel'] as $uri) {
        $html = (string) $this->get($uri)->assertOk()->getContent();
        $scriptTag = '<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-PP9RF2SG"></script>';

        expect(substr_count($html, $scriptTag))->toBe(1)
            ->and(preg_match('/<head>\s*<script async src="https:\/\/www\.googletagmanager\.com\/gtm\.js\?id=GTM-PP9RF2SG"><\/script>/', $html))
            ->toBe(1);
    }
});

it('omite a tag do Google quando o ID nao esta configurado', function () {
    config()->set('services.google_tag.id', '');

    $html = (string) $this->get('/termos')->assertOk()->getContent();

    expect($html)->not->toContain('googletagmanager.com/gtm.js');
});

it('dispara eventos de conversao no dataLayer uma unica vez no fluxo de trial', function () {
    Mail::fake();
    config()->set('services.turnstile.site_key', null);
    config()->set('services.turnstile.secret_key', null);

    $this->post(route('trial.signup.store'), [
        'barbershop_name' => 'Barbearia Conversao Ads',
        'owner_name' => 'Lucas Conversao',
        'owner_email' => 'lucas.conversao@example.com',
        'whatsapp' => '(85) 99111-2233',
        'city' => 'Fortaleza / CE',
        'password' => 'SenhaForte@2026!',
        'password_confirmation' => 'SenhaForte@2026!',
        'accept_terms' => '1',
        'website_url' => '',
    ])->assertRedirect(route('trial.verify.show'));

    $verifyPageHtml = (string) $this->get(route('trial.verify.show'))->assertOk()->getContent();
    expect($verifyPageHtml)->toContain('"event":"trial_signup_started"')
        ->and($verifyPageHtml)->not->toContain('lucas.conversao@example.com');

    // Recarregar a tela de verificacao nao deve duplicar o evento
    $verifyReloadHtml = (string) $this->get(route('trial.verify.show'))->assertOk()->getContent();
    expect($verifyReloadHtml)->not->toContain('"event":"trial_signup_started"');

    $capturedCode = null;
    Mail::assertSent(TrialVerificationCodeMail::class, function (TrialVerificationCodeMail $mail) use (&$capturedCode) {
        $capturedCode = $mail->code;

        return $mail->hasTo('lucas.conversao@example.com');
    });

    $this->post(route('trial.verify.submit'), ['code' => $capturedCode])
        ->assertRedirect();

    $trialShop = Barbershop::query()->where('slug', 'barbearia-conversao-ads')->firstOrFail();

    $onboardingHtml = (string) $this->get($trialShop->panelUrl('primeiros-passos'))
        ->assertOk()
        ->getContent();

    expect($onboardingHtml)->toContain('"event":"trial_signup_completed"')
        ->and($onboardingHtml)->toContain('"method":"self_service"')
        ->and($onboardingHtml)->toContain('"trial_days":14');

    // Recarregar /primeiros-passos nao deve duplicar a conversao
    $onboardingReloadHtml = (string) $this->get($trialShop->panelUrl('primeiros-passos'))
        ->assertOk()
        ->getContent();

    expect($onboardingReloadHtml)->not->toContain('"event":"trial_signup_completed"');
});

it('dispara evento demo_entered no dataLayer uma unica vez ao entrar na demo', function () {
    $this->artisan('aurobarber:seed-demo-barbershop --reset')->assertSuccessful();
    $demo = Barbershop::query()->where('slug', 'demo')->firstOrFail();

    $this->post('/demo/entrar', ['perfil' => 'owner'])
        ->assertRedirect($demo->panelUrl());

    $demoHtml = (string) $this->get($demo->panelUrl())->assertOk()->getContent();
    expect($demoHtml)->toContain('"event":"demo_entered"')
        ->and($demoHtml)->toContain('"demo_profile":"owner"');

    $demoReloadHtml = (string) $this->get($demo->panelUrl())->assertOk()->getContent();
    expect($demoReloadHtml)->not->toContain('"event":"demo_entered"');
});

it('inclui disparo de lead_submitted no modal de lead da landing page', function () {
    $html = (string) $this->get('/')->assertOk()->getContent();

    expect($html)->toContain("event: 'lead_submitted'");
});
