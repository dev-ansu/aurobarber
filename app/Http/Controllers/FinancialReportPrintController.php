<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Models\User;
use App\Services\MonthlyDreService;
use App\Services\ReceivedPaymentsService;
use App\Services\TenantService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\Permission\PermissionRegistrar;

class FinancialReportPrintController extends Controller
{
    public function receivedPayments(
        Request $request,
        string $slug,
        TenantService $tenantService,
        ReceivedPaymentsService $receivedPaymentsService,
    ): Response {
        $barbershop = $this->authorizeTenantAccess($request, $slug);

        $start = $this->parseDateOrDefault((string) $request->query('start_date', ''), today()->startOfMonth());
        $end = $this->parseDateOrDefault((string) $request->query('end_date', ''), today()->endOfMonth());
        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        $origin = (string) $request->query('origin', 'all');
        $method = (string) $request->query('method', 'all');
        $professionalId = $request->filled('professional_id') ? (int) $request->query('professional_id') : null;

        try {
            if (! empty($barbershop->schema_name)) {
                $tenantService->switchToTenant($barbershop->schema_name);
            }

            $report = $receivedPaymentsService->generate(
                barbershopId: (int) $barbershop->id,
                startDate: $start,
                endDate: $end,
                origin: $origin,
                paymentMethod: $method,
                professionalId: $professionalId ?: null,
            );
        } finally {
            if (! empty($barbershop->schema_name)) {
                $tenantService->switchToPublic();
            }
        }

        return response()
            ->view('reports.received-payments-print', [
                'barbershop' => $barbershop,
                'report' => $report,
                'originFilter' => $origin,
                'methodFilter' => $method,
                'generatedAt' => now()->format('d/m/Y H:i'),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('Pragma', 'no-cache');
    }

    public function monthlyDre(
        Request $request,
        string $slug,
        TenantService $tenantService,
        MonthlyDreService $monthlyDreService,
    ): Response {
        $barbershop = $this->authorizeTenantAccess($request, $slug);

        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        $date = preg_match('/^\d{4}-\d{2}$/', $monthParam)
            ? Carbon::createFromFormat('Y-m-d', "{$monthParam}-01")->startOfMonth()
            : now()->startOfMonth();

        try {
            if (! empty($barbershop->schema_name)) {
                $tenantService->switchToTenant($barbershop->schema_name);
            }

            $dre = $monthlyDreService->generate(
                barbershopId: (int) $barbershop->id,
                year: (int) $date->year,
                month: (int) $date->month,
            );
        } finally {
            if (! empty($barbershop->schema_name)) {
                $tenantService->switchToPublic();
            }
        }

        return response()
            ->view('reports.monthly-dre-print', [
                'barbershop' => $barbershop,
                'dre' => $dre,
                'generatedAt' => now()->format('d/m/Y H:i'),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('Pragma', 'no-cache');
    }

    private function authorizeTenantAccess(Request $request, string $slug): Barbershop
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active !== false, 403);
        abort_if((bool) $user->must_change_password, 403);

        $barbershop = Barbershop::query()
            ->where('slug', $slug)
            ->firstOrFail();

        abort_unless($user->canAccessTenant($barbershop), 403);

        if ($user->role !== 'master_admin') {
            abort_unless($barbershop->is_active && $barbershop->isLicenseActive(), 403);
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId($barbershop->getKey());
        abort_if($user->isRestrictedBarber(), 403);

        return $barbershop;
    }

    private function parseDateOrDefault(string $value, Carbon $fallback): Carbon
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        }

        return $fallback->copy()->startOfDay();
    }
}
