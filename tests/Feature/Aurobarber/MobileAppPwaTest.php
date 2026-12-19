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
        ->assertJsonPath('start_url', '/admin');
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
