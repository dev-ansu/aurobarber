<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginPageDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_renders_split_screen_design(): void
    {
        $response = $this->get('/admin/login');

        $response->assertStatus(200);
        $response->assertSee('auro-login-shell');
        $response->assertSee('Painel da Barbearia');
        $response->assertSee('Entrar no Painel');
        $response->assertSee('Voltar ao site');
        $response->assertSee('Aurosoft Tecnologia');
        $response->assertSee('Termos de Uso');
        $response->assertSee('Privacidade');
    }

    public function test_saas_login_page_renders_master_variant_when_enabled(): void
    {
        if (! config('app.saas_enabled')) {
            $this->markTestSkipped('Painel SaaS desabilitado neste ambiente de teste.');
        }

        $response = $this->get('/saas/login');

        $response->assertStatus(200);
        $response->assertSee('auro-login-shell');
        $response->assertSee('AuroBarber SaaS Master');
        $response->assertSee('Entrar no SaaS Master');
        $response->assertSee('SAAS MASTER');
        $response->assertSee('Voltar ao site');
    }
}
