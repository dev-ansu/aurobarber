<?php

declare(strict_types=1);

use App\Models\Barbershop;
use App\Models\Payable;
use App\Models\Product;
use App\Models\SaasPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
});

test('daily finance alert command notifies owner about due today, overdue payables and low stock idempotently and skips demo', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 8, 0, 0));

    config()->set('services.evolution.url', 'https://evolution.test');
    config()->set('services.evolution.api_key', 'test-api-key');

    Http::fake([
        'https://evolution.test/message/sendText/*' => Http::response(['key' => ['id' => 'msg-1']], 200),
    ]);

    $plan = SaasPlan::create([
        'name' => 'Pro WhatsApp',
        'slug' => 'pro-whatsapp',
        'monthly_price' => 89.90,
        'billing_cycle_days' => 30,
        'whatsapp_enabled' => true,
        'is_active' => true,
    ]);

    $owner = User::create([
        'name' => 'Dono Alerta',
        'email' => 'dono-alerta@example.test',
        'phone' => '11999998888',
        'password' => 'password',
        'role' => 'owner',
        'is_active' => true,
    ]);

    $shop = Barbershop::create([
        'name' => 'Barbearia Alerta',
        'slug' => 'barbearia-alerta',
        'owner_id' => $owner->id,
        'saas_plan_id' => $plan->id,
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addMonth(),
        'whatsapp_instance_name' => 'barbearia_alerta',
        'whatsapp_status' => 'open',
        'whatsapp_connected_at' => now()->subDay(),
        'whatsapp_daily_finance_alert' => true,
    ]);

    $demoShop = Barbershop::create([
        'name' => 'Barbearia Demo',
        'slug' => 'demo',
        'owner_id' => $owner->id,
        'saas_plan_id' => $plan->id,
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addMonth(),
        'whatsapp_instance_name' => 'barbearia_demo',
        'whatsapp_status' => 'open',
        'whatsapp_connected_at' => now()->subDay(),
        'whatsapp_daily_finance_alert' => true,
    ]);

    // Conta vencendo hoje (R$ 150) + vencida (R$ 300) + produto com estoque baixo
    Payable::create([
        'barbershop_id' => $shop->id,
        'description' => 'Internet Hoje',
        'amount' => 150.0,
        'due_date' => '2026-11-11',
        'status' => 'pending',
    ]);

    Payable::create([
        'barbershop_id' => $shop->id,
        'description' => 'Fornecedor Atrasado',
        'amount' => 300.0,
        'due_date' => '2026-11-08',
        'status' => 'pending',
    ]);

    Product::create([
        'barbershop_id' => $shop->id,
        'name' => 'Cera Modeladora',
        'price' => 45.0,
        'stock_quantity' => 2,
        'min_stock_alert' => 5,
        'is_active' => true,
    ]);

    // Mesmo cenário na demo (NÃO deve disparar)
    Payable::create([
        'barbershop_id' => $demoShop->id,
        'description' => 'Conta Demo',
        'amount' => 100.0,
        'due_date' => '2026-11-11',
        'status' => 'pending',
    ]);

    $this->artisan('aurobarber:send-daily-finance-alerts')->assertSuccessful();

    Http::assertSentCount(1);
    Http::assertSent(function ($request): bool {
        $text = (string) ($request['text'] ?? '');

        return str_contains($request->url(), 'barbearia_alerta')
            && str_contains($text, 'Contas vencendo hoje:')
            && str_contains($text, '150,00')
            && str_contains($text, 'Contas em atraso:')
            && str_contains($text, '300,00')
            && str_contains($text, 'Cera Modeladora');
    });

    expect($shop->fresh()->whatsapp_finance_alert_last_sent_date?->toDateString())->toBe('2026-11-11');

    // Segunda execução no mesmo dia é idempotente (nenhum envio extra)
    $this->artisan('aurobarber:send-daily-finance-alerts')->assertSuccessful();
    Http::assertSentCount(1);
});

test('whatsapp health monitor flags disconnected instances and clears alert on reconnection', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 10, 0, 0));

    config()->set('services.evolution.url', 'https://evolution.test');
    config()->set('services.evolution.api_key', 'test-api-key');

    $plan = SaasPlan::create([
        'name' => 'Pro Health',
        'slug' => 'pro-health',
        'monthly_price' => 89.90,
        'billing_cycle_days' => 30,
        'whatsapp_enabled' => true,
        'is_active' => true,
    ]);

    $shop = Barbershop::create([
        'name' => 'Barbearia Health',
        'slug' => 'barbearia-health',
        'saas_plan_id' => $plan->id,
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addMonth(),
        'whatsapp_instance_name' => 'barbearia_health',
        'whatsapp_status' => 'open',
        'whatsapp_connected_at' => now()->subDays(2),
    ]);

    // 1. Primeira verificação: desconexão; 2. Segunda verificação: reconexão ('open')
    Http::fake([
        'https://evolution.test/instance/connectionState/barbearia_health' => Http::sequence()
            ->push(['instance' => ['state' => 'close']], 200)
            ->push(['instance' => ['state' => 'open']], 200),
    ]);

    $this->artisan('aurobarber:check-whatsapp-health')->assertSuccessful();

    $shop->refresh();
    expect($shop->whatsapp_status)->toBe('disconnected')
        ->and($shop->whatsapp_disconnected_alerted_at)->not->toBeNull();

    $this->artisan('aurobarber:check-whatsapp-health')->assertSuccessful();

    $shop->refresh();
    expect($shop->whatsapp_status)->toBe('open')
        ->and($shop->whatsapp_disconnected_alerted_at)->toBeNull();
});
