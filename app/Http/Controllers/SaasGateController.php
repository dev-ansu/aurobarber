<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\RequireSaasAccessGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class SaasGateController extends Controller
{
    public function enterByPort(Request $request, string $gatePort): RedirectResponse
    {
        $configured = trim((string) config('app.saas_gate_path', ''), '/');
        if ($configured === '' || ! hash_equals($configured, trim($gatePort, '/'))) {
            abort(404);
        }

        return $this($request);
    }

    public function __invoke(Request $request): RedirectResponse
    {
        if (! config('app.saas_enabled')) {
            abort(404);
        }

        // Quando SAAS_PANEL_DOMAIN está definido (ex: master.aurobarber.com.br), restringe o gate ao domínio dedicado
        $saasPanelDomain = strtolower(trim((string) config('app.saas_panel_domain', '')));
        $currentHost = strtolower(trim(explode(':', $request->getHost())[0]));
        if ($saasPanelDomain !== '' && $currentHost !== $saasPanelDomain) {
            abort(404);
        }

        $token = trim((string) config('app.saas_gate_token', ''));
        if ($token === '') {
            abort(404);
        }

        $rateKey = 'saas-gate:'.$request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            abort(404);
        }

        $provided = (string) $request->query('k', '');
        if ($provided === '' || ! hash_equals($token, $provided)) {
            RateLimiter::hit($rateKey, 300);
            abort(404);
        }

        RateLimiter::clear($rateKey);

        $fingerprint = RequireSaasAccessGate::expectedFingerprint($token);
        if ($request->hasSession()) {
            $request->session()->put(RequireSaasAccessGate::SESSION_KEY, $fingerprint);
        }

        $cookie = RequireSaasAccessGate::makePassCookie($request, $token);
        $targetPath = $saasPanelDomain !== '' ? '/' : '/saas';
        $response = redirect($targetPath);

        return $cookie ? $response->withCookie($cookie) : $response;
    }
}
