<?php

use App\Http\Controllers\BarbershopDirectoryController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ClientAppointmentController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\DemoAutoLoginController;
use App\Http\Controllers\DynamicPageController;
use App\Http\Controllers\FinancialReportPrintController;
use App\Http\Controllers\LandingLeadController;
use App\Http\Controllers\MobileAppController;
use App\Http\Controllers\SaasGateController;
use App\Http\Controllers\SaasPaymentProofController;
use App\Http\Controllers\SaasSatisfactionSurveyController;
use App\Http\Controllers\SelfServiceTrialController;
use App\Http\Controllers\TenantSaasPaymentController;
use App\Http\Controllers\TenantSwitchSsoController;
use App\Http\Middleware\RequireSaasAccessGate;
use App\Models\Appointment;
use App\Models\Barbershop;
use App\Providers\Filament\SaasPanelProvider;
use App\Rules\Turnstile;
use App\Services\PwaManifestService;
use App\Services\RolePreviewService;
use App\Services\TenantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// SSO assinado de uso único (30s) para troca segura entre unidades/subdomínios
Route::get('/trocar-unidade/{barbershopId}', [TenantSwitchSsoController::class, 'issue'])
    ->whereNumber('barbershopId')
    ->middleware(['auth', 'throttle:30,1'])
    ->name('tenant.sso.issue');

Route::get('/sso/{token}', [TenantSwitchSsoController::class, 'consume'])
    ->middleware('throttle:30,1')
    ->name('tenant.sso.consume');

// Redirecionamentos de conveniência e proteção de rotas
Route::get('/admin/saas', function (Request $request) {
    if (RequireSaasAccessGate::isGateEnabled() && ! RequireSaasAccessGate::hasValidPass($request)) {
        abort(404);
    }

    return redirect(SaasPanelProvider::panelUrl());
});

// Redirecionamento 301 permanente das rotas legadas /admin* e /painel* para /{id}* (ou /login)
Route::get('/admin', function () {
    if (app()->bound('current_tenant_barbershop') && app('current_tenant_barbershop') instanceof Barbershop) {
        return redirect()->to(app('current_tenant_barbershop')->panelUrl(), 301);
    }

    return redirect('/login', 301);
});

Route::get('/admin/login', function () {
    if (app()->bound('current_tenant_barbershop') && app('current_tenant_barbershop') instanceof Barbershop) {
        return redirect()->to(app('current_tenant_barbershop')->loginUrl(), 301);
    }

    return redirect('/login', 301);
});

Route::get('/painel', function () {
    if (app()->bound('current_tenant_barbershop') && app('current_tenant_barbershop') instanceof Barbershop) {
        return redirect()->to(app('current_tenant_barbershop')->panelUrl(), 301);
    }

    return redirect('/login', 301);
});

Route::get('/painel/login', function () {
    if (app()->bound('current_tenant_barbershop') && app('current_tenant_barbershop') instanceof Barbershop) {
        return redirect()->to(app('current_tenant_barbershop')->loginUrl(), 301);
    }

    return redirect('/login', 301);
});

if (filled(config('app.saas_gate_path'))) {
    Route::get('/'.trim((string) config('app.saas_gate_path'), '/'), SaasGateController::class)
        ->middleware('throttle:saas-gate')
        ->name('saas.gate');
}

// Suporte dinâmico em runtime para porta numérica do Gate SaaS (4+ dígitos, ex: /2929?k=TOKEN)
Route::get('/{gatePort}', [SaasGateController::class, 'enterByPort'])
    ->where('gatePort', '^[0-9]{4,}$')
    ->middleware('throttle:saas-gate')
    ->name('saas.gate.port');

Route::middleware('auth')->group(function () {
    Route::post('/{tenant}/assinatura/comprovante', [TenantSaasPaymentController::class, 'store'])
        ->where('tenant', '[A-Za-z0-9\-]+')
        ->middleware('throttle:15,1')
        ->name('tenant.billing.payments.store');

    Route::get('/saas/cobranca/comprovantes/{submission}', [SaasPaymentProofController::class, 'show'])
        ->middleware('signed')
        ->name('saas.billing.proofs.show');
});

Route::get('/force-password-change', function () {
    if (! auth()->check()) {
        return redirect('/login');
    }
    if (auth()->user()->role === 'master_admin') {
        return redirect(SaasPanelProvider::panelUrl('/force-password-change'));
    }
    $tenant = auth()->user()->barbershops()->first() ?? auth()->user()->barbershop;
    if ($tenant) {
        return redirect()->to($tenant->panelUrl('force-password-change'));
    }

    return redirect('/login');
});

Route::get('/admin/force-password-change', fn () => redirect('/force-password-change', 301));
Route::get('/painel/force-password-change', fn () => redirect('/force-password-change', 301));

// 1. Landing Page Principal Dinâmica (CMS AuroBarber SaaS)
Route::get('/', [DynamicPageController::class, 'show'])->name('home');

Route::get('/robots.txt', function () {
    $path = public_path('robots.txt');
    $content = is_file($path)
        ? (string) file_get_contents($path)
        : "User-agent: *\nAllow: /\n";

    return response($content, 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
});

// 1.0 Diretório Público de Barbearias Parceiras (Nome, Cidade e Proximidade GPS)
Route::get('/buscar', [BarbershopDirectoryController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('directory.index');
Route::redirect('/barbearias', '/buscar');

// 1.0.1 App Mobile PWA AuroBarber (Interface 100% App para Android + iPhone)
Route::get('/app', [MobileAppController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('app.index');
Route::redirect('/baixar-app', '/app');
Route::get('/app/manifest.webmanifest', [MobileAppController::class, 'manifest'])
    ->name('app.manifest');
Route::get('/pwa/manifest.webmanifest', [MobileAppController::class, 'panelManifest'])
    ->name('pwa.manifest.panel');

// 1.1.2 Pesquisa Pública de Satisfação do AuroBarber (Prova Social para a Landing Page)
Route::get('/avaliar-aurobarber/{token}', [SaasSatisfactionSurveyController::class, 'show'])
    ->middleware('throttle:public-rating')
    ->name('saas.survey.show');

Route::post('/avaliar-aurobarber/{token}', [SaasSatisfactionSurveyController::class, 'submit'])
    ->middleware('throttle:public-rating')
    ->name('saas.survey.submit');

// 1.1 Captura de Leads Comerciais da Landing Page (Blindada com Turnstile + Honeypot + Rate Limit)
Route::post('/role-preview/stop', function (Request $request, RolePreviewService $rolePreview) {
    $tenantId = (int) session()->get(RolePreviewService::SESSION_TENANT_KEY, 0);
    $rolePreview->stop();

    $tenant = $tenantId > 0 ? Barbershop::query()->find($tenantId) : null;
    if ($tenant) {
        return redirect()->to($tenant->panelUrl());
    }

    return redirect()->to('/login');
})->middleware('auth')->name('admin.role-preview.stop');

// Redirecionamento 301 legado de /admin/{slug}/{any?} e /painel/{id|slug}/{any?} -> /{id}/{any?}
Route::get('/admin/{tenantIdentifier}/{any?}', function (Request $request, string $tenantIdentifier, string $any = '') {
    $shop = ctype_digit($tenantIdentifier)
        ? Barbershop::query()->whereKey((int) $tenantIdentifier)->first()
        : Barbershop::query()->where('slug', $tenantIdentifier)->orderByDesc('is_active')->orderByDesc('id')->first();

    if (! $shop) {
        return redirect('/login', 301);
    }

    $query = $request->getQueryString();

    return redirect()->to($shop->panelUrl($any).($query ? '?'.$query : ''), 301);
})->where('any', '.*');

Route::get('/painel/{tenantIdentifier}/{any?}', function (Request $request, string $tenantIdentifier, string $any = '') {
    $shop = ctype_digit($tenantIdentifier)
        ? Barbershop::query()->whereKey((int) $tenantIdentifier)->first()
        : Barbershop::query()->where('slug', $tenantIdentifier)->orderByDesc('is_active')->orderByDesc('id')->first();

    if (! $shop) {
        return redirect('/login', 301);
    }

    $query = $request->getQueryString();

    return redirect()->to($shop->panelUrl($any).($query ? '?'.$query : ''), 301);
})->where('any', '.*');

Route::post('/landing/lead', [LandingLeadController::class, 'store'])
    ->middleware('throttle:landing-leads')
    ->name('landing.lead.store');

// 1.1.1 Cadastro Self-Service com Teste Grátis (Trial) + Verificação OTP
Route::get('/comecar', [SelfServiceTrialController::class, 'show'])
    ->name('trial.signup.show');
Route::post('/comecar', [SelfServiceTrialController::class, 'store'])
    ->middleware('throttle:trial-signup')
    ->name('trial.signup.store');
Route::get('/comecar/verificar', [SelfServiceTrialController::class, 'showVerify'])
    ->name('trial.verify.show');
Route::post('/comecar/verificar', [SelfServiceTrialController::class, 'verify'])
    ->middleware('throttle:trial-signup')
    ->name('trial.verify.submit');
Route::post('/comecar/reenviar', [SelfServiceTrialController::class, 'resend'])
    ->middleware('throttle:trial-signup')
    ->name('trial.verify.resend');
Route::redirect('/teste-gratis', '/comecar');

// 1.1.2 Ambiente de Demonstração — Auto-login seguro (POST com CSRF + link assinado)
Route::get('/demo/painel', [DemoAutoLoginController::class, 'show'])
    ->name('demo.enter');
Route::post('/demo/entrar', [DemoAutoLoginController::class, 'login'])
    ->middleware('throttle:15,1')
    ->name('demo.autologin');
Route::get('/demo/acesso', [DemoAutoLoginController::class, 'signedLogin'])
    ->middleware(['signed', 'throttle:15,1'])
    ->name('demo.signed-login');

// 1.2 Páginas Legais Institucionais (Termos de Uso e Política de Privacidade LGPD)
Route::get('/termos', function () {
    return view('legal.terms');
})->name('terms');
Route::redirect('/termos-de-uso', '/termos');

Route::get('/privacidade', function () {
    return view('legal.privacy');
})->name('privacy');
Route::redirect('/politica-de-privacidade', '/privacidade');

// 1.2 Web App Manifest (PWA) — Painel Administrativo / Equipe
Route::get('/manifest.json', function (Request $request) {
    $tenantSlug = $request->query('tenant');
    $shop = $tenantSlug ? Barbershop::where('slug', $tenantSlug)->first() : null;

    return response()->json(app(PwaManifestService::class)->forAdminPanel($shop))
        ->header('Content-Type', 'application/manifest+json');
})->name('pwa.manifest.admin');

// 2. Avaliação Pós-Atendimento (1 a 5 Estrelas — isolada por tenant e token público)
Route::get('/{slug}/avaliar/{token}', function (string $slug, string $token) {
    $tenantService = app(TenantService::class);
    $tenantService->switchToPublic();

    $barbershop = Barbershop::query()
        ->where('slug', $slug)
        ->where('is_active', true)
        ->firstOrFail();

    try {
        if (! empty($barbershop->schema_name)) {
            $tenantService->switchToTenant($barbershop->schema_name);
        }

        $appointment = Appointment::query()
            ->where('barbershop_id', $barbershop->id)
            ->where('is_blocked_slot', false)
            ->where('public_token', $token)
            ->firstOrFail();

        abort_if($appointment->status !== 'completed', 404);

        $appointment->load(['barbershop', 'professional', 'service', 'services']);

        return view('public.rate-appointment', compact('appointment'));
    } finally {
        $tenantService->switchToPublic();
    }
})->middleware(['throttle:public-rating'])->name('appointment.rate.show');

Route::post('/{slug}/avaliar/{token}', function (Request $request, string $slug, string $token) {
    $tenantService = app(TenantService::class);
    $tenantService->switchToPublic();

    $barbershop = Barbershop::query()
        ->where('slug', $slug)
        ->where('is_active', true)
        ->firstOrFail();

    try {
        if (! empty($barbershop->schema_name)) {
            $tenantService->switchToTenant($barbershop->schema_name);
        }

        $appointment = Appointment::query()
            ->where('barbershop_id', $barbershop->id)
            ->where('is_blocked_slot', false)
            ->where('public_token', $token)
            ->firstOrFail();

        abort_if($appointment->status !== 'completed', 404);

        if ($appointment->rated_at !== null) {
            return back()->with('rated_success', true)->with('already_rated', true);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'rating_comment' => 'nullable|string|max:500',
            'website_url' => 'nullable|string|max:0', // Honeypot
            'cf-turnstile-response' => [
                config('services.turnstile.site_key') ? 'required' : 'nullable',
                new Turnstile('rating'),
            ],
        ], [
            'cf-turnstile-response.required' => 'A verificação de segurança é obrigatória.',
        ]);

        $appointment->update([
            'rating' => $validated['rating'],
            'rating_comment' => $validated['rating_comment'] ?? null,
            'rated_at' => now(),
        ]);

        $barbershop->refreshCachedRatings();

        return back()->with('rated_success', true);
    } finally {
        $tenantService->switchToPublic();
    }
})->middleware(['throttle:public-rating'])->name('appointment.rate.submit');

// 3. Rotas Públicas de Agendamento da Barbearia (ex: barber.aurosoft.com.br/marinho)
Route::get('/{slug}/manifest.json', function (string $slug) {
    $shop = Barbershop::where('slug', $slug)->firstOrFail();

    return response()->json(app(PwaManifestService::class)->forBarbershopPublic($shop))
        ->header('Content-Type', 'application/manifest+json');
})->name('barbershop.manifest');

// 3.0 App Mobile PWA White-Label da Barbearia (/{slug}/app)
Route::get('/{slug}/app', [MobileAppController::class, 'barbershop'])
    ->middleware('throttle:60,1')
    ->name('app.barbershop');
Route::get('/{slug}/app/manifest.webmanifest', [MobileAppController::class, 'barbershopManifest'])
    ->name('app.barbershop.manifest');

// 3.1 Autoatendimento do Cliente (Confirmar, Consultar, Reagendar ou Cancelar via token único)
Route::get('/{slug}/agendamento/{token}', [ClientAppointmentController::class, 'show'])
    ->middleware('throttle:booking-slots')
    ->name('appointment.manage.show');

Route::post('/{slug}/agendamento/{token}/confirmar', [ClientAppointmentController::class, 'confirm'])
    ->middleware('throttle:booking-submission')
    ->name('appointment.manage.confirm');

Route::post('/{slug}/agendamento/{token}/cancelar', [ClientAppointmentController::class, 'cancel'])
    ->middleware('throttle:booking-submission')
    ->name('appointment.manage.cancel');

Route::post('/{slug}/agendamento/{token}/reagendar', [ClientAppointmentController::class, 'reschedule'])
    ->middleware('throttle:booking-submission')
    ->name('appointment.manage.reschedule');

// 3.1.1 Lista de Espera Pública (quando não há horário disponível no dia)
Route::post('/{slug}/lista-espera', [BookingController::class, 'joinWaitlist'])
    ->middleware('throttle:booking-submission')
    ->name('barbershop.waitlist.store');

// 3.1.2 Relatórios Financeiros Imprimíveis (Páginas A4 dedicadas sem sidebar/header)
Route::middleware(['auth', 'throttle:30,1'])->group(function () {
    Route::get('/{slug}/relatorios/contas-recebidas/imprimir', [FinancialReportPrintController::class, 'receivedPayments'])
        ->name('reports.received-payments.print');

    Route::get('/{slug}/relatorios/dre-mensal/imprimir', [FinancialReportPrintController::class, 'monthlyDre'])
        ->name('reports.monthly-dre.print');
});

// 3.2 Portal do Cliente ("Meus Agendamentos" — OTP WhatsApp + consulta por protocolo)
Route::get('/{slug}/meus-agendamentos', [ClientPortalController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('client.portal.index');

Route::post('/{slug}/meus-agendamentos/enviar-codigo', [ClientPortalController::class, 'requestOtp'])
    ->middleware('throttle:client-portal')
    ->name('client.portal.otp.send');

Route::post('/{slug}/meus-agendamentos/verificar-codigo', [ClientPortalController::class, 'verifyOtp'])
    ->middleware('throttle:client-portal')
    ->name('client.portal.otp.verify');

Route::post('/{slug}/meus-agendamentos/consultar-protocolo', [ClientPortalController::class, 'lookupByProtocol'])
    ->middleware('throttle:client-portal')
    ->name('client.portal.protocol');

Route::post('/{slug}/meus-agendamentos/sair', [ClientPortalController::class, 'logout'])
    ->name('client.portal.logout');

Route::get('/{slug}/slots', [BookingController::class, 'getAvailableSlots'])
    ->middleware('throttle:booking-slots')
    ->name('barbershop.slots');

Route::post('/{slug}/book', [BookingController::class, 'store'])
    ->middleware('throttle:booking-submission')
    ->name('barbershop.book');

// 3.3 Rotas limpas em subdomínio / domínio próprio de barbearia (ex: marinho.aurobarber.com.br/slots)
$resolveHostTenant = static function (): Barbershop {
    if (
        app()->bound('tenant_resolved_from_host')
        && app('tenant_resolved_from_host') === true
        && app()->bound('current_tenant_barbershop')
        && app('current_tenant_barbershop') instanceof Barbershop
    ) {
        return app('current_tenant_barbershop');
    }

    abort(404);
};

Route::get('/slots', function () use ($resolveHostTenant) {
    return app()->call([app(BookingController::class), 'getAvailableSlots'], ['slug' => $resolveHostTenant()->slug]);
})->middleware('throttle:booking-slots')->name('subdomain.barbershop.slots');

Route::post('/book', function () use ($resolveHostTenant) {
    return app()->call([app(BookingController::class), 'store'], ['slug' => $resolveHostTenant()->slug]);
})->middleware('throttle:booking-submission')->name('subdomain.barbershop.book');

Route::post('/lista-espera', function () use ($resolveHostTenant) {
    return app()->call([app(BookingController::class), 'joinWaitlist'], ['slug' => $resolveHostTenant()->slug]);
})->middleware('throttle:booking-submission')->name('subdomain.barbershop.waitlist.store');

Route::get('/meus-agendamentos', function () use ($resolveHostTenant) {
    return app()->call([app(ClientPortalController::class), 'index'], ['slug' => $resolveHostTenant()->slug]);
})->middleware('throttle:60,1')->name('subdomain.client.portal.index');

Route::post('/meus-agendamentos/enviar-codigo', function () use ($resolveHostTenant) {
    return app()->call([app(ClientPortalController::class), 'requestOtp'], ['slug' => $resolveHostTenant()->slug]);
})->middleware('throttle:client-portal')->name('subdomain.client.portal.otp.send');

Route::post('/meus-agendamentos/verificar-codigo', function () use ($resolveHostTenant) {
    return app()->call([app(ClientPortalController::class), 'verifyOtp'], ['slug' => $resolveHostTenant()->slug]);
})->middleware('throttle:client-portal')->name('subdomain.client.portal.otp.verify');

Route::post('/meus-agendamentos/consultar-protocolo', function () use ($resolveHostTenant) {
    return app()->call([app(ClientPortalController::class), 'lookupByProtocol'], ['slug' => $resolveHostTenant()->slug]);
})->middleware('throttle:client-portal')->name('subdomain.client.portal.protocol');

Route::post('/meus-agendamentos/sair', function () use ($resolveHostTenant) {
    return app()->call([app(ClientPortalController::class), 'logout'], ['slug' => $resolveHostTenant()->slug]);
})->name('subdomain.client.portal.logout');

Route::get('/agendamento/{token}', function (string $token) use ($resolveHostTenant) {
    return app()->call([app(ClientAppointmentController::class), 'show'], ['slug' => $resolveHostTenant()->slug, 'token' => $token]);
})->middleware('throttle:booking-slots')->name('subdomain.appointment.manage.show');

Route::post('/agendamento/{token}/confirmar', function (string $token) use ($resolveHostTenant) {
    return app()->call([app(ClientAppointmentController::class), 'confirm'], ['slug' => $resolveHostTenant()->slug, 'token' => $token]);
})->middleware('throttle:booking-submission')->name('subdomain.appointment.manage.confirm');

Route::post('/agendamento/{token}/cancelar', function (string $token) use ($resolveHostTenant) {
    return app()->call([app(ClientAppointmentController::class), 'cancel'], ['slug' => $resolveHostTenant()->slug, 'token' => $token]);
})->middleware('throttle:booking-submission')->name('subdomain.appointment.manage.cancel');

Route::post('/agendamento/{token}/reagendar', function (string $token) use ($resolveHostTenant) {
    return app()->call([app(ClientAppointmentController::class), 'reschedule'], ['slug' => $resolveHostTenant()->slug, 'token' => $token]);
})->middleware('throttle:booking-submission')->name('subdomain.appointment.manage.reschedule');

Route::get('/avaliar/{token}', function (string $token) use ($resolveHostTenant) {
    $barbershop = $resolveHostTenant();
    $tenantService = app(TenantService::class);

    try {
        if (! empty($barbershop->schema_name)) {
            $tenantService->switchToTenant($barbershop->schema_name);
        }

        $appointment = Appointment::query()
            ->where('barbershop_id', $barbershop->id)
            ->where('is_blocked_slot', false)
            ->where('public_token', $token)
            ->firstOrFail();

        abort_if($appointment->status !== 'completed', 404);

        $appointment->load(['barbershop', 'professional', 'service', 'services']);

        return view('public.rate-appointment', compact('appointment'));
    } finally {
        $tenantService->switchToPublic();
    }
})->middleware(['throttle:public-rating'])->name('subdomain.appointment.rate.show');

Route::post('/avaliar/{token}', function (Request $request, string $token) use ($resolveHostTenant) {
    $barbershop = $resolveHostTenant();
    $tenantService = app(TenantService::class);

    try {
        if (! empty($barbershop->schema_name)) {
            $tenantService->switchToTenant($barbershop->schema_name);
        }

        $appointment = Appointment::query()
            ->where('barbershop_id', $barbershop->id)
            ->where('is_blocked_slot', false)
            ->where('public_token', $token)
            ->firstOrFail();

        abort_if($appointment->status !== 'completed', 404);

        if ($appointment->rated_at !== null) {
            return back()->with('rated_success', true)->with('already_rated', true);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'rating_comment' => 'nullable|string|max:500',
            'website_url' => 'nullable|string|max:0',
            'cf-turnstile-response' => [
                config('services.turnstile.site_key') ? 'required' : 'nullable',
                new Turnstile('rating'),
            ],
        ], [
            'cf-turnstile-response.required' => 'A verificação de segurança é obrigatória.',
        ]);

        $appointment->update([
            'rating' => $validated['rating'],
            'rating_comment' => $validated['rating_comment'] ?? null,
            'rated_at' => now(),
        ]);

        $barbershop->refreshCachedRatings();

        return back()->with('rated_success', true);
    } finally {
        $tenantService->switchToPublic();
    }
})->middleware(['throttle:public-rating'])->name('subdomain.appointment.rate.submit');

// Rota de Agendamento / Página Dinâmica CMS (sempre por último para não engolir /{slug}/slots ou /{slug}/agendamento/...)
Route::get('/{slug}', [DynamicPageController::class, 'show'])
    ->where('slug', '^(?!(painel|admin|sso|trocar-unidade|force-password-change|role-preview|avaliar-aurobarber|api|app|baixar-app|login|logout|password-reset|new|auth|saas|storage|up|pwa|livewire|comecar|teste-gratis|buscar|barbearias|slots|book|lista-espera|meus-agendamentos|agendamento|avaliar)($|\/)|(termos|termos-de-uso|privacidade|politica-de-privacidade)($|\/)|[0-9]+$).*$')
    ->name('barbershop.show');
