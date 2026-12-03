<?php

declare(strict_types=1);

use App\Http\Middleware\RequireSaasAccessGate;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows /saas/login normally when SAAS_GATE_TOKEN is not configured', function (): void {
    config()->set('app.saas_enabled', true);
    config()->set('app.saas_gate_path', '');
    config()->set('app.saas_gate_token', '');

    $this->get('/saas/login')->assertOk();
});

it('returns 404 on /saas, /saas/login, and /admin/saas when gate is active without pass, and unlocks via /{porta}?k=token', function (): void {
    config()->set('app.saas_enabled', true);
    config()->set('app.saas_gate_path', 'porta-secreta-9443');
    config()->set('app.saas_gate_token', 'tok_super_secreto_1234567890');
    config()->set('app.saas_gate_ttl_minutes', 60);

    // Sem passe, tudo responde 404
    $this->get('/saas')->assertNotFound();
    $this->get('/saas/login')->assertNotFound();
    $this->get('/admin/saas')->assertNotFound();

    // Porta sem token ou com token errado responde 404
    $this->get('/porta-secreta-9443')->assertNotFound();
    $this->get('/porta-secreta-9443?k=token-errado')->assertNotFound();

    // Porta com token correto grava cookie/sessão e redireciona para /saas
    $unlock = $this->get('/porta-secreta-9443?k=tok_super_secreto_1234567890');
    $unlock->assertRedirect('/saas')
        ->assertCookie(RequireSaasAccessGate::COOKIE_NAME);

    // Com o passe ativo na sessão, /saas/login funciona normalmente
    $this->get('/saas/login')->assertOk();

    // Rotacionar o token invalida imediatamente o passe anterior
    config()->set('app.saas_gate_token', 'tok_novo_rotacionado_999999');
    $this->get('/saas/login')->assertNotFound();
});

it('supports direct /saas/login?k=token unlock when SAAS_GATE_PATH is empty', function (): void {
    config()->set('app.saas_enabled', true);
    config()->set('app.saas_gate_path', '');
    config()->set('app.saas_gate_token', 'tok_direto_987654321');

    $this->get('/saas/login')->assertNotFound();

    $this->get('/saas/login?k=tok_direto_987654321')
        ->assertRedirect(url('/saas/login'))
        ->assertCookie(RequireSaasAccessGate::COOKIE_NAME);

    $this->get('/saas/login')->assertOk();
});

it('unlocks via numeric port path like /2929?k=token even when configured dynamically at runtime', function (): void {
    config()->set('app.saas_enabled', true);
    config()->set('app.saas_gate_path', '2929');
    config()->set('app.saas_gate_token', 'tok_porta_2929_secreto');

    $this->get('/saas/login')->assertNotFound();
    $this->get('/9999?k=tok_porta_2929_secreto')->assertNotFound();
    $this->get('/2929?k=errado')->assertNotFound();

    $this->get('/2929?k=tok_porta_2929_secreto')
        ->assertRedirect('/saas')
        ->assertCookie(RequireSaasAccessGate::COOKIE_NAME);

    $this->get('/saas/login')->assertOk();
});
