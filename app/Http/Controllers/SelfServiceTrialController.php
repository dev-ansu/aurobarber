<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Rules\Turnstile;
use App\Services\TrialProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SelfServiceTrialController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            $tenant = $user->barbershops()->first() ?? $user->barbershop;
            if ($tenant) {
                return redirect()->to("/admin/{$tenant->slug}");
            }
        }

        return view('public.trial-signup', [
            'trialDays' => max(1, (int) config('services.saas_master.trial_days', 14)),
            'turnstileSiteKey' => config('services.turnstile.site_key'),
        ]);
    }

    public function store(Request $request, TrialProvisioningService $provisioning): RedirectResponse
    {
        $validated = $request->validate([
            'barbershop_name' => ['required', 'string', 'min:2', 'max:120'],
            'owner_name' => ['required', 'string', 'min:2', 'max:120'],
            'owner_email' => ['required', 'string', 'email:rfc', 'max:150', 'unique:users,email'],
            'whatsapp' => ['required', 'string', 'min:10', 'max:25'],
            'city' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'accept_terms' => ['accepted'],
            'website_url' => ['nullable', 'string', 'max:0'], // Honeypot
            'cf-turnstile-response' => [
                config('services.turnstile.site_key') ? 'required' : 'nullable',
                new Turnstile('trial_signup'),
            ],
        ], [
            'barbershop_name.required' => 'Informe o nome da sua barbearia.',
            'owner_name.required' => 'Informe seu nome.',
            'owner_email.required' => 'Informe seu e-mail de acesso.',
            'owner_email.email' => 'Informe um e-mail válido.',
            'owner_email.unique' => 'Este e-mail já está cadastrado. Faça login no painel administrativo.',
            'whatsapp.required' => 'Informe o WhatsApp da barbearia com DDD.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'accept_terms.accepted' => 'Você precisa aceitar os Termos de Uso e a Política de Privacidade.',
            'cf-turnstile-response.required' => 'Conclua a verificação de segurança.',
        ]);

        ['user' => $owner, 'barbershop' => $barbershop] = $provisioning->provision([
            'barbershop_name' => $validated['barbershop_name'],
            'owner_name' => $validated['owner_name'],
            'owner_email' => $validated['owner_email'],
            'whatsapp' => $validated['whatsapp'],
            'city' => $validated['city'] ?? null,
            'password' => $validated['password'],
        ]);

        Auth::login($owner);
        $request->session()->regenerate();

        return redirect()->to("/admin/{$barbershop->slug}/primeiros-passos");
    }
}
