<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Models\Barbershop;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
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

    public function test_mfa_challenge_renders_provider_and_code_input_alongside_trust_device(): void
    {
        config(['services.turnstile.site_key' => null]);
        Notification::fake();

        $shop = Barbershop::create([
            'name' => 'Barbearia MFA',
            'slug' => 'barbearia-mfa',
            'is_active' => true,
            'license_status' => 'active',
        ]);

        $user = User::factory()->create([
            'name' => 'Dono MFA',
            'email' => 'dono-mfa@aurobarber.test',
            'password' => Hash::make('SenhaForte@2026!'),
            'role' => 'owner',
            'barbershop_id' => $shop->id,
            'is_active' => true,
            'has_email_authentication' => true,
            'app_authentication_secret' => 'JBSWY3DPEHPK3PXP',
        ]);
        $shop->users()->attach($user->id);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'dono-mfa@aurobarber.test',
                'password' => 'SenhaForte@2026!',
            ])
            ->call('authenticate')
            ->assertSee('Verificação em Duas Etapas')
            ->assertSee('Confiar neste navegador por 30 dias')
            ->assertSee('data.multiFactor.provider')
            ->assertSee('data.multiFactor.app.code');
    }
}
