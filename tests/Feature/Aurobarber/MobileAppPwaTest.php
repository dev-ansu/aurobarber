<?php

declare(strict_types=1);

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\Product;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('services.turnstile.site_key', null);
    config()->set('services.turnstile.secret_key', null);
});

it('renders the mobile app hub at /app and redirects /baixar-app', function (): void {
    Barbershop::create([
        'name' => 'Barbearia App Alpha',
        'slug' => 'app-alpha',
        'is_active' => true,
        'show_in_directory' => true,
        'license_status' => 'active',
        'city' => 'São Paulo / SP',
    ]);

    Barbershop::create([
        'name' => 'Barbearia Oculta App',
        'slug' => 'oculta-app',
        'is_active' => true,
        'show_in_directory' => false,
        'license_status' => 'active',
    ]);

    $this->get('/baixar-app')->assertRedirect('/app');

    $this->get('/app')
        ->assertOk()
        ->assertSee('Barbearia App Alpha')
        ->assertDontSee('Barbearia Oculta App')
        ->assertSee('/app/manifest.webmanifest');
});

it('serves valid PWA manifests with PNG icons for hub, barbershop and panel', function (): void {
    Barbershop::create([
        'name' => 'Barbearia Estilo',
        'slug' => 'estilo-club',
        'is_active' => true,
        'license_status' => 'active',
        'brand_color' => '#ea580c',
    ]);

    $this->get('/app/manifest.webmanifest')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJsonPath('display', 'standalone')
        ->assertJsonPath('start_url', '/app')
        ->assertJsonFragment(['sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'])
        ->assertJsonFragment(['sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable']);

    $this->get('/estilo-club/app/manifest.webmanifest')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJsonPath('name', 'Barbearia Estilo')
        ->assertJsonPath('start_url', '/estilo-club/app')
        ->assertJsonPath('theme_color', '#ea580c');

    $this->get('/pwa/manifest.webmanifest?panel=admin')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJsonPath('start_url', '/painel');
});

it('renders white-label barbershop app with services, professionals and public products only', function (): void {
    $shop = Barbershop::create([
        'name' => 'Barbearia Prime',
        'slug' => 'barbearia-prime',
        'is_active' => true,
        'license_status' => 'active',
        'brand_color' => '#d97706',
    ]);

    Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte Degradê',
        'category' => 'cabelo',
        'price' => 50.00,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Lucas Silva',
        'is_active' => true,
    ]);

    Product::create([
        'barbershop_id' => $shop->id,
        'name' => 'Óleo para Barba',
        'category' => 'cosmetico',
        'price' => 39.90,
        'stock_quantity' => 5,
        'min_stock_alert' => 1,
        'is_active' => true,
        'show_on_public_page' => true,
    ]);

    Product::create([
        'barbershop_id' => $shop->id,
        'name' => 'Gilete Interna',
        'category' => 'insumo',
        'price' => 1.50,
        'stock_quantity' => 100,
        'min_stock_alert' => 10,
        'is_active' => true,
        'show_on_public_page' => true,
    ]);

    $this->get('/barbearia-prime/app')
        ->assertOk()
        ->assertSee('Barbearia Prime')
        ->assertSee('Corte Degradê')
        ->assertSee('Lucas Silva')
        ->assertSee('Óleo para Barba')
        ->assertDontSee('Gilete Interna');
});

it('enforces server-side tenant and restricted barber isolation in team mode and never leaks client phone', function (): void {
    $shop = Barbershop::create([
        'name' => 'Barbearia Segurança',
        'slug' => 'barbearia-seguranca',
        'is_active' => true,
        'license_status' => 'active',
    ]);

    $otherShop = Barbershop::create([
        'name' => 'Outra Barbearia',
        'slug' => 'outra-barbearia',
        'is_active' => true,
        'license_status' => 'active',
    ]);

    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte Masculino',
        'category' => 'cabelo',
        'price' => 45.00,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    $barberUser = User::factory()->create([
        'name' => 'Barbeiro João',
        'role' => 'barber',
        'barbershop_id' => $shop->id,
    ]);
    $barberUser->barbershops()->attach($shop->id);

    $otherBarberUser = User::factory()->create([
        'name' => 'Barbeiro Externo',
        'role' => 'owner',
        'barbershop_id' => $otherShop->id,
    ]);
    $otherBarberUser->barbershops()->attach($otherShop->id);

    $profJoao = Professional::create([
        'barbershop_id' => $shop->id,
        'user_id' => $barberUser->id,
        'name' => 'João Barber',
        'is_active' => true,
    ]);

    $profPedro = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Pedro Barber',
        'is_active' => true,
    ]);

    Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $profJoao->id,
        'service_id' => $service->id,
        'client_name' => 'Cliente do João',
        'client_phone' => '11988887777',
        'scheduled_at' => now()->setTime(14, 0),
        'ends_at' => now()->setTime(14, 30),
        'status' => 'confirmed',
        'service_price' => 45.00,
        'commission_rate' => 50,
        'commission_amount' => 22.50,
        'is_blocked_slot' => false,
    ]);

    Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $profPedro->id,
        'service_id' => $service->id,
        'client_name' => 'Cliente do Pedro',
        'client_phone' => '11977776666',
        'scheduled_at' => now()->setTime(15, 0),
        'ends_at' => now()->setTime(15, 30),
        'status' => 'confirmed',
        'service_price' => 45.00,
        'commission_rate' => 50,
        'commission_amount' => 22.50,
        'is_blocked_slot' => false,
    ]);

    // Visitante não autenticado não vê agenda da equipe
    $this->get('/barbearia-seguranca/app?tab=team')
        ->assertOk()
        ->assertDontSee('Cliente do João')
        ->assertDontSee('Cliente do Pedro')
        ->assertDontSee('11988887777');

    // Usuário de outra barbearia não vê agenda desta barbearia
    $this->actingAs($otherBarberUser)
        ->get('/barbearia-seguranca/app?tab=team')
        ->assertOk()
        ->assertDontSee('Cliente do João')
        ->assertDontSee('Cliente do Pedro');

    // Barbeiro restrito vê SOMENTE seus agendamentos e sem telefone exposto (LGPD)
    $this->actingAs($barberUser)
        ->get('/barbearia-seguranca/app?tab=team')
        ->assertOk()
        ->assertSee('Visão do Barbeiro')
        ->assertSee('Cliente do João')
        ->assertDontSee('Cliente do Pedro')
        ->assertDontSee('11988887777');
});

test('manifest WebAPK do painel administrativo e do painel Master retornam icones PNG e shortcuts', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia App',
        'slug' => 'barbearia-app',
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addMonths(3),
    ]);

    $this->get('/manifest.json?tenant=barbearia-app')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJsonPath('start_url', '/painel/'.$shop->id)
        ->assertJsonPath('display', 'standalone')
        ->assertJsonFragment(['sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'])
        ->assertJsonFragment(['sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'])
        ->assertJsonFragment(['short_name' => 'Agenda', 'url' => '/painel/'.$shop->id.'/daily-schedule']);

    config(['app.saas_panel_domain' => 'master.aurobarber.com.br']);
    $this->get('/pwa/manifest.webmanifest?panel=saas')
        ->assertOk()
        ->assertJsonPath('start_url', '/')
        ->assertJsonPath('display', 'standalone');
});

test('tela de login mobile-first nao exibe barra inferior e painel admin exibe bottom nav respeitando papel', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia Mobile',
        'slug' => 'barbearia-mobile',
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addMonths(3),
    ]);

    $owner = User::create([
        'name' => 'Dono Mobile',
        'email' => 'dono-mobile@test.com',
        'password' => bcrypt('Secret@123!'),
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shop->id);

    $barber = User::create([
        'name' => 'Barbeiro Mobile',
        'email' => 'barbeiro-mobile@test.com',
        'password' => bcrypt('Secret@123!'),
        'role' => 'barber',
        'barbershop_id' => $shop->id,
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $barber->barbershops()->attach($shop->id);

    Professional::create([
        'barbershop_id' => $shop->id,
        'user_id' => $barber->id,
        'name' => 'Barbeiro Mobile',
        'is_active' => true,
    ]);

    // Login mobile-first: sem barra inferior
    $this->get('/painel/login')
        ->assertOk()
        ->assertSee('auro-login-card')
        ->assertDontSee('auro-mobile-bottom-nav');

    // Dono vê Início, Agenda, Caixa, Clientes e Menu
    $this->actingAs($owner)
        ->get('/painel/'.$shop->id)
        ->assertOk()
        ->assertSee('auro-mobile-bottom-nav')
        ->assertSee('Agenda')
        ->assertSee('Caixa')
        ->assertSee('Clientes');

    // Barbeiro restrito vê Agenda e Comissões, sem Caixa
    $this->flushSession();
    $this->actingAs($barber)
        ->get('/painel/'.$shop->id.'/daily-schedule')
        ->assertOk()
        ->assertSee('auro-mobile-bottom-nav')
        ->assertSee('<span class="auro-bottom-nav-label">Comissões</span>', false)
        ->assertDontSee('<span class="auro-bottom-nav-label">Caixa</span>', false);
});

it('prioritizes barbershop logo in PWA manifests and falls back to brand/icon.svg with native launch_handler', function (): void {
    $shopWithLogo = Barbershop::create([
        'name' => 'Barbearia Com Logo',
        'slug' => 'barbearia-com-logo',
        'is_active' => true,
        'license_status' => 'active',
        'logo_url' => 'logos/custom-shop-logo.png',
        'brand_color' => '#d97706',
    ]);

    $this->get('/manifest.json?tenant='.$shopWithLogo->slug)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJsonPath('launch_handler.client_mode.0', 'navigate-existing')
        ->assertJsonPath('icons.0.src', asset('storage/logos/custom-shop-logo.png'))
        ->assertJsonFragment(['type' => 'image/svg+xml', 'sizes' => 'any']);

    $this->get('/'.$shopWithLogo->slug.'/app/manifest.webmanifest')
        ->assertOk()
        ->assertJsonPath('icons.0.src', asset('storage/logos/custom-shop-logo.png'))
        ->assertJsonPath('launch_handler.client_mode.0', 'navigate-existing');

    $this->get('/app/manifest.webmanifest')
        ->assertOk()
        ->assertJsonPath('launch_handler.client_mode.0', 'navigate-existing')
        ->assertJsonPath('icons.0.type', 'image/svg+xml');
});
