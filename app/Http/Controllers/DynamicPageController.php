<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\RequireSaasAccessGate;
use App\Models\Barbershop;
use App\Models\Page;
use App\Models\SaasPlan;
use App\Models\SaasSatisfactionSurvey;
use App\Models\User;
use App\Services\TenantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DynamicPageController extends Controller
{
    public function show(Request $request, ?string $slug = null)
    {
        $normalizedSlug = trim((string) $slug, '/');
        $saasGatePath = trim((string) config('app.saas_gate_path', ''), '/');
        if ($saasGatePath !== '' && $normalizedSlug === $saasGatePath) {
            return app(SaasGateController::class)($request);
        }

        $normalizedSlug = ($normalizedSlug === '' || $normalizedSlug === 'home') ? '/' : $normalizedSlug;

        // Se o acesso for pelo host dedicado do Painel SaaS Master (ex: master.aurobarber.com.br/)
        $tenantService = app(TenantService::class);
        if ($tenantService->isSaasPanelHost($request->getHost())) {
            if ($normalizedSlug === '/' && RequireSaasAccessGate::hasValidPass($request)) {
                $response = redirect('/saas');
                $cookie = RequireSaasAccessGate::makePassCookie($request);

                return $cookie ? $response->withCookie($cookie) : $response;
            }

            abort(404);
        }

        // Se a requisição chegou por subdomínio ou domínio próprio de uma barbearia (ex: marinho.aurobarber.com.br/)
        if (
            app()->bound('tenant_resolved_from_host')
            && app('tenant_resolved_from_host') === true
            && app()->bound('current_tenant_barbershop')
            && app('current_tenant_barbershop') instanceof Barbershop
        ) {
            $hostTenant = app('current_tenant_barbershop');
            if ($normalizedSlug === '/' || $normalizedSlug === $hostTenant->slug) {
                return app(BookingController::class)->show($hostTenant->slug);
            }

            abort(404);
        }

        // Se for um slug diferente de "/", checa se é uma página publicada do CMS primeiro
        $cacheKey = 'cms_page_'.md5($normalizedSlug);
        $cachedData = null;

        try {
            $cachedData = Cache::get($cacheKey);
        } catch (\Throwable) {
            Cache::forget($cacheKey);
            $cachedData = null;
        }

        $page = null;

        if (is_array($cachedData)) {
            $page = new Page;
            $page->setRawAttributes($cachedData, true);
        } elseif ($cachedData instanceof Page) {
            $page = $cachedData;
        }

        if (! $page) {
            try {
                $page = Page::query()
                    ->published()
                    ->bySlug($normalizedSlug)
                    ->first();

                if ($page) {
                    try {
                        Cache::put($cacheKey, $page->getAttributes(), 86400);
                    } catch (\Throwable) {
                    }
                }
            } catch (\Throwable) {
                $page = null;
            }
        }

        // Se não for a Home e não encontrou página no CMS, verifica se é uma barbearia pública
        if (! $page && $normalizedSlug !== '/') {
            $barbershop = Barbershop::query()
                ->where('slug', $normalizedSlug)
                ->first();

            if ($barbershop) {
                return app(BookingController::class)->show($barbershop->slug);
            }

            abort(404);
        }

        // Carrega planos SaaS ativos
        $activeSaasPlans = collect();
        try {
            $activeSaasPlans = SaasPlan::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        } catch (\Throwable) {
        }

        // Carrega barbearias matrizes ativas e suas filiais vinculadas
        $activeBarbershops = collect();
        try {
            $activeBarbershops = Barbershop::query()
                ->where('is_active', true)
                ->whereNull('parent_id')
                ->whereNotNull('slug')
                ->where('slug', '!=', 'demo')
                ->with(['branches' => fn ($q) => $q->where('is_active', true)->whereNotNull('slug')->where('slug', '!=', 'demo')->orderBy('name')])
                ->orderBy('name')
                ->get();
        } catch (\Throwable) {
        }

        // Carrega avaliações publicadas (prova social real)
        $publishedTestimonials = collect();
        try {
            $publishedTestimonials = SaasSatisfactionSurvey::query()
                ->publishedForLanding()
                ->with('barbershop')
                ->limit(12)
                ->get();
        } catch (\Throwable) {
        }

        // Carrega WhatsApp comercial
        $commercialWhatsapp = $this->resolveCommercialWhatsapp();

        // Se não tem página CMS para a Home, exibe a landing clássica como fallback
        if (! $page) {
            return view('welcome-aurobarber', [
                'activeSaasPlans' => $activeSaasPlans,
                'activeBarbershops' => $activeBarbershops,
                'publishedTestimonials' => $publishedTestimonials,
                'commercialWhatsapp' => $commercialWhatsapp,
            ]);
        }

        return view('dynamic-page', [
            'page' => $page,
            'activeSaasPlans' => $activeSaasPlans,
            'activeBarbershops' => $activeBarbershops,
            'publishedTestimonials' => $publishedTestimonials,
            'commercialWhatsapp' => $commercialWhatsapp,
        ]);
    }

    protected function resolveCommercialWhatsapp(): string
    {
        try {
            $rawPhone = User::query()
                ->where('role', 'master_admin')
                ->whereNotNull('phone')
                ->value('phone');

            if ($rawPhone) {
                $digits = preg_replace('/\D/', '', (string) $rawPhone);
                if (strlen($digits) >= 10) {
                    return str_starts_with($digits, '55') ? $digits : '55'.$digits;
                }
            }
        } catch (\Throwable) {
        }

        return env('AUROSOFT_COMMERCIAL_WHATSAPP', '5585999999999');
    }
}
