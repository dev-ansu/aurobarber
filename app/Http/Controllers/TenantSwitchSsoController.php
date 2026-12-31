<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\TenantService;
use App\Services\TenantSsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TenantSwitchSsoController extends Controller
{
    /**
     * Emite um token SSO de uso único (30s) para o usuário autenticado abrir o painel de outra unidade
     * (ex.: Master -> Barbearia ou Dono multi-unidades trocando de filial).
     */
    public function issue(Request $request, int $barbershopId, TenantSsoService $ssoService, TenantService $tenantService): RedirectResponse
    {
        $tenantService->switchToPublic();

        $user = $request->user();
        if (! $user instanceof User || ! $user->is_active) {
            return redirect('/login');
        }

        $target = Barbershop::query()->whereKey($barbershopId)->where('is_active', true)->first();
        if (! $target || ! $user->canAccessTenant($target)) {
            abort(403, 'Você não tem permissão para acessar esta unidade.');
        }

        $subPath = ltrim((string) preg_replace('/[\r\n]/', '', (string) $request->query('path', '')), '/');
        if (str_contains($subPath, '..')) {
            $subPath = '';
        }

        // Se o painel destino estiver no mesmo host atual, redireciona diretamente sem SSO
        $targetHost = strtolower((string) parse_url($target->panelUrl($subPath), PHP_URL_HOST));
        $currentHost = strtolower(trim(explode(':', $request->getHost())[0]));
        if ($targetHost === '' || $targetHost === $currentHost) {
            return redirect()->to($target->panelUrl($subPath));
        }

        return redirect()->away($ssoService->createSignedUrl($user, $target, $subPath));
    }

    /**
     * Consome o link assinado de uso único no subdomínio da unidade alvo e cria a sessão isolada nesse host.
     */
    public function consume(Request $request, string $token, TenantSsoService $ssoService, TenantService $tenantService): RedirectResponse
    {
        if (! $request->hasValidRelativeSignature()) {
            $this->logSsoSecurityEvent($request, 'sso_invalid_signature');
            abort(403, 'Link de acesso expirado ou inválido.');
        }

        $payload = $ssoService->consumeToken($token);
        if (! $payload) {
            $this->logSsoSecurityEvent($request, 'sso_token_replayed_or_expired');
            abort(403, 'Link de acesso já utilizado ou expirado.');
        }

        $tenantService->switchToPublic();

        $user = User::query()->find((int) ($payload['user_id'] ?? 0));
        $target = Barbershop::query()
            ->whereKey((int) ($payload['barbershop_id'] ?? 0))
            ->where('is_active', true)
            ->first();

        if (! $user || ! $user->is_active || ! $target || ! $user->canAccessTenant($target)) {
            $this->logSsoSecurityEvent($request, 'sso_unauthorized_target', $user?->id, $target?->id);
            abort(403, 'Acesso não autorizado para esta unidade.');
        }

        // Proteção anti-IDOR / anti-troca de host: se o host atual for subdomínio de uma barbearia, precisa bater com o alvo
        $currentHost = strtolower(trim(explode(':', $request->getHost())[0]));
        $hostTenant = $tenantService->resolveTenantFromHost($currentHost);
        if ($hostTenant instanceof Barbershop && $hostTenant->getKey() !== $target->getKey()) {
            $this->logSsoSecurityEvent($request, 'sso_host_mismatch', $user->id, $target->id);
            abort(403, 'Domínio incompatível com a unidade de destino.');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put([
            'auth_session_host' => $currentHost,
            'auth_session_user_id' => $user->getKey(),
            'aurobarber.active_tenant_id' => $target->getKey(),
        ]);
        $request->session()->forget('url.intended');

        return redirect()->to($target->panelUrl((string) ($payload['path'] ?? '')));
    }

    private function logSsoSecurityEvent(Request $request, string $eventType, ?int $userId = null, ?int $barbershopId = null): void
    {
        try {
            SecurityEvent::query()->create([
                'user_id' => $userId,
                'barbershop_id' => $barbershopId,
                'event_type' => $eventType,
                'severity' => 'high',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'metadata' => [
                    'host' => $request->getHost(),
                    'path' => $request->path(),
                ],
            ]);
        } catch (\Throwable) {
            // Não impede o bloqueio HTTP 403 se o log falhar
        }
    }
}
