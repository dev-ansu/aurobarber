<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use RuntimeException;

class TenantSsoService
{
    public const CACHE_PREFIX = 'aurobarber:tenant-sso:';

    public const TTL_SECONDS = 30;

    /**
     * Emite uma URL assinada de uso único (30s) para autenticar o usuário no subdomínio da unidade alvo.
     * Valida autorização server-side antes de emitir o token.
     */
    public function createSignedUrl(User $user, Barbershop $target, string $path = ''): string
    {
        if (! $user->is_active || ! $target->is_active || ! $user->canAccessTenant($target)) {
            throw new RuntimeException('Usuário não autorizado a acessar esta unidade.');
        }

        $safePath = ltrim((string) preg_replace('/[\r\n]/', '', $path), '/');
        if (str_contains($safePath, '..')) {
            $safePath = '';
        }

        $token = bin2hex(random_bytes(32));

        Cache::put(
            self::CACHE_PREFIX.$token,
            [
                'user_id' => $user->getKey(),
                'barbershop_id' => $target->getKey(),
                'path' => $safePath,
            ],
            now()->addSeconds(self::TTL_SECONDS),
        );

        $relativeSigned = URL::temporarySignedRoute(
            'tenant.sso.consume',
            now()->addSeconds(self::TTL_SECONDS),
            ['token' => $token],
            absolute: false,
        );

        $origin = $this->resolveTargetOrigin($target);

        return rtrim($origin, '/').$relativeSigned;
    }

    /**
     * Consome atomicamente o token (uso único) e retorna o payload se válido.
     *
     * @return array{user_id: int, barbershop_id: int, path: string}|null
     */
    public function consumeToken(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $payload = Cache::pull(self::CACHE_PREFIX.$token);

        return is_array($payload) ? $payload : null;
    }

    private function resolveTargetOrigin(Barbershop $target): string
    {
        $scheme = parse_url((string) config('app.url', 'https://aurobarber.com.br'), PHP_URL_SCHEME) ?: 'https';

        if (! empty($target->custom_domain)) {
            return $scheme.'://'.strtolower(trim((string) $target->custom_domain));
        }

        $rootDomain = strtolower(trim((string) config('app.saas_domain', 'aurobarber.com.br')));
        if (config('app.tenant_subdomains_enabled') && $rootDomain !== '' && ! empty($target->slug)) {
            return $scheme.'://'.$target->slug.'.'.$rootDomain;
        }

        return rtrim((string) url('/'), '/');
    }
}
