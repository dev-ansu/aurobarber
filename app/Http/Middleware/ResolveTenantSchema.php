<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Barbershop;
use App\Services\TenantService;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantSchema
{
    public function __construct(
        protected TenantService $tenantService
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower(trim(explode(':', $request->getHost())[0]));

        // Garante que a resolução do cadastro da barbearia sempre consulte o schema public
        $this->tenantService->switchToPublic();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        app()->instance('tenant_resolved_from_host', false);

        $firstSegment = (string) ($request->segment(1) ?? '');
        $saasGatePath = trim((string) config('app.saas_gate_path', ''), '/');
        $isSaasGateNumericPort = ctype_digit($firstSegment)
            && (strlen($firstSegment) >= 4 || ($saasGatePath !== '' && $firstSegment === $saasGatePath));

        $isNumericTenantPath = ctype_digit($firstSegment) && ! $isSaasGateNumericPort;
        $isLegacyPanelPath = $request->is('painel') || $request->is('painel/*') || $request->is('admin') || $request->is('admin/*');
        $isPanelPath = $isNumericTenantPath || $isLegacyPanelPath;

        $isLivewireRequest = $request->is('livewire*') || $request->hasHeader('X-Livewire');
        $refererPath = $request->headers->has('referer')
            ? (string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH)
            : '';
        $isLivewireFromPanel = $isLivewireRequest && (
            preg_match('#^/[0-9]+(?:/|$)#', $refererPath) === 1
            || preg_match('#^/(?:painel|admin)(?:/|$)#', $refererPath) === 1
        );

        // 1. Painel SaaS Master ou rotas globais (mantém resolução normal quando o master abre /{id}, /painel/* ou /admin/*)
        if ($request->is('saas*') || ($this->tenantService->isSaasPanelHost($host) && ! $isPanelPath && ! $isLivewireFromPanel)) {
            return $next($request);
        }

        // 2. Resolução por Subdomínio ou Domínio Próprio (ex: marinho.aurobarber.com.br)
        $tenantBarbershop = $this->tenantService->resolveTenantFromHost($host);
        $resolvedFromHost = $tenantBarbershop instanceof Barbershop;
        $resolvedFromAdminContext = false;

        if ($resolvedFromHost) {
            if (! (bool) $tenantBarbershop->is_active) {
                abort(404);
            }

            app()->instance('tenant_resolved_from_host', true);

            // Redirecionamento 301 de URLs legadas /admin* e /painel* no subdomínio para /{id}* (ou /login)
            if ($isLegacyPanelPath) {
                $prefix = $request->is('admin') || $request->is('admin/*') ? '/admin' : '/painel';
                $subPath = ltrim(substr($request->getPathInfo(), strlen($prefix)), '/');
                if ($subPath === 'login') {
                    return redirect()->to($tenantBarbershop->loginUrl(), 301);
                }

                if ($subPath === $tenantBarbershop->slug || $subPath === (string) $tenantBarbershop->getKey()) {
                    $subPath = '';
                } elseif (str_starts_with($subPath, $tenantBarbershop->slug.'/')) {
                    $subPath = substr($subPath, strlen($tenantBarbershop->slug) + 1);
                } elseif (str_starts_with($subPath, $tenantBarbershop->getKey().'/')) {
                    $subPath = substr($subPath, strlen((string) $tenantBarbershop->getKey()) + 1);
                }

                $query = $request->getQueryString();

                return redirect()->to($tenantBarbershop->panelUrl($subPath).($query ? '?'.$query : ''), 301);
            }

            // Proteção estrita anti-IDOR: no subdomínio da unidade, /{id} deve corresponder à unidade do host
            if ($isNumericTenantPath) {
                $resolvedFromAdminContext = true;

                if ((int) $firstSegment !== (int) $tenantBarbershop->getKey()) {
                    $user = $request->user();
                    $otherUnit = Barbershop::query()
                        ->whereKey((int) $firstSegment)
                        ->where('is_active', true)
                        ->first();

                    // Se o usuário autenticado tem acesso legítimo à outra unidade, encaminha via SSO seguro
                    if ($user && $otherUnit && method_exists($user, 'canAccessTenant') && $user->canAccessTenant($otherUnit)) {
                        $remainingPath = ltrim(substr($request->getPathInfo(), strlen('/'.$firstSegment)), '/');

                        return redirect()->route('tenant.sso.issue', [
                            'barbershopId' => $otherUnit->getKey(),
                            'path' => $remainingPath,
                        ]);
                    }

                    // Bloqueio anti-IDOR: não troca schema e não revela existência de outra unidade
                    abort(403, 'Acesso não autorizado para esta unidade.');
                }
            }
        } elseif ($this->tenantService->isUnknownTenantSubdomain($host)) {
            abort(404);
        }

        // 3. Resolução por Rota de Tenant do Filament (/{id}/...) ou Rota Pública (/{slug}/...)
        if (! $tenantBarbershop) {
            $routeTenant = $request->route('tenant');
            $routeSlug = $request->route('slug');
            $routeIdentifier = $routeTenant ?? $routeSlug;

            $reservedRootSegments = [
                'painel', 'admin', 'login', 'logout', 'password-reset', 'new', 'sso', 'trocar-unidade',
                'force-password-change', 'role-preview', 'saas', 'up', 'api', 'manifest.json', 'storage', 'build',
            ];

            if (! $routeIdentifier) {
                if ($isNumericTenantPath) {
                    $routeIdentifier = $firstSegment;
                    $resolvedFromAdminContext = true;
                } elseif (
                    in_array($firstSegment, ['painel', 'admin'], true)
                    && filled($request->segment(2))
                    && ! in_array($request->segment(2), $reservedRootSegments, true)
                ) {
                    $routeIdentifier = $request->segment(2);
                    $resolvedFromAdminContext = true;
                } elseif (
                    filled($firstSegment)
                    && ! $isSaasGateNumericPort
                    && ! str_starts_with($firstSegment, 'livewire')
                    && ! in_array($firstSegment, $reservedRootSegments, true)
                ) {
                    $routeIdentifier = $firstSegment;
                }
            }

            if ($routeIdentifier instanceof Barbershop) {
                $tenantBarbershop = $routeIdentifier;
                $resolvedFromAdminContext = $resolvedFromAdminContext || $routeTenant !== null;
            } elseif (is_string($routeIdentifier) && $routeIdentifier !== '') {
                $tenantBarbershop = $this->findBarbershopByIdentifier($routeIdentifier);
                $resolvedFromAdminContext = $resolvedFromAdminContext || $routeTenant !== null;
            }
        }

        // 3.1. Resolução via contexto do Filament (ex: requisições Livewire /livewire/update com persistent middleware)
        if (! $tenantBarbershop && function_exists('filament') && filament()->getTenant() instanceof Barbershop) {
            $tenantBarbershop = filament()->getTenant();
            $resolvedFromAdminContext = true;
        }

        // 3.2. Resolução via Referer em requisições Livewire (/{id}/... ou /painel/{id}/... ou /admin/{slug}/...)
        if (! $tenantBarbershop && $refererPath !== '') {
            $refererIdentifier = null;
            if (preg_match('#^/([0-9]+)(?:/|$)#', $refererPath, $matches)) {
                $refererIdentifier = $matches[1];
            } elseif (preg_match('#^/(?:painel|admin)/([^/?\#]+)#', $refererPath, $matches)) {
                $refererIdentifier = $matches[1];
            }

            if ($refererIdentifier !== null) {
                $candidate = $this->findBarbershopByIdentifier($refererIdentifier);
                $user = $request->user();

                if ($candidate && $user && (! method_exists($user, 'canAccessTenant') || $user->canAccessTenant($candidate))) {
                    $tenantBarbershop = $candidate;
                    $resolvedFromAdminContext = true;
                }
            }
        }

        // 3.3. Fallback via sessão autenticada (blindagem para requisições Livewire sem Referer)
        if (! $tenantBarbershop && $request->hasSession()) {
            $sessionTenantId = $request->session()->get('aurobarber.active_tenant_id');
            if ($sessionTenantId) {
                $candidate = Barbershop::query()->find($sessionTenantId);
                $user = $request->user();

                if ($candidate && (! $user || ! method_exists($user, 'canAccessTenant') || $user->canAccessTenant($candidate))) {
                    $tenantBarbershop = $candidate;
                    $resolvedFromAdminContext = true;
                }
            }
        }

        // Proteção anti-IDOR extra em contexto de painel no domínio central
        if ($tenantBarbershop && $resolvedFromAdminContext) {
            $user = $request->user();
            if ($user && method_exists($user, 'canAccessTenant') && ! $user->canAccessTenant($tenantBarbershop)) {
                abort(403, 'Acesso não autorizado para esta unidade.');
            }
        }

        // Persiste o tenant ativo na sessão apenas em contexto do painel administrativo e se o usuário puder acessá-lo
        if ($tenantBarbershop && $resolvedFromAdminContext && $request->hasSession()) {
            $user = $request->user();
            if (! $user || ! method_exists($user, 'canAccessTenant') || $user->canAccessTenant($tenantBarbershop)) {
                $request->session()->put('aurobarber.active_tenant_id', $tenantBarbershop->getKey());
            }
        }

        // 4. Se o tenant foi identificado, aplica o team de permissões e o schema PostgreSQL dedicado
        if ($tenantBarbershop) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($tenantBarbershop->getKey());
            app()->instance('current_tenant_barbershop', $tenantBarbershop);

            if (! empty($tenantBarbershop->schema_name)) {
                $this->tenantService->switchToTenant($tenantBarbershop->schema_name);
            } else {
                $this->tenantService->switchToPublic();
            }
        } else {
            // Modo global/public
            app(PermissionRegistrar::class)->setPermissionsTeamId(0);
            $this->tenantService->switchToPublic();
        }

        return $next($request);
    }

    /**
     * Garante que o search_path do PostgreSQL seja restaurado para o schema public
     * ao término de cada ciclo de requisição HTTP.
     */
    public function terminate(Request $request, Response $response): void
    {
        $this->tenantService->switchToPublic();
        app(PermissionRegistrar::class)->setPermissionsTeamId(0);
    }

    private function findBarbershopByIdentifier(string $identifier): ?Barbershop
    {
        if (ctype_digit($identifier)) {
            return Barbershop::query()->whereKey((int) $identifier)->first();
        }

        return Barbershop::query()
            ->where('slug', $identifier)
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->first();
    }
}
