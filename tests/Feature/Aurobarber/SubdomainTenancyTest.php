<?php

declare(strict_types=1);

use App\Http\Middleware\RequireSaasAccessGate;
use App\Http\Middleware\ResolveTenantSchema;
use App\Models\Barbershop;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Providers\Filament\SaasPanelProvider;
use App\Services\TenantService;
use App\Services\TenantSsoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'app.url' => 'https://aurobarber.com.br',
        'app.saas_domain' => 'aurobarber.com.br',
        'app.legacy_hosts' => ['barber.aurosoft.com.br'],
        'app.tenant_subdomains_enabled' => true,
        'app.saas_panel_domain' => 'master.aurobarber.com.br',
        'app.saas_gate_path' => '2929',
        'app.saas_gate_token' => 'segredo-master-2026',
        'app.saas_gate_ttl_minutes' => 43200,
    ]);
});

function createActiveBarbershop(string $slug = 'marinho', string $name = 'Barbearia Marinho'): Barbershop
{
    $shop = Barbershop::create([
        'name' => $name,
        'slug' => $slug,
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addMonths(6),
    ]);

    Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Marinho Barber',
        'is_active' => true,
        'display_order' => 1,
    ]);

    Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte Degradê',
        'price' => 45.00,
        'duration_minutes' => 30,
        'is_active' => true,
        'display_order' => 1,
    ]);

    return $shop;
}

test('subdomínio da barbearia abre diretamente a vitrine pública e rotas limpas', function () {
    $shop = createActiveBarbershop('marinho', 'Barbearia Marinho');

    $this->get('https://marinho.aurobarber.com.br/')
        ->assertOk()
        ->assertSee('Barbearia Marinho')
        ->assertSee('Corte Degradê');

    $this->get('https://marinho.aurobarber.com.br/meus-agendamentos')
        ->assertOk()
        ->assertSee('Barbearia Marinho');

    $this->get('https://marinho.aurobarber.com.br/app')
        ->assertOk()
        ->assertSee('Barbearia Marinho');

    $this->get('https://marinho.aurobarber.com.br/app/manifest.webmanifest')
        ->assertOk()
        ->assertJsonFragment(['name' => 'Barbearia Marinho']);

    $pro = Professional::where('barbershop_id', $shop->id)->firstOrFail();
    $service = Service::where('barbershop_id', $shop->id)->firstOrFail();

    $this->getJson('https://marinho.aurobarber.com.br/slots?'.http_build_query([
        'professional_id' => $pro->id,
        'service_id' => $service->id,
        'date' => now()->addDay()->format('Y-m-d'),
    ]))->assertOk()->assertJsonStructure(['slots']);
});

test('acesso a /admin e /painel no subdomínio da barbearia redireciona com 301 para /{id} no próprio subdomínio', function () {
    $shop = createActiveBarbershop('marinho', 'Barbearia Marinho');

    $this->get('https://marinho.aurobarber.com.br/admin')
        ->assertStatus(301)
        ->assertRedirect("https://marinho.aurobarber.com.br/{$shop->id}");

    $this->get('https://marinho.aurobarber.com.br/admin/daily-schedule')
        ->assertStatus(301)
        ->assertRedirect("https://marinho.aurobarber.com.br/{$shop->id}/daily-schedule");

    $this->get('https://marinho.aurobarber.com.br/painel')
        ->assertStatus(301)
        ->assertRedirect("https://marinho.aurobarber.com.br/{$shop->id}");

    $this->get('https://marinho.aurobarber.com.br/login')
        ->assertOk()
        ->assertDontSee('Testar painel em 1 clique (Demonstração)')
        ->assertDontSee('Ainda não tem conta?');

    $this->get('https://aurobarber.com.br/login')
        ->assertOk()
        ->assertSee('Testar painel em 1 clique (Demonstração)');
});

test('domínio legado barber.aurosoft.com.br/marinho continua 100% funcional em paralelo', function () {
    createActiveBarbershop('marinho', 'Barbearia Marinho');

    $this->get('https://barber.aurosoft.com.br/marinho')
        ->assertOk()
        ->assertSee('Barbearia Marinho')
        ->assertSee('Corte Degradê');

    $this->get('https://barber.aurosoft.com.br/marinho/meus-agendamentos')
        ->assertOk()
        ->assertSee('Barbearia Marinho');
});

test('domínio principal e www exibem a landing page e subdomínio inexistente ou inativo retorna 404', function () {
    Barbershop::create([
        'name' => 'Barbearia Inativa',
        'slug' => 'inativa',
        'is_active' => false,
    ]);

    $this->get('https://aurobarber.com.br/')->assertOk();
    $this->get('https://www.aurobarber.com.br/')->assertOk();

    $this->get('https://naoexiste.aurobarber.com.br/')->assertNotFound();
    $this->get('https://inativa.aurobarber.com.br/')->assertNotFound();
});

test('helper publicUrl e publicDisplayUrl respeitam custom_domain e flag de subdomínios', function () {
    $shop = createActiveBarbershop('marinho', 'Barbearia Marinho');

    config(['app.tenant_subdomains_enabled' => false]);
    expect($shop->publicUrl())->toBe(url('/marinho'));
    expect($shop->publicDisplayUrl())->toBe(preg_replace('#^https?://#i', '', url('/marinho')));

    config(['app.tenant_subdomains_enabled' => true]);
    expect($shop->publicUrl())->toBe('https://marinho.aurobarber.com.br');
    expect($shop->publicUrl('/agendamento/abc123'))->toBe('https://marinho.aurobarber.com.br/agendamento/abc123');
    expect($shop->publicDisplayUrl())->toBe('marinho.aurobarber.com.br');

    $shop->custom_domain = 'barbeariamarinho.com.br';
    expect($shop->publicUrl())->toBe('https://barbeariamarinho.com.br');
});

test('master.aurobarber.com.br bloqueia sem token, salva cookie seguro na porta secreta e evita 404 nas próximas visitas', function () {
    // Sem token/cookie: 404 na raiz do master
    $this->get('https://master.aurobarber.com.br/')->assertNotFound();

    // Porta secreta no domínio público (errado) não vaza e retorna 404
    $this->get('https://aurobarber.com.br/2929?k=segredo-master-2026')->assertNotFound();

    // Token errado no master retorna 404
    $this->get('https://master.aurobarber.com.br/2929?k=token-errado')->assertNotFound();

    // Token correto no master grava cookie seguro HttpOnly e redireciona para a raiz / (painel master sem /saas)
    $unlockResponse = $this->get('https://master.aurobarber.com.br/2929?k=segredo-master-2026');
    $unlockResponse->assertRedirect('/');
    $unlockResponse->assertCookie(RequireSaasAccessGate::COOKIE_NAME);

    $expectedFingerprint = RequireSaasAccessGate::expectedFingerprint('segredo-master-2026');

    // Próxima visita direta a https://master.aurobarber.com.br/ com o cookie salvo redireciona para o painel (sem 404) e renova cookie
    $revisitResponse = $this->withCookie(RequireSaasAccessGate::COOKIE_NAME, $expectedFingerprint)
        ->get('https://master.aurobarber.com.br/');

    $revisitResponse->assertRedirect('/saas');
    $revisitResponse->assertCookie(RequireSaasAccessGate::COOKIE_NAME);

    // Helper SaasPanelProvider::panelUrl remove o prefixo /saas quando SAAS_PANEL_DOMAIN está configurado
    expect(SaasPanelProvider::panelUrl())->toBe('https://master.aurobarber.com.br')
        ->and(SaasPanelProvider::panelUrl('/login'))->toBe('https://master.aurobarber.com.br/login');

    config(['app.saas_panel_domain' => '']);
    expect(SaasPanelProvider::panelUrl('/login'))->toBe(url('/saas/login'));
});

test('master.aurobarber.com.br/admin/{slug} resolve corretamente o tenant e troca o schema PostgreSQL da barbearia', function () {
    $shop = createActiveBarbershop('marinho', 'Barbearia Marinho');
    $shop->update(['schema_name' => 'tenant_marinho']);

    $switchedSchemas = [];
    $tenantService = new class($switchedSchemas) extends TenantService
    {
        /** @param array<int, string> $switchedSchemas */
        public function __construct(public array &$switchedSchemas) {}

        public function switchToTenant(string $schema): void
        {
            $this->switchedSchemas[] = $schema;
        }

        public function switchToPublic(): void
        {
            $this->switchedSchemas[] = 'public';
        }
    };

    $middleware = new ResolveTenantSchema($tenantService);

    $request = Request::create('https://master.aurobarber.com.br/admin/marinho', 'GET');
    $resolvedInsideRequest = null;

    $middleware->handle($request, function () use (&$resolvedInsideRequest) {
        $resolvedInsideRequest = app()->bound('current_tenant_barbershop')
            ? app('current_tenant_barbershop')
            : null;

        return response('ok');
    });

    expect($resolvedInsideRequest)->toBeInstanceOf(Barbershop::class);
    expect($resolvedInsideRequest->slug)->toBe('marinho');
    expect($switchedSchemas)->toContain('tenant_marinho');
});

test('proteção anti-IDOR bloqueia acesso a /{outroId} no subdomínio e SSO assinado é de uso único', function () {
    $marinho = createActiveBarbershop('marinho', 'Barbearia Marinho');
    $outra = createActiveBarbershop('outra', 'Outra Barbearia');

    $ownerMarinho = User::factory()->create([
        'name' => 'Dono Marinho',
        'role' => 'owner',
        'barbershop_id' => $marinho->id,
        'is_active' => true,
    ]);
    $ownerMarinho->barbershops()->attach($marinho->id, ['role' => 'owner', 'is_primary' => true]);

    // Tentativa de IDOR: usuário da Marinho tentando /{id_da_outra} no subdomínio -> 403
    $this->actingAs($ownerMarinho)
        ->get("https://marinho.aurobarber.com.br/{$outra->id}")
        ->assertForbidden();

    // Emissão de SSO assinado para unidade autorizada funciona 1 vez e bloqueia reuso (replay)
    $master = User::factory()->create([
        'name' => 'Master Admin',
        'role' => 'master_admin',
        'is_active' => true,
    ]);

    $ssoUrl = app(TenantSsoService::class)->createSignedUrl($master, $marinho, 'daily-schedule');
    expect($ssoUrl)->toStartWith('https://marinho.aurobarber.com.br/sso/');

    // Primeira utilização: autentica no subdomínio e redireciona para /{id}/daily-schedule
    $this->get($ssoUrl)
        ->assertRedirect("https://marinho.aurobarber.com.br/{$marinho->id}/daily-schedule");
    expect(auth()->id())->toBe($master->id);

    // Segunda utilização (replay): bloqueada com 403
    $this->flushSession();
    $this->get($ssoUrl)->assertForbidden();
});
