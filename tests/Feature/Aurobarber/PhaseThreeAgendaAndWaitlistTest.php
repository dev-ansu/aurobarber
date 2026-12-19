<?php

declare(strict_types=1);

use App\Filament\Pages\DailySchedule;
use App\Filament\Pages\WaitlistPage;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\Professional;
use App\Models\SaasPlan;
use App\Models\Service;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Services\SensitiveClientData;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
});

test('client can confirm upcoming appointment in one click via unique token', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 10, 0, 0));

    $shop = Barbershop::create([
        'name' => 'Barbearia Confirm',
        'slug' => 'barbearia-confirm',
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addMonth(),
        'allow_client_self_service' => true,
    ]);

    $pro = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Rafael',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte',
        'price' => 50,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    $appointment = Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $service->id,
        'client_name' => 'Bruno',
        'client_phone' => '11999990001',
        'scheduled_at' => '2026-11-12 14:00:00',
        'ends_at' => '2026-11-12 14:30:00',
        'status' => 'pending',
        'service_price' => 50,
        'commission_rate' => 50,
        'commission_amount' => 25,
    ]);

    $this->get(route('appointment.manage.show', ['slug' => $shop->slug, 'token' => $appointment->public_token]))
        ->assertOk()
        ->assertSee('Confirmar minha presença');

    $this->post(route('appointment.manage.confirm', ['slug' => $shop->slug, 'token' => $appointment->public_token]))
        ->assertRedirect(route('appointment.manage.show', ['slug' => $shop->slug, 'token' => $appointment->public_token]));

    expect($appointment->fresh()->status)->toBe('confirmed');
});

test('daily schedule creates recurring blocked slots, skips conflicts, and cancels block series', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 9, 0, 0));

    $shop = Barbershop::create([
        'name' => 'Barbearia Bloqueio',
        'slug' => 'barbearia-bloqueio',
        'is_active' => true,
    ]);

    $owner = User::create([
        'name' => 'Dono Bloqueio',
        'email' => 'dono-bloq@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $pro = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'Diego',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $service = Service::create([
        'barbershop_id' => $shop->id,
        'name' => 'Corte',
        'price' => 50,
        'duration_minutes' => 30,
        'is_active' => true,
    ]);

    // Conflito na 2ª semana (18/11 às 12:00) — NÃO deve ser sobrescrito
    Appointment::create([
        'barbershop_id' => $shop->id,
        'professional_id' => $pro->id,
        'service_id' => $service->id,
        'client_name' => 'Cliente Real',
        'scheduled_at' => '2026-11-18 12:00:00',
        'ends_at' => '2026-11-18 12:30:00',
        'status' => 'confirmed',
        'service_price' => 50,
        'commission_rate' => 50,
        'commission_amount' => 25,
    ]);

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($owner);

    Livewire::test(DailySchedule::class)
        ->callAction('blockSchedule', [
            'professional_id' => $pro->id,
            'date' => '2026-11-11',
            'start_time' => '12:00',
            'end_time' => '13:00',
            'reason' => 'Curso semanal',
            'recurrence' => 'weekly',
            'occurrences' => 4,
        ]);

    $blocks = Appointment::query()
        ->where('barbershop_id', $shop->id)
        ->where('is_blocked_slot', true)
        ->orderBy('scheduled_at')
        ->get();

    // 4 ocorrências pedidas, 1 com conflito (18/11) -> 3 bloqueios criados com o mesmo block_group_id
    expect($blocks)->toHaveCount(3)
        ->and($blocks->pluck('block_group_id')->unique()->count())->toBe(1)
        ->and($blocks->first()->block_group_id)->not->toBeNull();

    $groupId = (string) $blocks->first()->block_group_id;

    Livewire::test(DailySchedule::class)
        ->call('cancelBlockSeries', $groupId);

    expect(Appointment::where('barbershop_id', $shop->id)->where('is_blocked_slot', true)->count())->toBe(0)
        ->and(Appointment::where('barbershop_id', $shop->id)->where('client_name', 'Cliente Real')->count())->toBe(1);
});

test('public waitlist stores LGPD-encrypted phone and admin can notify via WhatsApp and mark booked', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 10, 0, 0));

    config()->set('services.evolution.url', 'https://evolution.test');
    config()->set('services.evolution.api_key', 'test-key');

    Http::fake([
        'https://evolution.test/message/sendText/*' => Http::response(['key' => ['id' => 'wl-1']], 200),
    ]);

    $plan = SaasPlan::create([
        'name' => 'Pro Waitlist',
        'slug' => 'pro-waitlist',
        'monthly_price' => 89.90,
        'billing_cycle_days' => 30,
        'whatsapp_enabled' => true,
        'is_active' => true,
    ]);

    $shop = Barbershop::create([
        'name' => 'Barbearia Fila',
        'slug' => 'barbearia-fila',
        'saas_plan_id' => $plan->id,
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addMonth(),
        'whatsapp_instance_name' => 'barbearia_fila',
        'whatsapp_status' => 'open',
        'whatsapp_connected_at' => now()->subDay(),
    ]);

    $owner = User::create([
        'name' => 'Dono Fila',
        'email' => 'dono-fila@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $pro = Professional::create([
        'barbershop_id' => $shop->id,
        'name' => 'André',
        'commission_rate' => 50,
        'is_active' => true,
    ]);

    $this->postJson(route('barbershop.waitlist.store', ['slug' => $shop->slug]), [
        'client_name' => 'Gustavo Espera',
        'client_phone' => '11988887777',
        'desired_date' => '2026-11-14',
        'preferred_period' => 'afternoon',
        'professional_id' => $pro->id,
    ])->assertCreated()
        ->assertJson(['success' => true]);

    $entry = WaitlistEntry::where('barbershop_id', $shop->id)->sole();
    expect(SensitiveClientData::isEncrypted($entry->getRawOriginal('client_phone')))->toBeTrue()
        ->and($entry->client_phone)->toBe('11988887777')
        ->and($entry->client_phone_hash)->not->toBeNull()
        ->and($entry->status)->toBe('waiting');

    Filament::setTenant($shop, isQuiet: true);
    $this->actingAs($owner);

    Livewire::test(WaitlistPage::class)
        ->assertSee('Gustavo Espera')
        ->call('notifyEntry', $entry->id)
        ->call('markBooked', $entry->id);

    Http::assertSentCount(1);
    expect($entry->fresh()->status)->toBe('booked')
        ->and($entry->fresh()->notified_at)->not->toBeNull();
});
