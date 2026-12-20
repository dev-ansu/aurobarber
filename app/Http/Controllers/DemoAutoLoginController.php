<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DemoAutoLoginController extends Controller
{
    public function show(): View|RedirectResponse
    {
        abort_unless((bool) config('demo.enabled', true), 404);

        $barbershop = $this->resolveDemoBarbershop();
        if (! $barbershop) {
            return redirect('/')->with('warning', 'O ambiente de demonstração está temporariamente indisponível.');
        }

        return view('demo.enter', [
            'barbershop' => $barbershop,
            'resetIntervalHours' => (int) config('demo.reset_interval_hours', 3),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        abort_unless((bool) config('demo.enabled', true), 404);

        $profile = (string) $request->input('perfil', 'owner');

        return $this->authenticateDemoProfile($request, $profile);
    }

    public function signedLogin(Request $request): RedirectResponse
    {
        abort_unless((bool) config('demo.enabled', true), 404);

        $profile = (string) $request->query('perfil', 'owner');

        return $this->authenticateDemoProfile($request, $profile);
    }

    private function authenticateDemoProfile(Request $request, string $profile): RedirectResponse
    {
        $barbershop = $this->resolveDemoBarbershop();
        if (! $barbershop) {
            return redirect('/admin/login')->with('warning', 'Ambiente de demonstração indisponível no momento.');
        }

        $email = $profile === 'barber'
            ? (string) config('demo.barber_email', 'barbeiro@aurobarber.com.br')
            : (string) config('demo.owner_email', 'demo@aurobarber.com.br');

        $demoUser = User::query()
            ->whereRaw('LOWER(email) = ?', [strtolower(trim($email))])
            ->where('is_active', true)
            ->where('role', '!=', 'master_admin')
            ->first();

        if (! $demoUser || ! $demoUser->isDemoAccount() || ! $demoUser->canAccessTenant($barbershop)) {
            return redirect('/admin/login')->with('warning', 'Conta de demonstração ainda não provisionada.');
        }

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        Auth::guard('web')->login($demoUser, remember: false);
        $request->session()->regenerate();

        $currentHost = strtolower(trim(explode(':', $request->getHost())[0]));
        $request->session()->forget('url.intended');
        $request->session()->put([
            'auth_session_host' => $currentHost,
            'auth_session_user_id' => $demoUser->getKey(),
            'aurobarber.active_tenant_id' => $barbershop->getKey(),
        ]);

        return redirect()
            ->to(url('/admin/'.$barbershop->slug))
            ->with('google_tag_events', [[
                'event' => 'demo_entered',
                'demo_profile' => $profile === 'barber' ? 'barber' : 'owner',
            ]]);
    }

    private function resolveDemoBarbershop(): ?Barbershop
    {
        $slug = strtolower(trim((string) config('demo.slug', 'demo')));
        if ($slug === '') {
            return null;
        }

        return Barbershop::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();
    }
}
