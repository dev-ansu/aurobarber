<?php

use App\Filament\Resources\Payables\Pages\ManagePayables;
use App\Filament\Resources\Payables\PayableResource;
use App\Models\Barbershop;
use App\Models\Payable;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

afterEach(function (): void {
    Carbon::setTestNow();
});

test('payables are managed from one Filament resource page and created in the active tenant', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 10, 0, 0)); // Quarta-feira

    $barbershop = Barbershop::create([
        'name' => 'Barbearia Teste',
        'slug' => 'barbearia-teste',
    ]);
    $otherBarbershop = Barbershop::create([
        'name' => 'Outra Barbearia',
        'slug' => 'outra-barbearia',
    ]);

    $owner = User::create([
        'name' => 'Dono Teste',
        'email' => 'dono@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $barbershop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($barbershop->id, [
        'role' => 'owner',
        'is_primary' => true,
    ]);

    $otherPayable = Payable::create([
        'barbershop_id' => $otherBarbershop->id,
        'description' => 'Despesa de outra unidade',
        'amount' => 80,
        'due_date' => today()->addDay(),
    ]);

    Filament::setTenant($barbershop, isQuiet: true);
    $this->actingAs($owner);

    expect(array_keys(PayableResource::getPages()))->toBe(['index'])
        ->and(PayableResource::getPages()['index']->getPage())->toBe(ManagePayables::class);

    Livewire::test(ManagePayables::class)
        ->callAction('create', [
            'description' => 'Conta de energia',
            'amount' => 120,
            'due_date' => today()->addDays(3)->toDateString(),
        ])
        ->assertCanSeeTableRecords(Payable::where('barbershop_id', $barbershop->id)->get())
        ->assertCanNotSeeTableRecords([$otherPayable]);

    $payable = Payable::where('description', 'Conta de energia')->sole();

    expect($payable->barbershop_id)->toBe($barbershop->id)
        ->and($payable->created_by_id)->toBe($owner->id);
});

test('payables page defaults to current month tab and supports this week (monday to sunday) and period filters', function () {
    // Quarta-feira, 11/11/2026 -> semana seg 09/11 a dom 15/11; mês 01/11 a 30/11
    Carbon::setTestNow(Carbon::create(2026, 11, 11, 10, 0, 0));

    $barbershop = Barbershop::create([
        'name' => 'Barbearia Fluxo',
        'slug' => 'barbearia-fluxo',
    ]);

    $owner = User::create([
        'name' => 'Dono Fluxo',
        'email' => 'dono-fluxo@example.test',
        'password' => 'password',
        'role' => 'owner',
        'barbershop_id' => $barbershop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($barbershop->id, [
        'role' => 'owner',
        'is_primary' => true,
    ]);

    $lastMonthPayable = Payable::create([
        'barbershop_id' => $barbershop->id,
        'description' => 'Aluguel Outubro',
        'amount' => 1500,
        'due_date' => '2026-10-25',
        'status' => 'pending',
    ]);

    $thisWeekMondayPending = Payable::create([
        'barbershop_id' => $barbershop->id,
        'description' => 'Internet Segunda',
        'amount' => 120,
        'due_date' => '2026-11-09',
        'status' => 'pending',
    ]);

    $thisWeekSundayPending = Payable::create([
        'barbershop_id' => $barbershop->id,
        'description' => 'Fornecedor Domingo',
        'amount' => 250,
        'due_date' => '2026-11-15',
        'status' => 'pending',
    ]);

    $thisWeekPaid = Payable::create([
        'barbershop_id' => $barbershop->id,
        'description' => 'Água Paga na Semana',
        'amount' => 90,
        'due_date' => '2026-11-10',
        'status' => 'paid',
        'payment_date' => '2026-11-10',
        'amount_paid' => 90,
    ]);

    $laterThisMonthPending = Payable::create([
        'barbershop_id' => $barbershop->id,
        'description' => 'Aluguel Novembro',
        'amount' => 1500,
        'due_date' => '2026-11-25',
        'status' => 'pending',
    ]);

    $nextMonthPending = Payable::create([
        'barbershop_id' => $barbershop->id,
        'description' => 'Aluguel Dezembro',
        'amount' => 1500,
        'due_date' => '2026-12-05',
        'status' => 'pending',
    ]);

    Filament::setTenant($barbershop, isQuiet: true);
    $this->actingAs($owner);

    // 1. Aba padrão: Mês Atual (mostra pendentes e pagas do mês atual, oculta mês anterior e próximo mês)
    Livewire::test(ManagePayables::class)
        ->assertSet('activeTab', 'current_month')
        ->assertCanSeeTableRecords([
            $thisWeekMondayPending,
            $thisWeekSundayPending,
            $thisWeekPaid,
            $laterThisMonthPending,
        ])
        ->assertCanNotSeeTableRecords([
            $lastMonthPayable,
            $nextMonthPending,
        ])
        // 2. Aba Esta Semana: somente pendentes de segunda (09/11) a domingo (15/11)
        ->set('activeTab', 'this_week')
        ->assertCanSeeTableRecords([
            $thisWeekMondayPending,
            $thisWeekSundayPending,
        ])
        ->assertCanNotSeeTableRecords([
            $thisWeekPaid,
            $laterThisMonthPending,
            $lastMonthPayable,
            $nextMonthPending,
        ])
        // 3. Aba Todas + filtro de período "Próximo mês"
        ->set('activeTab', 'all')
        ->assertCanSeeTableRecords([
            $lastMonthPayable,
            $thisWeekMondayPending,
            $thisWeekSundayPending,
            $thisWeekPaid,
            $laterThisMonthPending,
            $nextMonthPending,
        ])
        ->filterTable('due_period', 'next_month')
        ->assertCanSeeTableRecords([$nextMonthPending])
        ->assertCanNotSeeTableRecords([
            $lastMonthPayable,
            $thisWeekMondayPending,
            $laterThisMonthPending,
        ]);
});

test('payable due window helpers return expected labels and colors for monday-to-sunday week and current month', function () {
    // Quarta-feira, 11/11/2026 (seg 09/11 a dom 15/11)
    $ref = Carbon::create(2026, 11, 11, 10, 0, 0);

    $overdueOneDay = new Payable(['status' => 'pending', 'due_date' => '2026-11-10']);
    $overdueThreeDays = new Payable(['status' => 'pending', 'due_date' => '2026-11-08']);
    $dueToday = new Payable(['status' => 'pending', 'due_date' => '2026-11-11']);
    $dueTomorrow = new Payable(['status' => 'pending', 'due_date' => '2026-11-12']);
    $dueThisWeekSunday = new Payable(['status' => 'pending', 'due_date' => '2026-11-15']);
    $dueThisMonthAfterWeek = new Payable(['status' => 'pending', 'due_date' => '2026-11-16']);
    $dueNextMonth = new Payable(['status' => 'pending', 'due_date' => '2026-12-01']);
    $paidBill = new Payable(['status' => 'paid', 'due_date' => '2026-11-11']);

    expect($overdueOneDay->dueWindowLabel($ref))->toBe('Vencida há 1 dia')
        ->and($overdueOneDay->dueWindowColor($ref))->toBe('danger')
        ->and($overdueThreeDays->dueWindowLabel($ref))->toBe('Vencida há 3 dias')
        ->and($overdueThreeDays->dueWindowColor($ref))->toBe('danger')
        ->and($dueToday->dueWindowLabel($ref))->toBe('Hoje')
        ->and($dueToday->dueWindowColor($ref))->toBe('warning')
        ->and($dueTomorrow->dueWindowLabel($ref))->toBe('Amanhã')
        ->and($dueTomorrow->dueWindowColor($ref))->toBe('warning')
        ->and($dueThisWeekSunday->dueWindowLabel($ref))->toBe('Esta semana')
        ->and($dueThisWeekSunday->dueWindowColor($ref))->toBe('info')
        ->and($dueThisMonthAfterWeek->dueWindowLabel($ref))->toBe('Este mês')
        ->and($dueThisMonthAfterWeek->dueWindowColor($ref))->toBe('gray')
        ->and($dueNextMonth->dueWindowLabel($ref))->toBeNull()
        ->and($paidBill->dueWindowLabel($ref))->toBeNull();
});
