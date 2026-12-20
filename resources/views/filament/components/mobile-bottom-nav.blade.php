@php
    use App\Filament\Pages\CashRegisterPage;
    use App\Filament\Pages\CommissionsPage;
    use App\Filament\Pages\DailySchedule;
    use App\Filament\Resources\BarbershopClientResource;
    use App\Filament\Resources\BarbershopResource;
    use App\Filament\Saas\Pages\SaasBackups;
    use App\Filament\Saas\Pages\SaasDashboard;
    use App\Filament\Saas\Resources\Payments\SaasPaymentSubmissionResource;
    use Filament\Pages\Dashboard;

    $user = auth()->user();
    $panel = function_exists('filament') ? filament()->getCurrentPanel() : null;
    $panelId = $panel?->getId();
    $tenant = $panelId === 'admin' ? filament()->getTenant() : null;

    $isAuthRoute = request()->routeIs(
        'filament.*.auth.*',
        'filament.admin.tenant.registration',
    ) || request()->is('*/login', 'login', '*/password-reset*', 'password-reset*', '*/force-password-change', 'force-password-change');

    $items = [];

    if ($user && ! $isAuthRoute) {
        if ($panelId === 'admin' && $tenant) {
            $isRestrictedBarber = method_exists($user, 'isRestrictedBarber') && $user->isRestrictedBarber();

            try {
                $items[] = [
                    'label' => 'Início',
                    'url' => Dashboard::getUrl(),
                    'icon' => 'heroicon-o-home',
                    'activeIcon' => 'heroicon-s-home',
                    'active' => request()->routeIs('filament.admin.pages.dashboard'),
                    'featured' => false,
                ];
            } catch (\Throwable) {
            }

            try {
                if (DailySchedule::canAccess()) {
                    $items[] = [
                        'label' => 'Agenda',
                        'url' => DailySchedule::getUrl(),
                        'icon' => 'heroicon-o-calendar-days',
                        'activeIcon' => 'heroicon-s-calendar-days',
                        'active' => request()->routeIs('filament.admin.pages.daily-schedule'),
                        'featured' => true,
                    ];
                }
            } catch (\Throwable) {
            }

            if ($isRestrictedBarber) {
                try {
                    if (CommissionsPage::canAccess()) {
                        $items[] = [
                            'label' => 'Comissões',
                            'url' => CommissionsPage::getUrl(),
                            'icon' => 'heroicon-o-banknotes',
                            'activeIcon' => 'heroicon-s-banknotes',
                            'active' => request()->routeIs('filament.admin.pages.commissions-page'),
                            'featured' => false,
                        ];
                    }
                } catch (\Throwable) {
                }
            } else {
                try {
                    if (CashRegisterPage::canAccess()) {
                        $items[] = [
                            'label' => 'Caixa',
                            'url' => CashRegisterPage::getUrl(),
                            'icon' => 'heroicon-o-banknotes',
                            'activeIcon' => 'heroicon-s-banknotes',
                            'active' => request()->routeIs('filament.admin.pages.cash-register-page'),
                            'featured' => false,
                        ];
                    }
                } catch (\Throwable) {
                }

                try {
                    if (BarbershopClientResource::canViewAny()) {
                        $items[] = [
                            'label' => 'Clientes',
                            'url' => BarbershopClientResource::getUrl(),
                            'icon' => 'heroicon-o-users',
                            'activeIcon' => 'heroicon-s-users',
                            'active' => request()->routeIs('filament.admin.resources.barbershop-clients.*'),
                            'featured' => false,
                        ];
                    }
                } catch (\Throwable) {
                }
            }
        } elseif ($panelId === 'saas' && $user->role === 'master_admin') {
            try {
                $items[] = [
                    'label' => 'Início',
                    'url' => SaasDashboard::getUrl(),
                    'icon' => 'heroicon-o-home',
                    'activeIcon' => 'heroicon-s-home',
                    'active' => request()->routeIs('filament.saas.pages.saas-dashboard'),
                    'featured' => false,
                ];
            } catch (\Throwable) {
            }

            try {
                $items[] = [
                    'label' => 'Barbearias',
                    'url' => BarbershopResource::getUrl(panel: 'saas'),
                    'icon' => 'heroicon-o-building-storefront',
                    'activeIcon' => 'heroicon-s-building-storefront',
                    'active' => request()->routeIs('filament.saas.resources.barbershops.*'),
                    'featured' => true,
                ];
            } catch (\Throwable) {
            }

            try {
                $items[] = [
                    'label' => 'Cobrança',
                    'url' => SaasPaymentSubmissionResource::getUrl(panel: 'saas'),
                    'icon' => 'heroicon-o-credit-card',
                    'activeIcon' => 'heroicon-s-credit-card',
                    'active' => request()->routeIs('filament.saas.resources.saas-payment-submissions.*'),
                    'featured' => false,
                ];
            } catch (\Throwable) {
            }

            try {
                $items[] = [
                    'label' => 'Backups',
                    'url' => SaasBackups::getUrl(panel: 'saas'),
                    'icon' => 'heroicon-o-cloud-arrow-up',
                    'activeIcon' => 'heroicon-s-cloud-arrow-up',
                    'active' => request()->routeIs('filament.saas.pages.saas-backups'),
                    'featured' => false,
                ];
            } catch (\Throwable) {
            }
        }
    }
@endphp

@if (count($items) > 0)
    <nav
        x-data
        aria-label="Navegação principal mobile"
        class="auro-mobile-bottom-nav lg:hidden"
    >
        <div class="auro-mobile-bottom-nav-inner">
            @foreach ($items as $item)
                <a
                    href="{{ $item['url'] }}"
                    wire:navigate
                    @if ($item['active'])
                        x-on:click.prevent="window.auroHaptic && window.auroHaptic(10); window.scrollTo({ top: 0, behavior: 'smooth' })"
                        aria-current="page"
                    @else
                        x-on:click="window.auroHaptic && window.auroHaptic(10)"
                    @endif
                    class="auro-bottom-nav-item {{ $item['active'] ? 'is-active' : '' }} {{ $item['featured'] ? 'is-featured' : '' }}"
                >
                    <span class="auro-bottom-nav-icon-wrap">
                        <x-filament::icon
                            :icon="$item['active'] ? $item['activeIcon'] : $item['icon']"
                            class="h-5 w-5"
                        />
                    </span>
                    <span class="auro-bottom-nav-label">{{ $item['label'] }}</span>
                </a>
            @endforeach

            <button
                type="button"
                x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open($event.currentTarget)"
                x-bind:aria-expanded="$store.sidebar.isOpen"
                x-bind:class="{ 'is-active': $store.sidebar.isOpen }"
                class="auro-bottom-nav-item"
            >
                <span class="auro-bottom-nav-icon-wrap">
                    <x-filament::icon icon="heroicon-o-bars-3" class="h-5 w-5" />
                </span>
                <span class="auro-bottom-nav-label">Menu</span>
            </button>
        </div>
    </nav>
@endif
