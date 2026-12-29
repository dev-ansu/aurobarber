<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Auth\EditOwnProfile;
use App\Filament\Pages\Auth\ForcePasswordChange;
use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\BarbershopResource;
use App\Filament\Saas\Pages\BarberDoctorPage;
use App\Filament\Saas\Pages\SaasBackupCloudSettings;
use App\Filament\Saas\Pages\SaasBackups;
use App\Filament\Saas\Pages\SaasBillingSettingsPage;
use App\Filament\Saas\Pages\SaasDashboard;
use App\Filament\Saas\Pages\SaasLogs;
use App\Filament\Saas\Pages\SaasSupportSettings;
use App\Filament\Saas\Pages\SaasWhatsAppPage;
use App\Filament\Saas\Resources\CmsPages\PageResource;
use App\Filament\Saas\Resources\LandingLeads\LandingLeadResource;
use App\Filament\Saas\Resources\Payments\SaasPaymentSubmissionResource;
use App\Filament\Saas\Resources\PlanChangeRequests\SaasPlanChangeRequestResource;
use App\Filament\Saas\Resources\SaasCoupons\SaasCouponResource;
use App\Filament\Saas\Resources\SaasPaymentReceipts\SaasPaymentReceiptResource;
use App\Filament\Saas\Resources\SaasPlans\SaasPlanResource;
use App\Filament\Saas\Resources\SatisfactionSurveys\SaasSatisfactionSurveyResource;
use App\Filament\Saas\Resources\SecurityAccessRules\SecurityAccessRuleResource;
use App\Http\Middleware\CheckSecurityAccessRules;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\RequireSaasAccessGate;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class SaasPanelProvider extends PanelProvider
{
    /**
     * O Painel SaaS Master só é registrado se o servidor estiver explicitamente em modo SaaS.
     */
    public function register(): void
    {
        if (! config('app.saas_enabled')) {
            return;
        }

        parent::register();
    }

    /**
     * Retorna a URL canônica do Painel SaaS Master (raiz do SAAS_PANEL_DOMAIN ou /saas).
     */
    public static function panelUrl(string $path = ''): string
    {
        $normalizedPath = $path !== '' ? '/'.ltrim($path, '/') : '';
        $saasDomain = strtolower(trim((string) config('app.saas_panel_domain', '')));

        if ($saasDomain !== '') {
            $scheme = parse_url((string) config('app.url', 'https://aurobarber.com.br'), PHP_URL_SCHEME) ?: 'https';

            return $scheme.'://'.$saasDomain.$normalizedPath;
        }

        return url('/saas'.$normalizedPath);
    }

    public function panel(Panel $panel): Panel
    {
        $saasDomain = strtolower(trim((string) config('app.saas_panel_domain', '')));

        $panel = $panel->id('saas');

        if ($saasDomain !== '') {
            $panel = $panel
                ->domain($saasDomain)
                ->path('');
        } else {
            $panel = $panel->path('saas');
        }

        return $panel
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
                    ->url(fn (): string => EditOwnProfile::getUrl())
                    ->visible(fn (): bool => auth()->check()),
            ])
            ->brandName('AuroBarber SaaS Master')
            ->brandLogo(fn (): string => asset((string) config('brand.assets.logo_dark_svg', 'brand/logo-dark.svg')).'?v='.config('brand.asset_version', '1'))
            ->brandLogoHeight('2.25rem')
            ->favicon(fn (): string => asset((string) config('brand.assets.icon_svg', 'brand/icon.svg')).'?v='.config('brand.asset_version', '1'))
            ->sidebarCollapsibleOnDesktop()
            ->darkMode(true)
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->colors([
                'primary' => Color::Amber,
                'gray' => Color::Slate,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                function (): HtmlString {
                    $version = (string) config('brand.asset_version', '1');
                    $manifestUrl = url('/pwa/manifest.webmanifest?panel=saas');
                    $touchIcon = asset((string) config('brand.assets.apple_touch_icon', 'apple-touch-icon.png')).'?v='.$version;

                    return new HtmlString(
                        '<link rel="manifest" href="'.e($manifestUrl).'">'.
                        '<meta name="theme-color" content="#020617">'.
                        '<meta name="mobile-web-app-capable" content="yes">'.
                        '<meta name="apple-mobile-web-app-capable" content="yes">'.
                        '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">'.
                        '<meta name="apple-mobile-web-app-title" content="AuroBarber Master">'.
                        '<link rel="apple-touch-icon" href="'.e($touchIcon).'">'.
                        '<script>
                            (function() {
                                var vp = document.querySelector("meta[name=viewport]");
                                if (vp && vp.content.indexOf("viewport-fit=cover") === -1) {
                                    vp.content = vp.content + ", viewport-fit=cover";
                                }
                            })();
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
            ->pages([
                SaasDashboard::class,
                BarberDoctorPage::class,
                SaasBillingSettingsPage::class,
                SaasBackups::class,
                SaasBackupCloudSettings::class,
                SaasLogs::class,
                SaasSupportSettings::class,
                SaasWhatsAppPage::class,
                ForcePasswordChange::class,
            ])
            ->resources([
                BarbershopResource::class,
                SaasPlanResource::class,
                PageResource::class,
                LandingLeadResource::class,
                SaasSatisfactionSurveyResource::class,
                SaasPaymentSubmissionResource::class,
                SaasPaymentReceiptResource::class,
                SaasPlanChangeRequestResource::class,
                SaasCouponResource::class,
                SecurityAccessRuleResource::class,
            ])
            ->middleware([
                CheckSecurityAccessRules::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                RequireSaasAccessGate::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                CheckSecurityAccessRules::class,
                EnsurePasswordIsChanged::class,
            ]);
    }
}
