@php
    $defaultSeoTitle = 'AuroBarber | Sistema para Barbearia e Agendamento Online';
    $defaultMetaDescription = 'Organize a agenda, comissões de barbeiros e fluxo de caixa da sua barbearia em um só sistema. Conheça o AuroBarber online.';

    $rawTitle = trim((string) ($page->title ?? ''));
    if ($rawTitle === '') {
        $seoTitle = $defaultSeoTitle;
    } elseif (str_contains(mb_strtolower($rawTitle), 'aurobarber')) {
        $seoTitle = $rawTitle;
    } else {
        $seoTitle = $rawTitle . ' | AuroBarber';
    }

    $seoDescription = filled($page->meta_description) ? (string) $page->meta_description : $defaultMetaDescription;
    $canonicalUrl = url('/' . ltrim($page->slug === '/' ? '' : (string) $page->slug, '/'));
    $ogImage = !empty($page->og_image) ? asset('storage/' . $page->og_image) : asset(config('brand.assets.og_image', 'brand/google-brand-logo.png'));

    $faqItems = [];
    foreach (($page->content ?? []) as $contentBlock) {
        if (($contentBlock['type'] ?? null) === 'faq_accordion' && !empty($contentBlock['data']['faqs']) && is_array($contentBlock['data']['faqs'])) {
            foreach ($contentBlock['data']['faqs'] as $faq) {
                if (!empty($faq['question']) && !empty($faq['answer'])) {
                    $faqItems[] = [
                        '@type' => 'Question',
                        'name' => (string) $faq['question'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => (string) $faq['answer'],
                        ],
                    ];
                }
            }
        }
    }

    $lowestPlanPrice = $activeSaasPlans->min('price');
    $publishedTestimonials = collect($publishedTestimonials ?? []);
    $aggregateRating = $publishedTestimonials->isNotEmpty() ? [
        '@type' => 'AggregateRating',
        'ratingValue' => number_format((float) $publishedTestimonials->avg('rating'), 1, '.', ''),
        'ratingCount' => $publishedTestimonials->count(),
        'bestRating' => '5',
        'worstRating' => '1',
    ] : null;

    $jsonLdGraph = [
        [
            '@type' => 'Organization',
            'name' => 'AuroBarber by Aurosoft Tecnologia',
            'url' => url('/'),
            'logo' => asset(config('brand.assets.og_image', 'brand/google-brand-logo.png')),
        ],
        array_filter([
            '@type' => 'SoftwareApplication',
            'name' => 'AuroBarber',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web, Android, iOS',
            'url' => $canonicalUrl,
            'description' => $seoDescription,
            'inLanguage' => 'pt-BR',
            'aggregateRating' => $aggregateRating,
            'offers' => $lowestPlanPrice !== null ? [
                '@type' => 'Offer',
                'priceCurrency' => 'BRL',
                'price' => number_format((float) $lowestPlanPrice, 2, '.', ''),
                'availability' => 'https://schema.org/InStock',
            ] : null,
        ]),
    ];

    if ($faqItems !== []) {
        $jsonLdGraph[] = [
            '@type' => 'FAQPage',
            'mainEntity' => $faqItems,
        ];
    }

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => $jsonLdGraph,
    ];
@endphp

<x-layouts.app
    :title="$seoTitle"
    :hidePwaInstall="true"
    bodyClass="bg-zinc-950 text-zinc-100 font-sans antialiased selection:bg-amber-500 selection:text-zinc-950 min-h-screen flex flex-col justify-between"
>
    <x-slot:head>
        <meta name="description" content="{{ $seoDescription }}">
        <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">

        @if(!empty($page->meta_keywords))
            <meta name="keywords" content="{{ $page->meta_keywords }}">
        @else
            <meta name="keywords" content="sistema para barbearia, agendamento online barbearia, cálculo automático de comissões barbeiro, controle financeiro barbearia, caixa diário barbearia, software gestão barbearia, aurobarber">
        @endif

        <meta name="author" content="Aurosoft Tecnologia">
        <link rel="canonical" href="{{ $canonicalUrl }}">

        <!-- Open Graph / WhatsApp -->
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:title" content="{{ $seoTitle }}">
        <meta property="og:description" content="{{ $seoDescription }}">
        <meta property="og:image" content="{{ $ogImage }}">
        <meta property="og:locale" content="pt_BR">
        <meta property="og:site_name" content="AuroBarber">

        <!-- Twitter Card -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $seoTitle }}">
        <meta name="twitter:description" content="{{ $seoDescription }}">
        <meta name="twitter:image" content="{{ $ogImage }}">

        <!-- Dados Estruturados (Schema.org JSON-LD) -->
        <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    </x-slot:head>

    <div x-data="{
        leadModalOpen: false,
        tenantModalOpen: false,
        activeShowcaseTab: 'agenda',
        calcCutsPerDay: 18,
        calcAvgTicket: 45,
        faqOpen: 1,
        selectedPlanName: '',
        selectedPlanId: null
    }">
        {{-- Navbar Superior --}}
        <x-landing-navbar :activeBarbershops="$activeBarbershops" />

        <main id="main-content">
            @php
                $hasExplicitTestimonialsBlock = collect($page->content ?? [])
                    ->contains(fn ($b): bool => str_replace('_', '-', (string) ($b['type'] ?? '')) === 'testimonials');
            @endphp

            @forelse($page->content ?? [] as $block)
                @php
                    $blockType = str_replace('_', '-', (string) ($block['type'] ?? ''));
                    $blockData = $block['data'] ?? [];
                @endphp
                @if(view()->exists("components.blocks.{$blockType}"))
                    <x-dynamic-component
                        :component="'blocks.' . $blockType"
                        :data="$blockData"
                        :plans="$activeSaasPlans"
                        :barbershops="$activeBarbershops"
                        :testimonials="$publishedTestimonials"
                    />
                @endif
            @empty
                <section class="py-32 text-center">
                    <div class="max-w-2xl mx-auto px-4">
                        <h1 class="text-3xl font-black text-white">{{ $page->title }}</h1>
                        <p class="text-slate-400 mt-4">Esta página está em construção ou não possui seções configuradas no CMS.</p>
                    </div>
                </section>
            @endforelse

            @if (! $hasExplicitTestimonialsBlock && $publishedTestimonials->isNotEmpty())
                <x-blocks.testimonials :testimonials="$publishedTestimonials" />
            @endif
        </main>

        {{-- Footer --}}
        <x-landing-footer />

        {{-- Modais --}}
        <x-landing-lead-modal
            :activeSaasPlans="$activeSaasPlans"
            :commercialWhatsapp="$commercialWhatsapp"
        />

        <x-landing-barbershop-modal
            :activeBarbershops="$activeBarbershops"
        />
    </div>
</x-layouts.app>
