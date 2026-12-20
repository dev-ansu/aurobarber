<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

class RequireSaasAccessGate
{
    public const COOKIE_NAME = 'aurobarber_saas_gate';

    public const SESSION_KEY = 'aurobarber.saas_gate_verified_hash';

    public static function expectedFingerprint(string $token): string
    {
        return hash_hmac('sha256', 'saas-gate:'.$token, (string) config('app.key'));
    }

    public static function isGateEnabled(): bool
    {
        return trim((string) config('app.saas_gate_token', '')) !== '';
    }

    /**
     * Emite o cookie seguro host-only (HttpOnly, Secure em HTTPS/produção, SameSite=Lax)
     * com HMAC-SHA256 do token e TTL configurável (padrão 30 dias).
     */
    public static function makePassCookie(Request $request, ?string $token = null): ?Cookie
    {
        $resolvedToken = trim((string) ($token ?? config('app.saas_gate_token', '')));
        if ($resolvedToken === '') {
            return null;
        }

        $fingerprint = self::expectedFingerprint($resolvedToken);
        $ttl = max(5, (int) config('app.saas_gate_ttl_minutes', 43200));

        return cookie(
            self::COOKIE_NAME,
            $fingerprint,
            $ttl,
            '/',
            null,
            $request->isSecure() || app()->isProduction(),
            true,
            false,
            'lax',
        );
    }

    public static function hasValidPass(Request $request): bool
    {
        $token = trim((string) config('app.saas_gate_token', ''));
        if ($token === '') {
            return true;
        }

        $expected = self::expectedFingerprint($token);

        if ($request->hasSession()) {
            $sessionHash = (string) $request->session()->get(self::SESSION_KEY, '');
            if ($sessionHash !== '' && hash_equals($expected, $sessionHash)) {
                return true;
            }
        }

        $cookieHash = (string) $request->cookie(self::COOKIE_NAME, '');
        if ($cookieHash !== '' && hash_equals($expected, $cookieHash)) {
            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $expected);
            }

            return true;
        }

        return false;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = trim((string) config('app.saas_gate_token', ''));
        if ($token === '') {
            return $next($request);
        }

        if (self::hasValidPass($request)) {
            $response = $next($request);

            // Sliding expiration: renova o cookie seguro no navegador a cada uso válido
            $cookie = self::makePassCookie($request, $token);
            if ($cookie) {
                $response->headers->setCookie($cookie);
            }

            return $response;
        }

        // Quando SAAS_GATE_PATH não está definido, permite desbloqueio via ?k=TOKEN na própria URL /saas
        $gatePath = trim((string) config('app.saas_gate_path', ''), '/');
        $provided = (string) $request->query('k', '');

        if ($gatePath === '' && $provided !== '' && hash_equals($token, $provided)) {
            $fingerprint = self::expectedFingerprint($token);
            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $fingerprint);
            }

            $cookie = self::makePassCookie($request, $token);
            $response = redirect($request->url());

            return $cookie ? $response->withCookie($cookie) : $response;
        }

        abort(404);
    }
}
