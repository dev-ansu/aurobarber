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

        $isPanelPath = $request->is('painel') || $request->is('painel/*') || $request->is('admin') || $request->is('admin/*');
        $isLivewireRequest = $request->is('livewire*') || $request->hasHeader('X-Livewire');
        $refererPath = $request->headers->has('referer')
            ? (string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH)
            : '';
        $isLivewireFromPanel = $isLivewireRequest && preg_match('#^/(?:painel|admin)(?:/|$)#', $refererPath) === 1;

        // 1. Painel SaaS Master ou rotas globais (mantém resolução normal quando o master abre /painel/{id} ou /admin/{slug})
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

            // Redirecionamento 301 de URLs legadas /admin* no subdomínio para /painel/{id}* (ou /login)
            if ($request->is('admin') || $request->is('admin/*')) {
                $subPath = ltrim(substr($request->getPathInfo(), strlen('/admin')), '/');
                if ($subPath === 'login') {
                    return redirect()->to($tenantBarbershop->loginUrl(), 301);
                }

                // Remove prefixo redundante do slug ou id caso presente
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

            // Proteção estrita anti-IDOR: no subdomínio da unidade, /painel/{id} deve corresponder à unidade do host
            if ($request->segment(1) === 'painel' && filled($request->segment(2))) {
                $requestedSegment = (string) $request->segment(2);
                $reservedPanelSegments = ['login', 'logout', 'password-reset', 'sso', 'trocar-unidade', 'force-password-change', 'role-preview', 'new'];

                if (! in_array($requestedSegment, $reservedPanelSegments, true)) {
                    $resolvedFromAdminContext = true;

                    if (ctype_digit($requestedSegment) && (int) $requestedSegment !== (int) $tenantBarbershop->getKey()) {
                        $user = $request->user();
                        $otherUnit = Barbershop::query()
                            ->whereKey((int) $requestedSegment)
                            ->where('is_active', true)
                            ->first();

                        // Se o usuário autenticado tem acesso legítimo à outra unidade, encaminha via SSO seguro
                        if ($user && $otherUnit && method_exists($user, 'canAccessTenant') && $user->canAccessTenant($otherUnit)) {
                            $remainingPath = ltrim(substr($request->getPathInfo(), strlen('/painel/'.$requestedSegment)), '/');

                            return redirect()->route('tenant.sso.issue', [
                                'barbershopId' => $otherUnit->getKey(),
                                'path' => $remainingPath,
                            ]);
                        }

                        // Bloqueio anti-IDOR: não troca schema e não revela existência de outra unidade
                        abort(403, 'Acesso não autorizado para esta unidade.');
                    }

                    // Se acessou /painel/{slug} no subdomínio, faz 301 para /painel/{id}
                    if (! ctype_digit($requestedSegment) && $requestedSegment === $tenantBarbershop->slug) {
                        $remainingPath = ltrim(substr($request->getPathInfo(), strlen('/painel/'.$requestedSegment)), '/');
                        $query = $request->getQueryString();

                        return redirect()->to($tenantBarbershop->panelUrl($remainingPath).($query ? '?'.$query : ''), 301);
                    }
                }
            }
        } elseif ($this->tenantService->isUnknownTenantSubdomain($host)) {
            abort(404);
        }

        // 3. Resolução por Rota de Tenant do Filament (/painel/{id}/...) ou Rota Pública (/{slug}/...)
        if (! $tenantBarbershop) {
            $routeTenant = $request->route('tenant');
            $routeSlug = $request->route('slug');
            $routeIdentifier = $routeTenant ?? $routeSlug;

            $reservedPanelSegments = ['login', 'logout', 'password-reset', 'sso', 'trocar-unidade', 'force-password-change', 'role-preview', 'new'];

            // Fallback imediato via URI Path quando o middleware roda antes da resolução de rotas pelo kernel
            if (! $routeIdentifier) {
                if (
                    in_array($request->segment(1), ['painel', 'admin'], true)
                    && filled($request->segment(2))
                    && ! in_array($request->segment(2), $reservedPanelSegments, true)
                ) {
                    $routeIdentifier = $request->segment(2);
                    $resolvedFromAdminContext = true;
                } elseif (
                    filled($request->segment(1))
                    && ! str_starts_with((string) $request->segment(1), 'livewire')
                    && ! in_array($request->segment(1), ['painel', 'admin', 'login', 'saas', 'up', 'api', 'manifest.json', 'storage', 'build'], true)
                ) {
                    $routeIdentifier = $request->segment(1);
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

        // 3.2. Resolução via Referer em requisições Livewire (/painel/{id}/... ou /admin/{slug}/...) com autorização verificada
        if (! $tenantBarbershop && $refererPath !== '') {
            if (preg_match('#^/(?:painel|admin)/([^/?\#]+)#', $refererPath, $matches)) {
                $candidate = $this->findBarbershopByIdentifier($matches[1]);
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

        // Proteção anti-IDOR extra em contexto de painel no domínio central:
        // nunca troca para o schema de uma unidade que o usuário autenticado não pode acessar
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
