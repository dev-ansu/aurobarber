<?php

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\Professional;
use App\Models\Service;
use App\Services\SensitiveClientData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('multiple appointments, reschedules and cancellations with same phone never duplicate barbershop client', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia Dedup',
        'slug' => 'barbearia-dedup-'.uniqid(),
        'is_active' => true,
        'license_status' => 'active',
    ]);

    $pro = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'João',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte',
        'price' => 40,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    // 1. Agendamento com máscara
    $a1 = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $service->id,
        'client_name' => 'Anderson Souza',
        'client_phone' => '(85) 99123-4567',
        'scheduled_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addMinutes(30),
        'status' => 'confirmed',
        'service_price' => 40,
        'commission_rate' => 50,
        'commission_amount' => 20,
    ]);

    // 2. Reagendamento do mesmo agendamento
    $a1->update(['scheduled_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addMinutes(30)]);

    // 3. Cancelamento do mesmo agendamento
    $a1->update(['status' => 'cancelled']);

    // 4. Novo encaixe com o mesmo telefone sem máscara e com prefixo 55
    Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $service->id,
        'client_name' => 'Anderson',
        'client_phone' => '5585991234567',
        'scheduled_at' => now()->addDays(3),
        'ends_at' => now()->addDays(3)->addMinutes(30),
        'status' => 'confirmed',
        'service_price' => 40,
        'commission_rate' => 50,
        'commission_amount' => 20,
    ]);

    $clients = BarbershopClient::query()->where('barbershop_id', $shop->id)->get();

    expect($clients)->toHaveCount(1)
        ->and($clients->first()->phone_hash)->toBe(SensitiveClientData::phoneHash('85991234567'))
        ->and($clients->first()->name)->toBe('Anderson Souza');
});

test('deduplicate-clients command merges legacy duplicate clients with null phone_hash', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia Legado',
        'slug' => 'barbearia-legado-'.uniqid(),
        'is_active' => true,
        'license_status' => 'active',
    ]);

    // Simula duplicatas antigas gravadas com phone_hash = null
    DB::table('barbershop_clients')->insert([
        [
            'barbershop_id' => $shop->id,
            'name' => 'Cliente Duplicado',
            'phone' => SensitiveClientData::encrypt('85998765432'),
            'phone_hash' => null,
            'total_visits' => 2,
            'total_spent' => 80,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'barbershop_id' => $shop->id,
            'name' => 'Cliente Duplicado',
            'phone' => SensitiveClientData::encrypt('85998765432'),
            'phone_hash' => null,
            'total_visits' => 3,
            'total_spent' => 120,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $this->artisan('aurobarber:deduplicate-clients', ['--tenant' => $shop->slug])
        ->assertExitCode(0);

    $clients = BarbershopClient::query()->where('barbershop_id', $shop->id)->get();
    expect($clients)->toHaveCount(1)
        ->and($clients->first()->phone_hash)->toBe(SensitiveClientData::phoneHash('85998765432'))
        ->and($clients->first()->total_visits)->toBe(3);
});
