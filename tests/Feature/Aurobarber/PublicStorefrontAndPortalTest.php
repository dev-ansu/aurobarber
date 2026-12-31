<?php

declare(strict_types=1);

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\Product;
use App\Models\Professional;
use App\Models\Service;
use App\Services\EvolutionApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('services.turnstile.site_key', null);
    config()->set('services.turnstile.secret_key', null);
});

it('displays public products on the barbershop storefront and hides insumos or hidden products', function (): void {
    $barbershop = Barbershop::create([
        'name' => 'Barbearia Vitrine',
        'slug' => 'barbearia-vitrine',
        'is_active' => true,
        'license_status' => 'active',
        'city' => 'Fortaleza / CE',
        'address' => 'Rua das Palmeiras, 120',
        'whatsapp' => '85999990001',
    ]);

    Service::create([
        'barbershop_id' => $barbershop->id,
        'name' => 'Corte Social',
        'category' => 'cabelo',
        'price' => 45.00,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    Product::create([
        'barbershop_id' => $barbershop->id,
        'name' => 'Pomada Matte Premium',
        'category' => 'cosmetico',
        'description' => 'Fixação forte com acabamento seco.',
        'image_url' => 'products/pomada.jpg',
        'price' => 49.90,
        'stock_quantity' => 12,
        'min_stock_alert' => 3,
        'is_active' => true,
        'show_on_public_page' => true,
    ]);

    Product::create([
        'barbershop_id' => $barbershop->id,
        'name' => 'Lâmina Uso Interno',
        'category' => 'insumo',
        'price' => 2.00,
        'stock_quantity' => 50,
        'min_stock_alert' => 10,
        'is_active' => true,
        'show_on_public_page' => true,
    ]);

    Product::create([
        'barbershop_id' => $barbershop->id,
        'name' => 'Produto Oculto Vitrine',
        'category' => 'bar',
        'price' => 12.00,
        'stock_quantity' => 10,
        'min_stock_alert' => 2,
        'is_active' => true,
        'show_on_public_page' => false,
    ]);

    $response = $this->get('/barbearia-vitrine');

    $response->assertOk()
        ->assertSee('Pomada Matte Premium')
        ->assertSee('Fixação forte com acabamento seco.')
        ->assertSee('pomada.jpg')
        ->assertDontSee('Lâmina Uso Interno')
        ->assertDontSee('Produto Oculto Vitrine')
        ->assertSee('Horário de atendimento')
        ->assertSee('Meus Agendamentos');
});

it('allows client protocol lookup only when phone matches and blocks mismatched phone', function (): void {
    $barbershop = Barbershop::create([
        'name' => 'Barbearia Portal',
        'slug' => 'barbearia-portal',
        'is_active' => true,
        'license_status' => 'active',
    ]);

    $professional = Professional::create([
        'barbershop_id' => $barbershop->id,
        'name' => 'João Barber',
        'is_active' => true,
    ]);

    $service = Service::create([
        'barbershop_id' => $barbershop->id,
        'name' => 'Degradê',
        'category' => 'cabelo',
        'price' => 50.00,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    $appointment = Appointment::create([
        'barbershop_id' => $barbershop->id,
        'professional_id' => $professional->id,
        'service_id' => $service->id,
        'client_name' => 'Carlos Eduardo',
        'client_phone' => '85999991234',
        'scheduled_at' => now()->addDay()->setTime(14, 0),
        'ends_at' => now()->addDay()->setTime(14, 30),
        'status' => 'confirmed',
        'service_price' => 50.00,
        'commission_rate' => 50.00,
        'commission_amount' => 25.00,
    ]);

    // Telefone errado não pode acessar
    $this->post('/barbearia-portal/meus-agendamentos/consultar-protocolo', [
        'phone' => '85988887777',
        'protocol' => $appointment->id,
    ])->assertRedirect()
        ->assertSessionHas('error');

    // Telefone correto redireciona para o token seguro de autoatendimento
    $this->post('/barbearia-portal/meus-agendamentos/consultar-protocolo', [
        'phone' => '(85) 99999-1234',
        'protocol' => $appointment->id,
    ])->assertRedirect(route('appointment.manage.show', [
        'slug' => 'barbearia-portal',
        'token' => $appointment->public_token,
    ]));
});

it('authenticates client via WhatsApp OTP, displays appointments and loyalty, and logs out', function (): void {
    $barbershop = Barbershop::create([
        'name' => 'Barbearia OTP',
        'slug' => 'barbearia-otp',
        'is_active' => true,
        'license_status' => 'active',
        'has_unrestricted_access' => true,
        'whatsapp_status' => 'open',
        'whatsapp_instance_name' => 'aurobarber_otp',
        'loyalty_enabled' => true,
        'loyalty_target_cuts' => 10,
    ]);

    $professional = Professional::create([
        'barbershop_id' => $barbershop->id,
        'name' => 'Lucas Silva',
        'is_active' => true,
    ]);

    $service = Service::create([
        'barbershop_id' => $barbershop->id,
        'name' => 'Corte + Barba',
        'category' => 'combo',
        'price' => 80.00,
        'duration_minutes' => 45,
        'is_active' => true,
    ]);

    Appointment::create([
        'barbershop_id' => $barbershop->id,
        'professional_id' => $professional->id,
        'service_id' => $service->id,
        'client_name' => 'Rafael Mendes',
        'client_phone' => '85991234567',
        'scheduled_at' => now()->addDays(2)->setTime(15, 0),
        'ends_at' => now()->addDays(2)->setTime(15, 45),
        'status' => 'confirmed',
        'service_price' => 80.00,
        'commission_rate' => 50.00,
        'commission_amount' => 40.00,
    ]);

    BarbershopClient::query()
        ->where('barbershop_id', $barbershop->id)
        ->update(['loyalty_stamps' => 4]);

    $capturedCode = null;
    $mockEvolution = Mockery::mock(EvolutionApiService::class);
    $mockEvolution->shouldReceive('sendText')
        ->once()
        ->andReturnUsing(function (string $instance, string $phone, string $text) use (&$capturedCode): array {
            preg_match('/\*(\d{6})\*/', $text, $matches);
            $capturedCode = $matches[1] ?? null;

            return ['ok' => true, 'message' => null];
        });
    app()->instance(EvolutionApiService::class, $mockEvolution);

    Cache::flush();

    $this->post('/barbearia-otp/meus-agendamentos/enviar-codigo', [
        'phone' => '(85) 99123-4567',
    ])->assertRedirect(route('client.portal.index', ['slug' => 'barbearia-otp']))
        ->assertSessionHas('success');

    expect($capturedCode)->toHaveLength(6);

    // Código errado é rejeitado
    $this->post('/barbearia-otp/meus-agendamentos/verificar-codigo', [
        'code' => '000000',
    ])->assertSessionHas('error');

    // Código correto autentica e exibe agendamentos + fidelidade
    $this->post('/barbearia-otp/meus-agendamentos/verificar-codigo', [
        'code' => $capturedCode,
    ])->assertRedirect(route('client.portal.index', ['slug' => 'barbearia-otp']))
        ->assertSessionHas('success');

    $this->get('/barbearia-otp/meus-agendamentos')
        ->assertOk()
        ->assertSee('Rafael Mendes')
        ->assertSee('Corte + Barba')
        ->assertSee('Cartão Fidelidade')
        ->assertSee('4 / 10 cortes');

    $this->post('/barbearia-otp/meus-agendamentos/sair')
        ->assertRedirect(route('client.portal.index', ['slug' => 'barbearia-otp']));

    expect(session("client_portal.{$barbershop->id}"))->toBeNull();
});

it('lists eligible active barbershops in the public directory /buscar and hides demo, hidden, and suspended shops', function (): void {
    Barbershop::create([
        'name' => 'Barbearia Aberta Centro',
        'slug' => 'barbearia-aberta-centro',
        'city' => 'Fortaleza / CE',
        'address' => 'Av. Santos Dumont, 500',
        'latitude' => -3.7327203,
        'longitude' => -38.5270134,
        'is_active' => true,
        'show_in_directory' => true,
        'license_status' => 'active',
        'cached_rating_avg' => 4.9,
        'cached_rating_count' => 12,
    ]);

    Barbershop::create([
        'name' => 'Barbearia Privada',
        'slug' => 'barbearia-privada',
        'is_active' => true,
        'show_in_directory' => false,
        'license_status' => 'active',
    ]);

    Barbershop::create([
        'name' => 'Barbearia Suspensa',
        'slug' => 'barbearia-suspensa',
        'is_active' => true,
        'show_in_directory' => true,
        'license_status' => 'suspended',
    ]);

    Barbershop::create([
        'name' => 'Barbearia Demo Oficial',
        'slug' => (string) config('demo.slug', 'demo'),
        'is_active' => true,
        'show_in_directory' => true,
        'license_status' => 'active',
    ]);

    $response = $this->get('/buscar');

    $response->assertOk()
        ->assertSee('Barbearia Aberta Centro')
        ->assertSee('Fortaleza')
        ->assertDontSee('Barbearia Privada')
        ->assertDontSee('Barbearia Suspensa')
        ->assertDontSee('Barbearia Demo Oficial');

    $this->get('/barbearias')->assertRedirect('/buscar');
});
