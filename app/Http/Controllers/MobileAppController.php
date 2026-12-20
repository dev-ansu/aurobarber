<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Barbershop;
use App\Models\ClubPlan;
use App\Models\Product;
use App\Models\Professional;
use App\Models\Service;
use App\Models\User;
use App\Services\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MobileAppController extends Controller
{
    /**
     * Hub principal do App PWA AuroBarber (/app).
     * Permite ao cliente descobrir/escolher uma barbearia e ao barbeiro/dono acessar o modo equipe.
     */
    public function index(Request $request): View
    {
        if (
            app()->bound('tenant_resolved_from_host')
            && app('tenant_resolved_from_host') === true
            && app()->bound('current_tenant_barbershop')
            && app('current_tenant_barbershop') instanceof Barbershop
        ) {
            return $this->barbershop($request, app('current_tenant_barbershop')->slug);
        }

        app(TenantService::class)->switchToPublic();

        $todayKey = strtolower(now()->format('D'));
        $nowHi = now()->format('H:i');
        $demoSlug = (string) config('demo.slug', 'demo');

        $barbershops = Barbershop::query()
            ->where('is_active', true)
            ->where('show_in_directory', true)
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->where('slug', '!=', $demoSlug)
            ->orderBy('name')
            ->get()
            ->filter(fn (Barbershop $shop): bool => $shop->isLicenseActive())
            ->map(fn (Barbershop $shop): array => $this->formatDirectoryCard($shop, $todayKey, $nowHi))
            ->values();

        $demoShop = Barbershop::query()
            ->where('slug', $demoSlug)
            ->where('is_active', true)
            ->first();

        $cities = $barbershops
            ->pluck('city')
            ->filter(fn (string $city): bool => trim($city) !== '')
            ->unique()
            ->sort()
            ->values();

        $staffShops = collect();
        $user = $request->user();

        if ($user instanceof User) {
            $ownedOrLinked = $user->barbershops()
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            if ($ownedOrLinked->isEmpty() && $user->barbershop && $user->barbershop->is_active) {
                $ownedOrLinked = collect([$user->barbershop]);
            }

            $staffShops = $ownedOrLinked
                ->filter(fn (Barbershop $shop): bool => $user->canAccessTenant($shop))
                ->map(fn (Barbershop $shop): array => [
                    'id' => (int) $shop->id,
                    'name' => (string) $shop->name,
                    'slug' => (string) $shop->slug,
                    'logoUrl' => $this->resolveMediaUrl($shop->logo_url),
                    'brandColor' => (string) ($shop->brand_color ?: '#d97706'),
                    'appTeamUrl' => route('app.barbershop', ['slug' => $shop->slug, 'tab' => 'team']),
                    'adminUrl' => url('/admin/'.$shop->slug),
                ])
                ->values();
        }

        $initialTab = in_array($request->query('tab'), ['home', 'explore', 'bookings', 'team'], true)
            ? (string) $request->query('tab')
            : 'home';

        return view('mobile.hub', [
            'barbershops' => $barbershops,
            'cities' => $cities,
            'demoShop' => $demoShop ? $this->formatDirectoryCard($demoShop, $todayKey, $nowHi) : null,
            'staffShops' => $staffShops,
            'authUser' => $user ? [
                'name' => (string) $user->name,
                'role' => (string) ($user->role ?? 'user'),
                'isRestrictedBarber' => $user->isRestrictedBarber(),
            ] : null,
            'initialTab' => $initialTab,
            'manifestUrl' => route('app.manifest'),
        ]);
    }

    /**
     * App PWA dedicado (white-label) de uma barbearia específica (/{slug}/app).
     * Inclui abas nativas: Início, Agendar (fluxo real), Horários/Fidelidade e Equipe (agenda do dia).
     */
    public function barbershop(Request $request, string $slug): View
    {
        $tenantService = app(TenantService::class);
        $tenantService->switchToPublic();

        $barbershop = Barbershop::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $openingHours = $barbershop->opening_hours ?? [];
        $openDays = $openingHours['days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
        $openStart = substr((string) ($openingHours['start_time'] ?? '08:00'), 0, 5);
        $openEnd = substr((string) ($openingHours['end_time'] ?? '19:30'), 0, 5);
        $todayKey = strtolower(now()->format('D'));
        $nowHi = now()->format('H:i');
        $isOpenNow = in_array($todayKey, $openDays, true) && $nowHi >= $openStart && $nowHi <= $openEnd;

        $services = collect();
        $professionals = collect();
        $products = collect();
        $clubPlans = collect();
        $teamData = null;

        try {
            if (! empty($barbershop->schema_name)) {
                $tenantService->switchToTenant($barbershop->schema_name);
            }

            $services = Service::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('is_active', true)
                ->orderBy('display_order')
                ->orderBy('name')
                ->get()
                ->map(fn (Service $service): array => [
                    'id' => (int) $service->id,
                    'name' => (string) $service->name,
                    'description' => (string) ($service->description ?? ''),
                    'category' => (string) ($service->category ?? 'Geral'),
                    'price' => (float) $service->price,
                    'priceFormatted' => 'R$ '.number_format((float) $service->price, 2, ',', '.'),
                    'duration' => (int) ($service->duration_minutes ?: 30),
                    'imageUrl' => $this->resolveMediaUrl($service->image_url),
                ])
                ->values();

            $professionals = Professional::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('is_active', true)
                ->orderBy('display_order')
                ->orderBy('name')
                ->get()
                ->map(fn (Professional $prof): array => [
                    'id' => (int) $prof->id,
                    'name' => (string) $prof->display_name,
                    'bio' => (string) ($prof->bio ?? ''),
                    'photoUrl' => $this->resolveMediaUrl($prof->photo_url),
                    'initials' => $this->makeInitials((string) $prof->display_name),
                ])
                ->values();

            try {
                $products = Product::query()
                    ->where('barbershop_id', $barbershop->id)
                    ->where('is_active', true)
                    ->where('show_on_public_page', true)
                    ->where('category', '!=', 'insumo')
                    ->orderBy('name')
                    ->limit(24)
                    ->get()
                    ->map(fn (Product $product): array => [
                        'id' => (int) $product->id,
                        'name' => (string) $product->name,
                        'description' => (string) ($product->description ?? ''),
                        'price' => (float) $product->price,
                        'priceFormatted' => 'R$ '.number_format((float) $product->price, 2, ',', '.'),
                        'imageUrl' => $this->resolveMediaUrl($product->image_url),
                        'inStock' => (int) $product->stock_quantity > 0,
                    ])
                    ->values();
            } catch (\Throwable) {
                $products = collect();
            }

            if ($barbershop->canUseClubFeature()) {
                try {
                    $clubPlans = ClubPlan::query()
                        ->where('barbershop_id', $barbershop->id)
                        ->where('is_active', true)
                        ->orderBy('monthly_price')
                        ->get()
                        ->map(fn (ClubPlan $plan): array => [
                            'id' => (int) $plan->id,
                            'name' => (string) $plan->name,
                            'description' => (string) ($plan->description ?? ''),
                            'priceFormatted' => 'R$ '.number_format((float) $plan->monthly_price, 2, ',', '.'),
                            'monthlyLimit' => $plan->monthly_limit ? (int) $plan->monthly_limit : null,
                        ])
                        ->values();
                } catch (\Throwable) {
                    $clubPlans = collect();
                }
            }

            $user = $request->user();
            if ($user instanceof User && $user->canAccessTenant($barbershop)) {
                $teamData = $this->buildTeamTodaySummary($barbershop, $user);
            }
        } finally {
            $tenantService->switchToPublic();
        }

        // Próximos 14 dias abertos para o seletor horizontal nativo de datas
        $availableDates = [];
        $cursor = Carbon::today();
        $dayNames = [
            'sun' => 'Dom',
            'mon' => 'Seg',
            'tue' => 'Ter',
            'wed' => 'Qua',
            'thu' => 'Qui',
            'fri' => 'Sex',
            'sat' => 'Sáb',
        ];
        $monthNames = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr',
            5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez',
        ];

        for ($i = 0; $i < 21 && count($availableDates) < 14; $i++) {
            $day = $cursor->copy()->addDays($i);
            $dayKey = strtolower($day->format('D'));
            if (! in_array($dayKey, $openDays, true)) {
                continue;
            }

            $availableDates[] = [
                'iso' => $day->format('Y-m-d'),
                'weekday' => $i === 0 ? 'Hoje' : ($i === 1 ? 'Amanhã' : ($dayNames[$dayKey] ?? $dayKey)),
                'dayNumber' => $day->format('d'),
                'month' => $monthNames[(int) $day->format('n')] ?? '',
            ];
        }

        $initialTab = in_array($request->query('tab'), ['home', 'book', 'bookings', 'team'], true)
            ? (string) $request->query('tab')
            : 'home';

        $whatsappContactUrl = null;
        if ($barbershop->formatted_whatsapp) {
            $whatsappContactUrl = 'https://api.whatsapp.com/send?phone='.$barbershop->formatted_whatsapp
                .'&text='.urlencode("Olá! Vim pelo App da {$barbershop->name} e gostaria de mais informações.");
        }

        $mapsUrl = null;
        if ($barbershop->latitude !== null && $barbershop->longitude !== null) {
            $mapsUrl = "https://www.google.com/maps/search/?api=1&query={$barbershop->latitude},{$barbershop->longitude}";
        } elseif (! empty($barbershop->address)) {
            $mapsUrl = 'https://www.google.com/maps/search/?api=1&query='.urlencode(trim("{$barbershop->address} {$barbershop->city}"));
        }

        return view('mobile.barbershop-app', [
            'barbershop' => $barbershop,
            'shopMeta' => [
                'id' => (int) $barbershop->id,
                'name' => (string) $barbershop->name,
                'slug' => (string) $barbershop->slug,
                'headline' => (string) ($barbershop->headline ?: 'Agende seu corte em segundos'),
                'brandColor' => (string) ($barbershop->brand_color ?: '#d97706'),
                'logoUrl' => $this->resolveMediaUrl($barbershop->logo_url),
                'address' => (string) ($barbershop->address ?? ''),
                'city' => (string) ($barbershop->city ?? ''),
                'isOpenNow' => $isOpenNow,
                'hoursLabel' => "{$openStart} às {$openEnd}",
                'ratingAvg' => $barbershop->cached_rating_avg !== null ? round((float) $barbershop->cached_rating_avg, 1) : null,
                'ratingCount' => (int) ($barbershop->cached_rating_count ?? 0),
                'whatsappUrl' => $whatsappContactUrl,
                'mapsUrl' => $mapsUrl,
                'instagram' => $barbershop->instagram_handle ? ltrim((string) $barbershop->instagram_handle, '@') : null,
                'slotsUrl' => route('barbershop.slots', ['slug' => $barbershop->slug]),
                'bookUrl' => route('barbershop.book', ['slug' => $barbershop->slug]),
                'portalUrl' => route('client.portal.index', ['slug' => $barbershop->slug]),
                'publicUrl' => route('barbershop.show', ['slug' => $barbershop->slug]),
                'adminUrl' => url('/admin/'.$barbershop->slug),
                'turnstileSiteKey' => (string) (config('services.turnstile.site_key') ?? ''),
            ],
            'services' => $services,
            'professionals' => $professionals,
            'products' => $products,
            'clubPlans' => $clubPlans,
            'availableDates' => $availableDates,
            'teamData' => $teamData,
            'initialTab' => $initialTab,
            'manifestUrl' => route('app.barbershop.manifest', ['slug' => $barbershop->slug]),
        ]);
    }

    /**
     * Manifest PWA oficial do App AuroBarber (/app/manifest.webmanifest).
     */
    public function manifest(): JsonResponse
    {
        if (
            app()->bound('tenant_resolved_from_host')
            && app('tenant_resolved_from_host') === true
            && app()->bound('current_tenant_barbershop')
            && app('current_tenant_barbershop') instanceof Barbershop
        ) {
            return $this->barbershopManifest(app('current_tenant_barbershop')->slug);
        }

        return response()->json([
            'id' => '/app',
            'name' => 'AuroBarber • App',
            'short_name' => 'AuroBarber',
            'description' => 'Agende horários na sua barbearia favorita ou gerencie sua agenda diária em segundos.',
            'start_url' => '/app',
            'scope' => '/',
            'display' => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'background_color' => '#020617',
            'theme_color' => '#d97706',
            'orientation' => 'portrait',
            'lang' => 'pt-BR',
            'categories' => ['lifestyle', 'business'],
            'icons' => $this->defaultPngIcons(),
            'shortcuts' => [
                [
                    'name' => 'Buscar Barbearias',
                    'short_name' => 'Buscar',
                    'url' => '/app?tab=explore',
                    'icons' => [['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']],
                ],
                [
                    'name' => 'Meus Horários',
                    'short_name' => 'Horários',
                    'url' => '/app?tab=bookings',
                    'icons' => [['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']],
                ],
                [
                    'name' => 'Modo Equipe',
                    'short_name' => 'Equipe',
                    'url' => '/app?tab=team',
                    'icons' => [['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']],
                ],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }

    /**
     * Manifest PWA White-Label da Barbearia (/{slug}/app/manifest.webmanifest).
     */
    public function barbershopManifest(string $slug): JsonResponse
    {
        app(TenantService::class)->switchToPublic();

        $shop = Barbershop::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $themeColor = ! empty($shop->brand_color) ? (string) $shop->brand_color : '#d97706';
        $icons = $this->defaultPngIcons();

        return response()->json([
            'id' => "/{$shop->slug}/app",
            'name' => (string) $shop->name,
            'short_name' => Str::limit((string) $shop->name, 14, ''),
            'description' => (string) ($shop->headline ?: "App oficial da {$shop->name} — Agende seu horário online."),
            'start_url' => "/{$shop->slug}/app",
            'scope' => '/',
            'display' => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'background_color' => '#020617',
            'theme_color' => $themeColor,
            'orientation' => 'portrait',
            'lang' => 'pt-BR',
            'icons' => $icons,
            'shortcuts' => [
                [
                    'name' => 'Agendar Horário',
                    'short_name' => 'Agendar',
                    'url' => "/{$shop->slug}/app?tab=book",
                    'icons' => [['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']],
                ],
                [
                    'name' => 'Meus Horários',
                    'short_name' => 'Horários',
                    'url' => "/{$shop->slug}/app?tab=bookings",
                    'icons' => [['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']],
                ],
                [
                    'name' => 'Agenda da Equipe',
                    'short_name' => 'Equipe',
                    'url' => "/{$shop->slug}/app?tab=team",
                    'icons' => [['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']],
                ],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }

    /**
     * Manifest PWA compatível com pwa-head.blade.php (/pwa/manifest.webmanifest).
     */
    public function panelManifest(Request $request): JsonResponse
    {
        $panel = $request->query('panel') === 'saas' ? 'saas' : 'admin';
        $hasDedicatedSaasDomain = filled(config('app.saas_panel_domain'));
        $startUrl = $panel === 'saas'
            ? ($hasDedicatedSaasDomain ? '/' : '/saas')
            : '/admin';

        return response()->json([
            'id' => $startUrl,
            'name' => $panel === 'saas' ? 'AuroBarber • SaaS Master' : 'AuroBarber • Gestão',
            'short_name' => $panel === 'saas' ? 'AuroMaster' : 'AuroBarber',
            'description' => 'Painel de Agenda, Comanda, Caixa e Comissões — AuroBarber',
            'start_url' => $startUrl,
            'scope' => '/',
            'display' => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'background_color' => '#020617',
            'theme_color' => '#020617',
            'orientation' => 'portrait',
            'lang' => 'pt-BR',
            'icons' => $this->defaultPngIcons(),
        ])->header('Content-Type', 'application/manifest+json');
    }

    /**
     * Monta resumo seguro da agenda de hoje para usuário autenticado e autorizado no tenant.
     * Respeita estritamente isRestrictedBarber() e LGPD (sem expor telefone do cliente).
     */
    private function buildTeamTodaySummary(Barbershop $barbershop, User $user): array
    {
        $isRestricted = $user->isRestrictedBarber();
        $restrictedProfessionalId = null;

        if ($isRestricted) {
            $restrictedProfessionalId = Professional::query()
                ->where('barbershop_id', $barbershop->id)
                ->where('user_id', $user->id)
                ->value('id');
        }

        $query = Appointment::query()
            ->where('barbershop_id', $barbershop->id)
            ->where('is_blocked_slot', false)
            ->whereBetween('scheduled_at', [now()->startOfDay(), now()->endOfDay()])
            ->with(['professional:id,name', 'service:id,name', 'services:id,name'])
            ->orderBy('scheduled_at');

        if ($isRestricted) {
            if ($restrictedProfessionalId) {
                $query->where('professional_id', $restrictedProfessionalId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $appointments = $query->limit(40)->get();

        $activeAppointments = $appointments->reject(fn (Appointment $apt): bool => in_array($apt->status, ['cancelled', 'no_show'], true));
        $completed = $appointments->where('status', 'completed');
        $pending = $activeAppointments->reject(fn (Appointment $apt): bool => $apt->status === 'completed');

        $statusLabels = [
            'pending' => 'Pendente',
            'confirmed' => 'Confirmado',
            'in_progress' => 'Em atendimento',
            'completed' => 'Concluído',
            'cancelled' => 'Cancelado',
            'no_show' => 'Faltou',
        ];

        return [
            'userName' => (string) $user->name,
            'isRestrictedBarber' => $isRestricted,
            'stats' => [
                'totalToday' => $activeAppointments->count(),
                'pendingToday' => $pending->count(),
                'completedToday' => $completed->count(),
                'revenueFormatted' => 'R$ '.number_format((float) $completed->sum('service_price'), 2, ',', '.'),
            ],
            'appointments' => $appointments->map(function (Appointment $apt) use ($statusLabels): array {
                $servicesLabel = $apt->services->isNotEmpty()
                    ? $apt->services->pluck('name')->join(' + ')
                    : (string) ($apt->service?->name ?? 'Atendimento');

                return [
                    'id' => (int) $apt->id,
                    'time' => $apt->scheduled_at ? $apt->scheduled_at->format('H:i') : '--:--',
                    'clientName' => (string) $apt->client_name,
                    'serviceName' => $servicesLabel,
                    'professionalName' => (string) ($apt->professional?->display_name ?? 'Equipe'),
                    'status' => (string) $apt->status,
                    'statusLabel' => $statusLabels[$apt->status] ?? (string) $apt->status,
                    'priceFormatted' => 'R$ '.number_format((float) $apt->service_price, 2, ',', '.'),
                ];
            })->values()->all(),
            'links' => [
                'dailySchedule' => url('/admin/'.$barbershop->slug.'/daily-schedule'),
                'cashRegister' => url('/admin/'.$barbershop->slug.'/cash-register-page'),
                'commissions' => url('/admin/'.$barbershop->slug.'/commissions-page'),
                'dashboard' => url('/admin/'.$barbershop->slug),
            ],
        ];
    }

    private function formatDirectoryCard(Barbershop $shop, string $todayKey, string $nowHi): array
    {
        $openingHours = $shop->opening_hours ?? [];
        $openDays = $openingHours['days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
        $openStart = substr((string) ($openingHours['start_time'] ?? '08:00'), 0, 5);
        $openEnd = substr((string) ($openingHours['end_time'] ?? '19:30'), 0, 5);
        $isOpenNow = in_array($todayKey, $openDays, true) && $nowHi >= $openStart && $nowHi <= $openEnd;

        return [
            'id' => (int) $shop->id,
            'name' => (string) $shop->name,
            'slug' => (string) $shop->slug,
            'appUrl' => route('app.barbershop', ['slug' => $shop->slug]),
            'publicUrl' => route('barbershop.show', ['slug' => $shop->slug]),
            'city' => (string) ($shop->city ?? ''),
            'address' => (string) ($shop->address ?? ''),
            'logoUrl' => $this->resolveMediaUrl($shop->logo_url),
            'brandColor' => (string) ($shop->brand_color ?: '#d97706'),
            'latitude' => $shop->latitude !== null ? (float) $shop->latitude : null,
            'longitude' => $shop->longitude !== null ? (float) $shop->longitude : null,
            'ratingAvg' => $shop->cached_rating_avg !== null ? round((float) $shop->cached_rating_avg, 1) : null,
            'ratingCount' => (int) ($shop->cached_rating_count ?? 0),
            'isOpenNow' => $isOpenNow,
            'hoursLabel' => "{$openStart} – {$openEnd}",
        ];
    }

    private function resolveMediaUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        return str_starts_with($path, 'http') ? $path : asset('storage/'.$path);
    }

    private function makeInitials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $first = mb_substr((string) ($parts[0] ?? 'A'), 0, 1);
        $second = isset($parts[1]) ? mb_substr((string) $parts[1], 0, 1) : '';

        return mb_strtoupper($first.$second);
    }

    private function defaultPngIcons(): array
    {
        return [
            [
                'src' => asset('icons/icon-192.png'),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => asset('icons/icon-512.png'),
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => asset('icons/icon-maskable-192.png'),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
            [
                'src' => asset('icons/icon-maskable-512.png'),
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
        ];
    }
}
