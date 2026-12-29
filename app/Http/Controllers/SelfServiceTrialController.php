<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\TrialVerificationCodeMail;
use App\Models\SaasPlan;
use App\Models\User;
use App\Rules\Turnstile;
use App\Rules\ValidBrazilianWhatsApp;
use App\Rules\ValidBusinessEmail;
use App\Services\EvolutionApiService;
use App\Services\SaasMasterAlertService;
use App\Services\TrialProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class SelfServiceTrialController extends Controller
{
    private const SESSION_KEY = 'trial_signup_verify_token';

    private const OTP_TTL_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    public function show(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            $tenant = $user->barbershops()->first() ?? $user->barbershop;
            if ($tenant) {
                return redirect()->to($tenant->panelUrl());
            }
        }

        $planId = $request->filled('plan')
            ? $request->integer('plan')
            : (int) $request->session()->getOldInput('saas_plan_id', 0);

        $selectedPlan = $planId > 0
            ? SaasPlan::query()->where('is_active', true)->find($planId)
            : null;

        return view('public.trial-signup', [
            'trialDays' => max(1, (int) config('services.saas_master.trial_days', 14)),
            'turnstileSiteKey' => config('services.turnstile.site_key'),
            'selectedPlan' => $selectedPlan,
        ]);
    }

    public function store(Request $request, EvolutionApiService $evolution): RedirectResponse
    {
        $validated = $request->validate([
            'barbershop_name' => ['required', 'string', 'min:2', 'max:120'],
            'owner_name' => ['required', 'string', 'min:2', 'max:120'],
            'owner_email' => ['required', 'string', 'email:rfc', 'max:150', 'unique:users,email', new ValidBusinessEmail],
            'whatsapp' => ['required', 'string', 'min:10', 'max:25', new ValidBrazilianWhatsApp],
            'city' => ['nullable', 'string', 'max:100'],
            'saas_plan_id' => ['nullable', 'integer'],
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

        $selectedPlanId = ! empty($validated['saas_plan_id'])
            ? SaasPlan::query()->where('is_active', true)->whereKey((int) $validated['saas_plan_id'])->value('id')
            : null;

        $code = (string) random_int(100000, 999999);
        $token = Str::random(48);

        $pendingData = [
            'barbershop_name' => trim($validated['barbershop_name']),
            'owner_name' => trim($validated['owner_name']),
            'owner_email' => strtolower(trim($validated['owner_email'])),
            'whatsapp' => trim($validated['whatsapp']),
            'city' => filled($validated['city'] ?? null) ? trim((string) $validated['city']) : null,
            'saas_plan_id' => $selectedPlanId ? (int) $selectedPlanId : null,
            'password_hash' => Hash::make($validated['password']),
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'last_sent_at' => now()->timestamp,
            'channels' => [],
        ];

        $channels = $this->deliverVerificationCode($pendingData, $code, $evolution);
        $pendingData['channels'] = $channels;

        Cache::put($this->cacheKey($token), $pendingData, now()->addMinutes(self::OTP_TTL_MINUTES));
        $request->session()->put(self::SESSION_KEY, $token);

        return redirect()
            ->route('trial.verify.show')
            ->with('status', 'Enviamos um código de 6 dígitos para confirmar seus dados.')
            ->with('google_tag_events', [[
                'event' => 'trial_signup_started',
                'method' => 'self_service',
            ]]);
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $token = (string) $request->session()->get(self::SESSION_KEY, '');
        $pending = $token !== '' ? Cache::get($this->cacheKey($token)) : null;

        if (! is_array($pending)) {
            return redirect()
                ->route('trial.signup.show')
                ->withErrors(['owner_email' => 'Sua sessão de verificação expirou. Preencha o formulário novamente.']);
        }

        return view('public.trial-verify', [
            'maskedEmail' => $this->maskEmail((string) $pending['owner_email']),
            'maskedWhatsApp' => $this->maskPhone((string) $pending['whatsapp']),
            'barbershopName' => (string) $pending['barbershop_name'],
            'channels' => (array) ($pending['channels'] ?? ['email']),
            'expiresInMinutes' => self::OTP_TTL_MINUTES,
        ]);
    }

    public function verify(Request $request, TrialProvisioningService $provisioning): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Digite o código de 6 dígitos.',
            'code.digits' => 'O código deve ter exatamente 6 números.',
        ]);

        $token = (string) $request->session()->get(self::SESSION_KEY, '');
        $pending = $token !== '' ? Cache::get($this->cacheKey($token)) : null;

        if (! is_array($pending)) {
            return redirect()
                ->route('trial.signup.show')
                ->withErrors(['owner_email' => 'Código expirado. Solicite um novo cadastro.']);
        }

        $submittedCode = trim((string) $request->input('code'));
        if (! Hash::check($submittedCode, (string) $pending['code_hash'])) {
            $pending['attempts'] = ((int) ($pending['attempts'] ?? 0)) + 1;

            if ($pending['attempts'] >= self::MAX_ATTEMPTS) {
                Cache::forget($this->cacheKey($token));
                $request->session()->forget(self::SESSION_KEY);

                return redirect()
                    ->route('trial.signup.show')
                    ->withErrors(['owner_email' => 'Muitas tentativas inválidas. Preencha o formulário novamente para receber um novo código.']);
            }

            Cache::put($this->cacheKey($token), $pending, now()->addMinutes(self::OTP_TTL_MINUTES));

            $remaining = self::MAX_ATTEMPTS - $pending['attempts'];

            return back()->withErrors([
                'code' => "Código incorreto. Você ainda tem {$remaining} ".($remaining === 1 ? 'tentativa' : 'tentativas').'.',
            ]);
        }

        if (User::query()->where('email', $pending['owner_email'])->exists()) {
            Cache::forget($this->cacheKey($token));
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('trial.signup.show')
                ->withErrors(['owner_email' => 'Este e-mail já foi cadastrado. Faça login no painel administrativo.']);
        }

        ['user' => $owner, 'barbershop' => $barbershop] = $provisioning->provision([
            'barbershop_name' => $pending['barbershop_name'],
            'owner_name' => $pending['owner_name'],
            'owner_email' => $pending['owner_email'],
            'whatsapp' => $pending['whatsapp'],
            'city' => $pending['city'],
            'saas_plan_id' => $pending['saas_plan_id'] ?? null,
            'password_hash' => $pending['password_hash'],
        ]);

        app(SaasMasterAlertService::class)->notifyNewTrial($barbershop, $owner);

        app(\App\Services\SaasMasterAlertService::class)->notifyNewTrial($barbershop, $owner);

        Cache::forget($this->cacheKey($token));
        $request->session()->forget(self::SESSION_KEY);

        Auth::login($owner);
        $request->session()->regenerate();

        return redirect()
            ->to($barbershop->panelUrl('primeiros-passos'))
            ->with('google_tag_events', [[
                'event' => 'trial_signup_completed',
                'method' => 'self_service',
                'trial_days' => (int) config('services.saas_master.trial_days', 14),
            ]]);
    }

    public function resend(Request $request, EvolutionApiService $evolution): RedirectResponse
    {
        $token = (string) $request->session()->get(self::SESSION_KEY, '');
        $pending = $token !== '' ? Cache::get($this->cacheKey($token)) : null;

        if (! is_array($pending)) {
            return redirect()
                ->route('trial.signup.show')
                ->withErrors(['owner_email' => 'Sessão de verificação expirada. Preencha o formulário novamente.']);
        }

        $elapsed = now()->timestamp - (int) ($pending['last_sent_at'] ?? 0);
        if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
            $wait = self::RESEND_COOLDOWN_SECONDS - $elapsed;

            return back()->withErrors([
                'code' => "Aguarde {$wait}s para solicitar um novo código.",
            ]);
        }

        $code = (string) random_int(100000, 999999);
        $pending['code_hash'] = Hash::make($code);
        $pending['attempts'] = 0;
        $pending['last_sent_at'] = now()->timestamp;
        $pending['channels'] = $this->deliverVerificationCode($pending, $code, $evolution);

        Cache::put($this->cacheKey($token), $pending, now()->addMinutes(self::OTP_TTL_MINUTES));

        return back()->with('status', 'Novo código de 6 dígitos enviado!');
    }

    /**
     * @param  array<string, mixed>  $pendingData
     * @return array<int, string>
     */
    private function deliverVerificationCode(array $pendingData, string $code, EvolutionApiService $evolution): array
    {
        $channels = [];

        try {
            Mail::to((string) $pendingData['owner_email'])->send(
                new TrialVerificationCodeMail(
                    ownerName: (string) $pendingData['owner_name'],
                    barbershopName: (string) $pendingData['barbershop_name'],
                    code: $code,
                    expiresInMinutes: self::OTP_TTL_MINUTES,
                )
            );
            $channels[] = 'email';
        } catch (Throwable $e) {
            Log::warning('Failed to send trial verification email', ['error' => $e->getMessage()]);
        }

        $systemInstance = $evolution->resolveSystemInstance();
        if ($systemInstance !== null && $evolution->isConfigured()) {
            $message = "Olá, {$pendingData['owner_name']}! 💈\n\n"
                ."Seu código de verificação para ativar o teste grátis da *{$pendingData['barbershop_name']}* no *AuroBarber* é:\n\n"
                ."*{$code}*\n\n"
                .'Válido por '.self::OTP_TTL_MINUTES.' minutos.';

            $result = $evolution->sendText($systemInstance, (string) $pendingData['whatsapp'], $message);
            if ($result['ok']) {
                $channels[] = 'whatsapp';
            }
        }

        return $channels;
    }

    private function cacheKey(string $token): string
    {
        return 'aurobarber_trial_otp:'.$token;
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = substr($local, 0, min(2, strlen($local)));

        return $visible.'***@'.$domain;
    }

    private function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';
        if (strlen($digits) < 6) {
            return '***';
        }

        return '('.substr($digits, 0, 2).') *****-'.substr($digits, -4);
    }
}
