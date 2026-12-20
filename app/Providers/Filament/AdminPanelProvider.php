<?php

namespace App\Providers\Filament;

use App\Filament\Auth\EditOwnProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Tenancy\EditBarbershopProfile;
use App\Filament\Pages\Tenancy\RegisterBarbershop;
use App\Http\Middleware\CheckSecurityAccessRules;
use App\Http\Middleware\EnsureBarbershopLicenseIsValid;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\ResolveTenantSchema;
use App\Http\Middleware\ValidateTenantSessionBinding;
use App\Models\Barbershop;
use App\Services\PwaManifestService;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        Route::pattern('tenant', '[0-9]+');

        return $panel
            ->default()
            ->id('admin')
            ->path('')
            ->login(Login::class)
            ->passwordReset()
            ->profile(EditOwnProfile::class, isSimple: false)
            ->multiFactorAuthentication([
                AppAuthentication::make()
                    ->recoverable(),
                EmailAuthentication::make(),
            ])
            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label('Meu Perfil & Segurança')
                    ->icon('heroicon-o-user-circle')
                    ->url(fn (): string => EditOwnProfile::getUrl(filament()->getTenant() ? ['tenant' => filament()->getTenant()] : []))
                    ->visible(fn (): bool => auth()->check()),
            ])
            ->brandName(fn (): string => filament()->getTenant()?->name ?? (string) config('brand.product_name', 'AuroBarber'))
            ->brandLogo(function (): string {
                $tenant = filament()->getTenant();
                if ($tenant && ! empty($tenant->logo_url)) {
                    return asset('storage/'.$tenant->logo_url);
                }

                return asset((string) config('brand.assets.icon_svg', 'brand/icon.svg')).'?v='.config('brand.asset_version', '1');
            })
            ->brandLogoHeight('2.25rem')
            ->homeUrl(fn (): string => filament()->getTenant() ? filament()->getTenant()->panelUrl() : url('/login'))
            ->favicon(fn (): string => PwaManifestService::resolveBarbershopFavicon(filament()->getTenant()))
            ->colors([
                'primary' => Color::Amber,
                'gray' => Color::Slate,
            ])
            ->darkMode(true)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->sidebarCollapsibleOnDesktop()
            ->tenant(Barbershop::class)
            ->tenantProfile(EditBarbershopProfile::class)
            ->tenantRegistration(RegisterBarbershop::class)
            ->tenantMenuItems([
                MenuItem::make()
                    ->label('Ver Página Pública ↗')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (): string => filament()->getTenant() ? filament()->getTenant()->publicUrl() : url('/'))
                    ->openUrlInNewTab(),
                MenuItem::make()
                    ->label('Voltar ao SaaS Master ⚡')
                    ->icon('heroicon-o-arrow-left-on-rectangle')
                    ->url(fn (): string => SaasPanelProvider::panelUrl())
                    ->visible(fn (): bool => auth()->user()?->role === 'master_admin'),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn () => view('components.google-tag')
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                fn () => view('filament.partials.role-preview-banner')
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                function (): HtmlString {
                    $tenant = filament()->getTenant();
                    $rawColor = (string) ($tenant?->brand_color ?? '');
                    $safeColor = preg_match('/^#[0-9A-Fa-f]{6}$/', $rawColor) ? $rawColor : '#020617';
                    $manifestUrl = url('/manifest.json'.($tenant ? '?tenant='.urlencode((string) $tenant->slug) : ''));
                    $touchIcon = PwaManifestService::resolveBarbershopTouchIcon($tenant);

                    return new HtmlString(
                        '<link rel="manifest" href="'.e($manifestUrl).'">'.
                        '<meta name="theme-color" content="'.e($safeColor).'">'.
                        '<meta name="mobile-web-app-capable" content="yes">'.
                        '<meta name="apple-mobile-web-app-capable" content="yes">'.
                        '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">'.
                        '<meta name="apple-mobile-web-app-title" content="'.e($tenant?->name ?? 'AuroBarber').'">'.
                        '<link rel="apple-touch-icon" href="'.e($touchIcon).'">'.
                        '<script>
                            (function() {
                                var vp = document.querySelector("meta[name=viewport]");
                                if (vp && vp.content.indexOf("viewport-fit=cover") === -1) {
                                    vp.content = vp.content + ", viewport-fit=cover";
                                }
                            })();
                            window.deferredPwaPrompt = null;
                            window.addEventListener("beforeinstallprompt", function(e) {
                                e.preventDefault();
                                window.deferredPwaPrompt = e;
                                window.dispatchEvent(new CustomEvent("pwa-ready"));
                            });
                            if ("serviceWorker" in navigator) {
                                window.addEventListener("load", function() {
                                    navigator.serviceWorker.register("/sw.js").catch(function() {});
                                });
                            }
                        </script>'
                    );
                }
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn () => view('filament.components.public-page-button')
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                fn () => view('filament.components.demo-banner')
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                fn () => view('filament.components.whatsapp-disconnected-banner')
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                fn () => view('filament.components.satisfaction-survey-banner')
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn () => view('filament.auth.turnstile')
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('filament.components.mobile-bottom-nav')
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => view('filament.components.mobile-app-enhancements')
            )
            ->navigationGroups([
                NavigationGroup::make('Atendimento')->collapsible(),
                NavigationGroup::make('Equipe')->collapsible(),
                NavigationGroup::make('Serviços')->collapsible(),
                NavigationGroup::make('Financeiro')->collapsed(),
                NavigationGroup::make('SaaS Master')->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('Configurações da Barbearia')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->sort(99)
                    ->url(fn (): string => filament()->getTenant() ? EditBarbershopProfile::getUrl() : '#')
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.tenant.profile'))
                    ->visible(fn (): bool => filament()->getTenant() !== null && (auth()->user()?->isOwner() || (method_exists(auth()->user(), 'hasRole') && auth()->user()?->hasRole('super_admin')))),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup('Equipe')
                    ->navigationLabel('Cargos & Permissões')
                    ->navigationIcon('heroicon-o-shield-check')
                    ->navigationSort(30)
                    ->modelLabel('Cargo')
                    ->pluralModelLabel('Cargos & Permissões'),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ResolveTenantSchema::class,
                CheckSecurityAccessRules::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                CheckSecurityAccessRules::class,
                ValidateTenantSessionBinding::class,
                EnsurePasswordIsChanged::class,
            ])
            ->tenantMiddleware([
                ResolveTenantSchema::class,
                EnsureBarbershopLicenseIsValid::class,
            ], isPersistent: true);
    }
}
