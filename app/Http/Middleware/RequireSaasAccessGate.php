<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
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
            return $next($request);
        }

        // Quando SAAS_GATE_PATH não está definido, permite desbloqueio via ?k=TOKEN na própria URL /saas
        $gatePath = trim((string) config('app.saas_gate_path', ''), '/');
        $provided = (string) $request->query('k', '');

        if ($gatePath === '' && $provided !== '' && hash_equals($token, $provided)) {
            $fingerprint = self::expectedFingerprint($token);
            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $fingerprint);
            }

            $ttl = max(5, (int) config('app.saas_gate_ttl_minutes', 480));

            return redirect($request->url())->withCookie(
                cookie(
                    self::COOKIE_NAME,
                    $fingerprint,
                    $ttl,
                    '/',
                    null,
                    $request->isSecure() || app()->isProduction(),
                    true,
                    false,
                    'lax',
                )
            );
        }

        abort(404);
    }
}
