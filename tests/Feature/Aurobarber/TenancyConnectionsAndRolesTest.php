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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

uses(RefreshDatabase::class);

test('public models stay on pgsql_public and tenant models stay on pgsql across relationships', function () {
    $originalDefault = config('database.default');

    try {
        config(['database.default' => 'pgsql']);

        $publicModels = [
            new Barbershop,
            new User,
            new Role,
            new Permission,
            new SecurityEvent,
            new UserTrustedDevice,
            new LandingLead,
            new Page,
            new SaasRestoreTestRun,
        ];

        foreach ($publicModels as $model) {
            expect($model->getConnectionName())->toBe('pgsql_public', $model::class);
        }

        $tenantModels = [
            new Appointment,
            new BarbershopClient,
            new CashMovement,
            new CommissionPayout,
            new FinancialType,
            new Payable,
            new Product,
            new ProductSale,
            new Professional,
            new Service,
        ];

        foreach ($tenantModels as $model) {
            expect($model->getConnectionName())->toBe('pgsql', $model::class);
        }

        $barbershop = new Barbershop;
        $user = new User;

        expect($barbershop->appointments()->getRelated()->getConnectionName())->toBe('pgsql')
            ->and($barbershop->professionals()->getRelated()->getConnectionName())->toBe('pgsql')
            ->and($barbershop->services()->getRelated()->getConnectionName())->toBe('pgsql')
            ->and($barbershop->products()->getRelated()->getConnectionName())->toBe('pgsql')
            ->and($barbershop->cashMovements()->getRelated()->getConnectionName())->toBe('pgsql')
            ->and($barbershop->payables()->getRelated()->getConnectionName())->toBe('pgsql')
            ->and($barbershop->clients()->getRelated()->getConnectionName())->toBe('pgsql')
            ->and($user->professional()->getRelated()->getConnectionName())->toBe('pgsql')
            ->and($user->roles()->getRelated()->getConnectionName())->toBe('pgsql_public')
            ->and((new Role)->permissions()->getRelated()->getConnectionName())->toBe('pgsql_public');
    } finally {
        config(['database.default' => $originalDefault]);
    }
});

test('edit role ignores null description when extracting permissions and preserves description', function () {
    $page = new class extends EditRole
    {
        public function callMutate(array $data): array
        {
            return $this->mutateFormDataBeforeSave($data);
        }
    };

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
    ])->and($page->permissions->values()->all())->toBe(['view_any_appointment']);
});

test('resolve tenant schema middleware restores public search_path on terminate', function () {
    $tenantService = Mockery::mock(TenantService::class);
    $tenantService->shouldReceive('switchToPublic')->once();

    $middleware = new ResolveTenantSchema($tenantService);
    $middleware->terminate(Request::create('/admin/test'), new Response('OK'));
});
