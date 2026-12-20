@props([
    'variant' => 'product', // icon | product | company
    'size' => 'md',         // xs | sm | md | lg | xl
    'theme' => 'dark',      // dark | light | auto
    'badge' => null,        // ex: PRO | MASTER | GESTÃO
    'badgeTone' => 'amber', // amber | sky
    'subtitle' => null,     // ex: by Aurosoft Tecnologia
    'showSubtitle' => false,
])

@php
    $version = config('brand.asset_version', '1');
    $iconUrl = asset(config('brand.assets.icon_svg', 'brand/icon.svg')).'?v='.$version;
    $companyDarkUrl = asset(config('brand.assets.logo_dark_svg', 'brand/logo-dark.svg')).'?v='.$version;
    $companyLightUrl = asset(config('brand.assets.logo_light_svg', 'brand/logo-light.svg')).'?v='.$version;

    $iconSizes = [
        'xs' => 'h-7 w-7',
        'sm' => 'h-9 w-9',
        'md' => 'h-10 w-10',
        'lg' => 'h-12 w-12',
        'xl' => 'h-16 w-16',
    ];

    $textSizes = [
        'xs' => 'text-sm',
        'sm' => 'text-base',
        'md' => 'text-lg',
        'lg' => 'text-xl',
        'xl' => 'text-2xl',
    ];

    $companyHeights = [
        'xs' => 'h-6',
        'sm' => 'h-7',
        'md' => 'h-8',
        'lg' => 'h-10',
        'xl' => 'h-12',
    ];

    $iconSizeClass = $iconSizes[$size] ?? $iconSizes['md'];
    $textSizeClass = $textSizes[$size] ?? $textSizes['md'];
    $companyHeightClass = $companyHeights[$size] ?? $companyHeights['md'];

    $badgeToneClass = $badgeTone === 'sky'
        ? 'bg-sky-500/15 text-sky-300 border border-sky-400/30'
        : 'bg-amber-500/15 text-amber-300 border border-amber-400/30';

    $resolvedSubtitle = $subtitle ?? ($showSubtitle ? config('brand.tagline', 'by Aurosoft Tecnologia') : null);
@endphp

@if ($variant === 'icon')
    <img
        src="{{ $iconUrl }}"
        alt="{{ config('brand.product_name', 'AuroBarber') }}"
        {{ $attributes->merge(['class' => $iconSizeClass.' shrink-0 object-contain select-none']) }}
    />
@elseif ($variant === 'company')
    @if ($theme === 'light')
        <img
            src="{{ $companyLightUrl }}"
            alt="{{ config('brand.company_name', 'Aurosoft Tecnologia') }}"
            {{ $attributes->merge(['class' => $companyHeightClass.' w-auto object-contain select-none']) }}
        />
    @elseif ($theme === 'auto')
        <img
            src="{{ $companyLightUrl }}"
            alt="{{ config('brand.company_name', 'Aurosoft Tecnologia') }}"
            {{ $attributes->merge(['class' => $companyHeightClass.' w-auto object-contain select-none dark:hidden']) }}
        />
        <img
            src="{{ $companyDarkUrl }}"
            alt="{{ config('brand.company_name', 'Aurosoft Tecnologia') }}"
            {{ $attributes->merge(['class' => $companyHeightClass.' w-auto object-contain select-none hidden dark:block']) }}
        />
    @else
        <img
            src="{{ $companyDarkUrl }}"
            alt="{{ config('brand.company_name', 'Aurosoft Tecnologia') }}"
            {{ $attributes->merge(['class' => $companyHeightClass.' w-auto object-contain select-none']) }}
        />
    @endif
@else
    <div {{ $attributes->merge(['class' => 'inline-flex items-center gap-3 min-w-0 select-none']) }}>
        <img
            src="{{ $iconUrl }}"
            alt="{{ config('brand.product_name', 'AuroBarber') }}"
            class="{{ $iconSizeClass }} shrink-0 object-contain drop-shadow-[0_6px_14px_rgba(245,158,11,0.28)]"
        />
        <div class="min-w-0 leading-tight">
            <div class="flex items-center gap-2">
                <span class="{{ $textSizeClass }} font-black tracking-tight {{ $theme === 'light' ? 'text-slate-900' : ($theme === 'auto' ? 'text-slate-900 dark:text-white' : 'text-white') }}">
                    {{ config('brand.product_prefix', 'Auro') }}<span class="text-amber-500 dark:text-amber-400">{{ config('brand.product_suffix', 'Barber') }}</span>
                </span>
                @if (filled($badge))
                    <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[10px] font-mono font-bold uppercase tracking-wider {{ $badgeToneClass }}">
                        {{ $badge }}
                    </span>
                @endif
            </div>
            @if (filled($resolvedSubtitle))
                <span class="block text-[11px] font-medium {{ $theme === 'light' ? 'text-slate-500' : ($theme === 'auto' ? 'text-slate-500 dark:text-slate-400' : 'text-slate-400') }}">
                    {{ $resolvedSubtitle }}
                </span>
            @endif
        </div>
    </div>
@endif
