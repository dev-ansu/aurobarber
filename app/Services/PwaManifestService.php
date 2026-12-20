<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Barbershop;
use Illuminate\Support\Str;

class PwaManifestService
{
    /**
     * Manifest PWA principal do App Hub AuroBarber (/app/manifest.webmanifest).
     */
    public function forHub(): array
    {
        $v = $this->version();

        return [
            'id' => '/app',
            'name' => 'AuroBarber • App',
            'short_name' => 'AuroBarber',
            'description' => 'Agende horários na sua barbearia favorita ou gerencie sua agenda diária em segundos.',
            'start_url' => '/app',
            'scope' => '/',
            'display' => 'standalone',
            'display_override' => ['window-controls-overlay', 'standalone', 'minimal-ui'],
            'launch_handler' => [
                'client_mode' => ['navigate-existing', 'auto'],
            ],
            'prefer_related_applications' => false,
            'background_color' => '#020617',
            'theme_color' => '#d97706',
            'orientation' => 'portrait',
            'lang' => 'pt-BR',
            'categories' => ['lifestyle', 'business'],
            'icons' => $this->defaultIcons(),
            'screenshots' => $this->defaultScreenshots(),
            'shortcuts' => [
                [
                    'name' => 'Buscar Barbearias',
                    'short_name' => 'Buscar',
                    'url' => '/app?tab=explore',
                    'icons' => [['src' => asset('icons/icon-192.png').'?v='.$v, 'sizes' => '192x192', 'type' => 'image/png']],
                ],
                [
                    'name' => 'Meus Horários',
                    'short_name' => 'Horários',
                    'url' => '/app?tab=bookings',
                    'icons' => [['src' => asset('icons/icon-192.png').'?v='.$v, 'sizes' => '192x192', 'type' => 'image/png']],
                ],
                [
                    'name' => 'Modo Equipe',
                    'short_name' => 'Equipe',
                    'url' => '/app?tab=team',
                    'icons' => [['src' => asset('icons/icon-192.png').'?v='.$v, 'sizes' => '192x192', 'type' => 'image/png']],
                ],
            ],
        ];
    }

    /**
     * Manifest PWA White-Label da Barbearia (/{slug}/app/manifest.webmanifest).
     */
    public function forBarbershopApp(Barbershop $shop): array
    {
        $themeColor = $this->safeColor($shop->brand_color, '#d97706');
        $shortcutIcon = $this->shortcutIconFor($shop);

        return [
            'id' => "/{$shop->slug}/app",
            'name' => (string) $shop->name,
            'short_name' => Str::limit((string) $shop->name, 14, ''),
            'description' => (string) ($shop->headline ?: "App oficial da {$shop->name} — Agende seu horário online."),
            'start_url' => "/{$shop->slug}/app",
            'scope' => '/',
            'display' => 'standalone',
            'display_override' => ['window-controls-overlay', 'standalone', 'minimal-ui'],
            'launch_handler' => [
                'client_mode' => ['navigate-existing', 'auto'],
            ],
            'prefer_related_applications' => false,
            'background_color' => '#020617',
            'theme_color' => $themeColor,
            'orientation' => 'portrait',
            'lang' => 'pt-BR',
            'categories' => ['lifestyle', 'business'],
            'icons' => $this->iconsForBarbershop($shop),
            'screenshots' => $this->defaultScreenshots(),
            'shortcuts' => [
                [
                    'name' => 'Agendar Horário',
                    'short_name' => 'Agendar',
                    'url' => "/{$shop->slug}/app?tab=book",
                    'icons' => [$shortcutIcon],
                ],
                [
                    'name' => 'Meus Horários',
                    'short_name' => 'Horários',
                    'url' => "/{$shop->slug}/app?tab=bookings",
                    'icons' => [$shortcutIcon],
                ],
                [
                    'name' => 'Agenda da Equipe',
                    'short_name' => 'Equipe',
                    'url' => "/{$shop->slug}/app?tab=team",
                    'icons' => [$shortcutIcon],
                ],
            ],
        ];
    }

    /**
     * Manifest PWA da Vitrine Pública da Barbearia (/{slug}/manifest.json).
     */
    public function forBarbershopPublic(Barbershop $shop): array
    {
        $themeColor = $this->safeColor($shop->brand_color, '#d97706');
        $shortcutIcon = $this->shortcutIconFor($shop);

        return [
            'id' => "/{$shop->slug}",
            'name' => "{$shop->name} • Agendamento Online",
            'short_name' => Str::limit((string) $shop->name, 14, ''),
            'description' => (string) ($shop->headline ?: "Agende seu horário online na {$shop->name}"),
            'start_url' => "/{$shop->slug}",
            'scope' => "/{$shop->slug}",
            'display' => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'launch_handler' => [
                'client_mode' => ['navigate-existing', 'auto'],
            ],
            'prefer_related_applications' => false,
            'background_color' => '#020617',
            'theme_color' => $themeColor,
            'orientation' => 'portrait',
            'lang' => 'pt-BR',
            'icons' => $this->iconsForBarbershop($shop),
            'shortcuts' => [
                [
                    'name' => 'Meus Agendamentos',
                    'short_name' => 'Horários',
                    'url' => "/{$shop->slug}/meus-agendamentos",
                    'icons' => [$shortcutIcon],
                ],
                [
                    'name' => 'Abrir App',
                    'short_name' => 'App',
                    'url' => "/{$shop->slug}/app",
                    'icons' => [$shortcutIcon],
                ],
            ],
        ];
    }

    /**
     * Manifest PWA do Painel Administrativo (/manifest.json).
     */
    public function forAdminPanel(?Barbershop $shop = null): array
    {
        $name = $shop ? "{$shop->name} • Gestão" : 'AuroBarber • Gestão';
        $shortName = $shop ? Str::limit((string) $shop->name, 14, '') : 'AuroBarber';
        $startUrl = $shop ? "/painel/{$shop->getKey()}" : '/painel';
        $themeColor = $this->safeColor($shop?->brand_color, '#020617');
        $shortcutIcon = $this->shortcutIconFor($shop);

        $shortcuts = $shop ? [
            [
                'name' => 'Agenda Diária',
                'short_name' => 'Agenda',
                'url' => "/painel/{$shop->getKey()}/daily-schedule",
                'icons' => [$shortcutIcon],
            ],
            [
                'name' => 'Fechamento de Caixa',
                'short_name' => 'Caixa',
                'url' => "/painel/{$shop->getKey()}/cash-register-page",
                'icons' => [$shortcutIcon],
            ],
            [
                'name' => 'Clientes',
                'short_name' => 'Clientes',
                'url' => "/painel/{$shop->getKey()}/barbershop-clients",
                'icons' => [$shortcutIcon],
            ],
        ] : [];

        return [
            'id' => $startUrl,
            'name' => $name,
            'short_name' => $shortName,
            'description' => 'Painel de Agenda, Comanda, Caixa e Comissões — AuroBarber',
            'start_url' => $startUrl,
            'scope' => '/',
            'display' => 'standalone',
            'display_override' => ['window-controls-overlay', 'standalone', 'minimal-ui'],
            'launch_handler' => [
                'client_mode' => ['navigate-existing', 'auto'],
            ],
            'prefer_related_applications' => false,
            'background_color' => '#020617',
            'theme_color' => $themeColor,
            'orientation' => 'portrait',
            'lang' => 'pt-BR',
            'categories' => ['business', 'productivity'],
            'icons' => $shop ? $this->iconsForBarbershop($shop) : $this->defaultIcons(),
            'screenshots' => $this->defaultScreenshots(),
            'shortcuts' => $shortcuts,
        ];
    }

    /**
     * Manifest PWA do Painel SaaS Master (/pwa/manifest.webmanifest?panel=saas).
     */
    public function forPanel(string $panel): array
    {
        $isSaas = $panel === 'saas';
        $hasDedicatedSaasDomain = filled(config('app.saas_panel_domain'));
        $startUrl = $isSaas
            ? ($hasDedicatedSaasDomain ? '/' : '/saas')
            : '/painel';

        return [
            'id' => $startUrl,
            'name' => $isSaas ? 'AuroBarber • SaaS Master' : 'AuroBarber • Gestão',
            'short_name' => $isSaas ? 'AuroMaster' : 'AuroBarber',
            'description' => 'Painel de Agenda, Comanda, Caixa e Comissões — AuroBarber',
            'start_url' => $startUrl,
            'scope' => '/',
            'display' => 'standalone',
            'display_override' => ['window-controls-overlay', 'standalone', 'minimal-ui'],
            'launch_handler' => [
                'client_mode' => ['navigate-existing', 'auto'],
            ],
            'prefer_related_applications' => false,
            'background_color' => '#020617',
            'theme_color' => '#020617',
            'orientation' => 'portrait',
            'lang' => 'pt-BR',
            'icons' => $this->defaultIcons(),
            'screenshots' => $this->defaultScreenshots(),
        ];
    }

    /**
     * Resolve a URL do favicon/ícone principal de uma barbearia (logo próprio ou public/brand/icon.svg).
     */
    public static function resolveBarbershopFavicon(?Barbershop $shop): string
    {
        if ($shop && ! empty($shop->logo_url)) {
            return str_starts_with($shop->logo_url, 'http')
                ? $shop->logo_url
                : asset('storage/'.$shop->logo_url);
        }

        return asset((string) config('brand.assets.icon_svg', 'brand/icon.svg'))
            .'?v='.config('brand.asset_version', '1');
    }

    /**
     * Resolve a URL do Apple Touch Icon de uma barbearia (logo próprio ou apple-touch-icon.png derivado do icon.svg).
     */
    public static function resolveBarbershopTouchIcon(?Barbershop $shop): string
    {
        if ($shop && ! empty($shop->logo_url)) {
            return str_starts_with($shop->logo_url, 'http')
                ? $shop->logo_url
                : asset('storage/'.$shop->logo_url);
        }

        return asset((string) config('brand.assets.apple_touch_icon', 'apple-touch-icon.png'))
            .'?v='.config('brand.asset_version', '1');
    }

    /**
     * Lista de ícones para manifest de uma barbearia:
     * prioriza o logo cadastrado da barbearia e mantém os ícones derivados de public/brand/icon.svg como fallback garantido.
     *
     * @return array<int, array<string, string>>
     */
    private function iconsForBarbershop(Barbershop $shop): array
    {
        $icons = $this->defaultIcons();

        if (! empty($shop->logo_url)) {
            $logoUrl = str_starts_with($shop->logo_url, 'http')
                ? $shop->logo_url
                : asset('storage/'.$shop->logo_url);

            $mime = $this->guessImageMime($shop->logo_url);
            $sizes = $mime === 'image/svg+xml' ? 'any' : '192x192 512x512';

            array_unshift($icons, [
                'src' => $logoUrl,
                'sizes' => $sizes,
                'type' => $mime,
                'purpose' => 'any',
            ]);
        }

        return $icons;
    }

    /**
     * Ícones oficiais derivados 100% de public/brand/icon.svg.
     *
     * @return array<int, array<string, string>>
     */
    private function defaultIcons(): array
    {
        $v = $this->version();

        return [
            [
                'src' => asset((string) config('brand.assets.icon_svg', 'brand/icon.svg')).'?v='.$v,
                'sizes' => 'any',
                'type' => 'image/svg+xml',
                'purpose' => 'any',
            ],
            [
                'src' => asset((string) config('brand.assets.pwa_192', 'icons/icon-192.png')).'?v='.$v,
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => asset((string) config('brand.assets.pwa_512', 'icons/icon-512.png')).'?v='.$v,
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => asset((string) config('brand.assets.pwa_maskable_192', 'icons/icon-maskable-192.png')).'?v='.$v,
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
            [
                'src' => asset((string) config('brand.assets.pwa_maskable_512', 'icons/icon-maskable-512.png')).'?v='.$v,
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function shortcutIconFor(?Barbershop $shop): array
    {
        $v = $this->version();

        if ($shop && ! empty($shop->logo_url)) {
            $logoUrl = str_starts_with($shop->logo_url, 'http')
                ? $shop->logo_url
                : asset('storage/'.$shop->logo_url);

            return [
                'src' => $logoUrl,
                'sizes' => '192x192',
                'type' => $this->guessImageMime($shop->logo_url),
            ];
        }

        return [
            'src' => asset((string) config('brand.assets.pwa_192', 'icons/icon-192.png')).'?v='.$v,
            'sizes' => '192x192',
            'type' => 'image/png',
        ];
    }

    /**
     * Screenshots para habilitar o Rich Install UI estilo loja de aplicativos.
     *
     * @return array<int, array<string, string>>
     */
    private function defaultScreenshots(): array
    {
        $screenshots = [];
        $candidates = [
            [
                'file' => 'screenshots/daily_schedule.png',
                'label' => 'Agenda diária da barbearia em tempo real',
                'form_factor' => 'wide',
            ],
            [
                'file' => 'screenshots/public_view.png',
                'label' => 'Agendamento online rápido pelo celular',
                'form_factor' => 'narrow',
            ],
        ];

        foreach ($candidates as $item) {
            $fullPath = public_path($item['file']);
            if (! is_file($fullPath)) {
                continue;
            }

            $dimensions = @getimagesize($fullPath);
            $sizes = is_array($dimensions) ? "{$dimensions[0]}x{$dimensions[1]}" : '1280x720';

            $screenshots[] = [
                'src' => asset($item['file']).'?v='.$this->version(),
                'sizes' => $sizes,
                'type' => 'image/png',
                'form_factor' => $item['form_factor'],
                'label' => $item['label'],
            ];
        }

        return $screenshots;
    }

    private function guessImageMime(string $path): string
    {
        $ext = strtolower(pathinfo(parse_url($path, PHP_URL_PATH) ?: $path, PATHINFO_EXTENSION));

        return match ($ext) {
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'image/png',
        };
    }

    private function safeColor(?string $raw, string $fallback): string
    {
        if (is_string($raw) && preg_match('/^#[0-9A-Fa-f]{6}$/', $raw)) {
            return $raw;
        }

        return $fallback;
    }

    private function version(): string
    {
        return (string) config('brand.asset_version', '1');
    }
}
