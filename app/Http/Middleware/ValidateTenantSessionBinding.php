<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Barbershop;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ValidateTenantSessionBinding
{
    /**
     * Valida se a sessão autenticada pertence ao host de origem e se o usuário
     * tem autorização explícita para o tenant/schema ativo da requisição.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check() || ! $request->hasSession()) {
            return $next($request);
        }

        $user = Auth::user();
        $userId = Auth::id();

        if ($userId && Cache::has('force_logout_user_'.$userId)) {
            Log::warning("[SessionPurge] Usuário #{$userId} teve a sessão encerrada administrativamente.");

            return $this->invalidateAndRedirect($request, 'Sua sessão foi encerrada pelo administrador.');
        }

        $currentHost = strtolower(trim(explode(':', $request->getHost())[0]));
        $sessionHost = $request->session()->get('auth_session_host');

        if (empty($sessionHost)) {
            $request->session()->put([
                'auth_session_host' => $currentHost,
                'auth_session_user_id' => $userId,
            ]);
        } elseif ($sessionHost !== $currentHost) {
            Log::warning('Tentativa de acesso cruzado de sessão entre hosts bloqueada', [
                'user_id' => $userId,
                'session_origin_host' => $sessionHost,
                'attempted_host' => $currentHost,
                'ip' => $request->ip(),
            ]);

            return $this->invalidateAndRedirect($request, 'Sessão desconectada por segurança ao trocar de domínio.');
        }

        $currentTenant = app()->bound('current_tenant_barbershop')
            ? app('current_tenant_barbershop')
            : null;

        $isLivewireRequest = $request->is('livewire/*')
            || str_starts_with((string) $request->segment(1), 'livewire')
            || $request->hasHeader('X-Livewire');

        $firstSegment = (string) ($request->segment(1) ?? '');
        $isPanelRequest = ctype_digit($firstSegment)
            || $request->is('*/relatorios/*')
            || $request->is('painel/*')
            || $request->is('admin/*')
            || $isLivewireRequest;

        if (
            $currentTenant instanceof Barbershop
            && $isPanelRequest
            && method_exists($user, 'canAccessTenant')
            && ! $user->canAccessTenant($currentTenant)
        ) {
            Log::warning('Tentativa de acesso cruzado de sessão entre tenants bloqueada', [
                'user_id' => $userId,
                'attempted_barbershop_id' => $currentTenant->getKey(),
                'attempted_schema' => $currentTenant->schema_name,
                'ip' => $request->ip(),
            ]);

            return $this->invalidateAndRedirect($request, 'Sessão desconectada por segurança ao tentar acessar uma unidade não autorizada.');
        }

        return $next($request);
    }

    private function invalidateAndRedirect(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('warning', $message);
    }
}
