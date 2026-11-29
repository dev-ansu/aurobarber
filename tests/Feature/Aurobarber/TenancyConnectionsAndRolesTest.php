<?php

use App\Filament\Resources\Roles\Pages\EditRole;
use App\Http\Middleware\ResolveTenantSchema;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\BarbershopClient;
use App\Models\CashMovement;
use App\Models\CommissionPayout;
use App\Models\FinancialType;
use App\Models\LandingLead;
use App\Models\Page;
use App\Models\Payable;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\Professional;
use App\Models\Role;
use App\Models\SaasRestoreTestRun;
use App\Models\SecurityEvent;
use App\Models\Service;
use App\Models\User;
use App\Models\UserTrustedDevice;
use App\Services\TenantService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

test('public models qualify public schema and tenant models stay unqualified on single pgsql connection', function () {
    $originalDefault = config('database.default');

    try {
        config(['database.default' => 'pgsql']);

        expect(config('database.connections.pgsql_public'))->toBeNull();

        $publicModels = [
            Barbershop::class => 'public.barbershops',
            User::class => 'public.users',
            Role::class => 'public.roles',
            Permission::class => 'public.permissions',
            SecurityEvent::class => 'public.security_events',
            UserTrustedDevice::class => 'public.user_trusted_devices',
            LandingLead::class => 'public.landing_leads',
            Page::class => 'public.pages',
            SaasRestoreTestRun::class => 'public.saas_restore_test_runs',
        ];

        foreach ($publicModels as $class => $expectedTable) {
            $model = new $class;
            expect($model->getConnectionName())->toBeNull($class)
                ->and($model->getTable())->toBe($expectedTable, $class);
        }

        $tenantModels = [
            Appointment::class => 'appointments',
            BarbershopClient::class => 'barbershop_clients',
            CashMovement::class => 'cash_movements',
            CommissionPayout::class => 'commission_payouts',
            FinancialType::class => 'financial_types',
            Payable::class => 'payables',
            Product::class => 'products',
            ProductSale::class => 'product_sales',
            Professional::class => 'professionals',
            Service::class => 'services',
        ];

        foreach ($tenantModels as $class => $expectedTable) {
            $model = new $class;
            expect($model->getConnectionName())->toBeNull($class)
                ->and($model->getTable())->toBe($expectedTable, $class);
        }

        $barbershop = new Barbershop;
        $user = new User;

        expect($barbershop->users()->getTable())->toBe('public.barbershop_user')
            ->and($user->barbershops()->getTable())->toBe('public.barbershop_user')
            ->and($barbershop->appointments()->getRelated()->getTable())->toBe('appointments')
            ->and($barbershop->professionals()->getRelated()->getTable())->toBe('professionals')
            ->and($barbershop->services()->getRelated()->getTable())->toBe('services')
            ->and($barbershop->products()->getRelated()->getTable())->toBe('products')
            ->and($barbershop->cashMovements()->getRelated()->getTable())->toBe('cash_movements')
            ->and($barbershop->payables()->getRelated()->getTable())->toBe('payables')
            ->and($barbershop->clients()->getRelated()->getTable())->toBe('barbershop_clients')
            ->and($user->professional()->getRelated()->getTable())->toBe('professionals');
    } finally {
        config(['database.default' => $originalDefault]);
    }
});

test('edit role ignores null description when extracting permissions and preserves description', function () {
    $barbershop = Barbershop::create([
        'name' => 'Barbearia Roles',
        'slug' => 'barbearia-roles',
    ]);
    Filament::setTenant($barbershop, isQuiet: true);

    $role = Role::create([
        'name' => 'barber',
        'guard_name' => 'web',
        'barbershop_id' => $barbershop->id,
    ]);

    $page = new class extends EditRole
    {
        public function callMutate(array $data): array
        {
            return $this->mutateFormDataBeforeSave($data);
        }
    };
    $page->record = $role;

    $mutated = $page->callMutate([
        'name' => 'barber',
        'guard_name' => 'web',
        'description' => null,
        'select_all' => false,
        'appointments' => ['view_any_appointment', null, ''],
    ]);

    expect($mutated)->toBe([
        'name' => 'barber',
        'guard_name' => 'web',
        'description' => null,
        'barbershop_id' => $barbershop->id,
    ])->and($page->permissions->values()->all())->toBe(['view_any_appointment']);
});

test('resolve tenant schema middleware restores public search_path on terminate', function () {
    $tenantService = Mockery::mock(TenantService::class);
    $tenantService->shouldReceive('switchToPublic')->once();

    $middleware = new ResolveTenantSchema($tenantService);
    $middleware->terminate(Request::create('/admin/test'), new Response('OK'));
});
