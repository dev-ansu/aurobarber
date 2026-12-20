<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\Role;
use App\Services\RolePreviewService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $tempDir = storage_path('app/private/tmp');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0750, true);
        }
        $livewireTmp = storage_path('app/private/livewire-tmp');
        if (! is_dir($livewireTmp)) {
            @mkdir($livewireTmp, 0750, true);
        }

        putenv('TMP='.$tempDir);
        putenv('TEMP='.$tempDir);
        $_ENV['TMP'] = $tempDir;
        $_ENV['TEMP'] = $tempDir;
        $this->app->singleton(RolePreviewService::class);
    }

    public function boot(): void
    {
        Route::pattern('tenant', '[0-9]+');
        Blade::anonymousComponentPath(resource_path('views'), '');

        Gate::before(function ($user, string $ability, array $arguments = []): ?bool {
            $tenant = filament()->getTenant();
            $previewService = app(RolePreviewService::class);
            $previewRole = $tenant instanceof Barbershop
                ? $previewService->activeRole($user, $tenant)
                : null;

            if ($previewRole instanceof Role) {
                $subject = $arguments[0] ?? null;

                // Se for uma checagem de permissão Spatie/Shield (sem model como argumento ou com ':'), avalia estritamente no cargo em preview
                if ($arguments === [] || str_contains($ability, ':')) {
                    if ($previewRole->name === 'barber' && $subject instanceof Appointment) {
                        return true;
                    }

                    return $previewService->hasPermission($previewRole, $ability);
                }

                // Se for uma ação de Policy (viewAny, create, update, delete com Model), delega para a Policy que checará a permissão no passo acima
                return null;
            }

            if ($user->role === 'master_admin') {
                return true;
            }

            // Delega decisões sobre Role para RolePolicy (isolamento por barbershop_id e cargos protegidos)
            $subject = $arguments[0] ?? null;
            if ($subject instanceof Role || $subject === Role::class || str_ends_with($ability, ':Role')) {
                return null;
            }

            if ($user->role === 'owner' && $tenant instanceof Barbershop) {
                return $user->canAccessTenant($tenant);
            }

            // Garante que barbeiros com visão restrita acessem apenas sua própria Agenda, Comissões e atendimentos
            if (method_exists($user, 'isRestrictedBarber') && $user->isRestrictedBarber()) {
                $barberAllowedAbilities = [
                    'ViewAny:Appointment',
                    'View:Appointment',
                    'Create:Appointment',
                    'Update:Appointment',
                    'View:DailySchedule',
                    'View:CommissionsPage',
                ];
                if (in_array($ability, $barberAllowedAbilities, true)) {
                    if ($subject instanceof Appointment) {
                        $tenantId = $tenant instanceof Barbershop ? (int) $tenant->getKey() : (int) ($user->barbershop_id ?? 0);
                        $proId = $user->resolveProfessionalId($tenantId ?: null);

                        return $tenantId > 0
                            && (int) $subject->barbershop_id === $tenantId
                            && $proId !== null
                            && (int) $subject->professional_id === (int) $proId;
                    }

                    return true;
                }
            }

            return null;
        });

        Request::macro('hasValidSignature', function ($absolute = true, $ignoreQuery = []) {
            /** @var Request $this */
            return app('url')->hasValidSignature($this, $absolute, $ignoreQuery)
                || app('url')->hasValidRelativeSignature($this, $ignoreQuery);
        });

        if (request()->isSecure()) {
            URL::forceScheme('https');
        }

        DatePicker::configureUsing(function (DatePicker $datePicker): void {
            $datePicker->native(true);
        });

        DateTimePicker::configureUsing(function (DateTimePicker $dateTimePicker): void {
            $dateTimePicker->native(true);
        });

        Password::defaults(function () {
            return Password::min(8)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->symbols();
        });

        RateLimiter::for('booking-submission', function (Request $request) {
            return Limit::perMinutes(10, 5)->by($request->ip())->response(function () {
                return response()->json([
                    'success' => false,
                    'message' => 'Muitas tentativas de agendamento em curto período. Por favor, aguarde alguns minutos e tente novamente.',
                ], 429);
            });
        });

        RateLimiter::for('booking-slots', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip())->response(function () {
                return response()->json([
                    'slots' => [],
                    'message' => 'Limite temporário de consultas de horários atingido. Aguarde alguns instantes.',
                ], 429);
            });
        });

        RateLimiter::for('public-rating', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('client-portal', function (Request $request) {
            return Limit::perMinutes(10, 10)->by($request->ip());
        });

        RateLimiter::for('saas-gate', function (Request $request) {
            return Limit::perMinutes(5, 10)->by($request->ip());
        });

        RateLimiter::for('landing-leads', function (Request $request) {
            return Limit::perMinutes(10, 5)->by($request->ip())->response(function () {
                return response()->json([
                    'success' => false,
                    'message' => 'Muitas tentativas em curto período. Por favor, aguarde alguns minutos antes de solicitar novamente.',
                ], 429);
            });
        });

        RateLimiter::for('trial-signup', function (Request $request) {
            return Limit::perMinutes(15, 5)->by($request->ip());
        });
    }
}
