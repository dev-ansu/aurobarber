@props([
    'data' => [],
])

@php
    $badge = $data['section_badge'] ?? 'Por dentro do sistema';
    $title = $data['title'] ?? 'Veja o AuroBarber funcionando na prática';
    $subtitle = $data['subtitle'] ?? 'Navegue pelas abas abaixo e clique em qualquer tela para ampliar. Prints reais do sistema em operação — do agendamento online ao DRE mensal.';

    $defaultTabs = [
        [
            'tab_label' => 'Agenda Diária',
            'badge' => 'Controle da recepção',
            'title' => 'Agenda em grade dinâmica por barbeiro',
            'description' => 'Controle toda a barbearia em uma tela limpa e rápida. Visualize agendamentos por cadeira, faça encaixes de balcão, abra comandas e conclua atendimentos em segundos.',
            'benefits' => [
                'Cores por status em tempo real (Confirmado, Em atendimento, Concluído)',
                'Encaixe rápido, bloqueio recorrente e lista de espera inteligente',
                'Checkout integrado com pagamento dividido, produtos e fidelidade',
            ],
            'url_preview' => 'suabarbearia.aurobarber.com.br/1/daily-schedule',
            'image' => 'screenshots/daily_schedule.png',
        ],
        [
            'tab_label' => 'Vitrine & Agendamento',
            'badge' => 'Link na bio do Instagram',
            'title' => 'Página White-Label que agenda sozinha 24h',
            'description' => 'Seu cliente acessa suabarbearia.aurobarber.com.br, escolhe serviço, barbeiro e horário em menos de 30 segundos — sem criar senha e com opção de instalar como App no celular.',
            'benefits' => [
                'Subdomínio próprio (suabarbearia.aurobarber.com.br) com sua logo e cores',
                'Vitrine de serviços, produtos, equipe, Clube de Assinatura e avaliações',
                'Portal Meus Agendamentos para o cliente confirmar ou remarcar sozinho',
            ],
            'url_preview' => 'suabarbearia.aurobarber.com.br',
            'image' => 'screenshots/public_view.png',
        ],
        [
            'tab_label' => 'Comissões',
            'badge' => 'Lei do Salão Parceiro',
            'title' => 'Fechamento de comissões sem planilhas',
            'description' => 'Esqueça contas manuais no sábado à noite. O AuroBarber calcula automaticamente a comissão de cada barbeiro por serviço e produto, gera recibo e lança a saída no caixa.',
            'benefits' => [
                'Cálculo automático por profissional (serviços + produtos vendidos)',
                'Liquidação em 1 clique com opção de sangria automática no caixa do dia',
                'Barbeiro acompanha apenas a própria agenda e suas próprias comissões',
            ],
            'url_preview' => 'suabarbearia.aurobarber.com.br/1/commissions-page',
            'image' => 'screenshots/team_payments.png',
        ],
        [
            'tab_label' => 'Caixa & PDV',
            'badge' => 'PIX, dinheiro e cartão no centavo',
            'title' => 'Caixa diário e venda de balcão integrados',
            'description' => 'Acompanhe entradas, vendas avulsas de produtos, sangrias e suprimentos em tempo real, com quebra automática por forma de pagamento para fechar o dia sem furo.',
            'benefits' => [
                'Resumo instantâneo por PIX, Dinheiro, Crédito e Débito',
                'Registro rápido de sangrias, suprimentos e despesas do balcão',
                'Integração automática com atendimentos concluídos e vendas do PDV',
            ],
            'url_preview' => 'suabarbearia.aurobarber.com.br/1/cash-register-page',
            'image' => 'screenshots/fechamento_caixa.png',
        ],
        [
            'tab_label' => 'DRE Mensal',
            'badge' => 'Visão de dono',
            'title' => 'DRE simplificado com lucro líquido real',
            'description' => 'Saiba exatamente quanto entrou, quanto saiu em comissões, custo de produtos e despesas fixas — com comparativo do mês anterior e impressão em A4/PDF.',
            'benefits' => [
                'Receita Bruta − Comissões − CMV − Despesas = Lucro Líquido Real',
                'Comparativo automático com o mês anterior e margem percentual',
                'Exportação CSV e relatório A4 pronto para impressão ou PDF',
            ],
            'url_preview' => 'suabarbearia.aurobarber.com.br/1/dre-mensal',
            'image' => 'screenshots/mensal_dre.png',
        ],
        [
            'tab_label' => 'WhatsApp',
            'badge' => 'Automação anti-falta',
            'title' => 'Confirmações, lembretes e alertas no WhatsApp',
            'description' => 'Conecte o WhatsApp da sua barbearia por QR Code e automatize confirmação na hora do agendamento, lembrete antes do corte, pedido de avaliação e resumo diário do dono.',
            'benefits' => [
                'Lembrete automático com botão de confirmação/reagendamento em 1 clique',
                'Parabéns automático de aniversário e resgate de clientes sumidos',
                'Resumo noturno de faturamento e alerta matinal financeiro/estoque',
            ],
            'url_preview' => 'suabarbearia.aurobarber.com.br/1/whatsapp-automacoes',
            'image' => 'screenshots/whatsapp.png',
        ],
    ];

    $cmsFeatures = ! empty($data['features']) && is_array($data['features']) ? $data['features'] : [];
    $cmsHasAnyImage = collect($cmsFeatures)->contains(fn (mixed $item): bool => is_array($item) && filled($item['image'] ?? null));
    $rawFeatures = $cmsHasAnyImage ? $cmsFeatures : $defaultTabs;

    $tabs = collect($rawFeatures)->values()->map(function (array $item, int $index) use ($defaultTabs): array {
        $rawImage = (string) ($item['image'] ?? ($defaultTabs[$index]['image'] ?? ''));
        $resolvedImage = null;

        if ($rawImage !== '') {
            if (str_starts_with($rawImage, 'http://') || str_starts_with($rawImage, 'https://')) {
                $resolvedImage = $rawImage;
            } elseif (str_starts_with($rawImage, 'screenshots/') || str_starts_with($rawImage, 'brand/') || str_starts_with($rawImage, 'images/')) {
                $resolvedImage = asset($rawImage);
            } else {
                $resolvedImage = asset('storage/'.ltrim($rawImage, '/'));
            }
        }

        $cleanUrl = (string) ($item['url_preview'] ?? ($defaultTabs[$index]['url_preview'] ?? 'suabarbearia.aurobarber.com.br/1'));
        $cleanUrl = str_replace('aurobarber.com.br/admin/sua-barbearia', 'suabarbearia.aurobarber.com.br/1', $cleanUrl);

        return [
            'id' => 'tab_'.$index,
            'tab_label' => (string) ($item['tab_label'] ?? \Illuminate\Support\Str::limit((string) ($item['title'] ?? 'Tela '.($index + 1)), 24)),
            'badge' => trim((string) preg_replace('/^[\p{So}\p{Cs}\s]+/u', '', (string) ($item['badge'] ?? ''))),
            'title' => (string) ($item['title'] ?? ''),
            'description' => (string) ($item['description'] ?? ''),
            'benefits' => is_array($item['benefits'] ?? null) ? $item['benefits'] : [],
            'url_preview' => $cleanUrl,
            'image_url' => $resolvedImage,
        ];
    })->all();
@endphp

<section
    id="recursos"
    class="py-20 sm:py-28 bg-zinc-950 border-b border-white/[0.07] relative"
    x-data="{
        activeTab: 'tab_0',
        lightboxSrc: null,
        lightboxTitle: '',
        openLightbox(src, title) {
            this.lightboxSrc = src;
            this.lightboxTitle = title || '';
        },
        closeLightbox() {
            this.lightboxSrc = null;
            this.lightboxTitle = '';
        }
    }"
    @keydown.escape.window="closeLightbox()"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div
            x-data="abReveal(0)"
            :class="shown ? 'is-visible' : ''"
            class="ab-reveal max-w-3xl mb-10 sm:mb-12"
        >
            <div class="inline-flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.16em] text-amber-400/90">
                <span class="h-px w-6 bg-amber-400/80" aria-hidden="true"></span>
                <span>{{ $badge }}</span>
            </div>
            <h2 class="text-2xl sm:text-4xl font-extrabold text-white mt-3 tracking-[-0.025em]">
                {{ $title }}
            </h2>
            <p class="text-sm sm:text-base text-zinc-400 mt-3 leading-relaxed">
                {{ $subtitle }}
            </p>
        </div>

        {{-- Seletor de Abas estilo Segmented Bar --}}
        <div class="flex flex-wrap items-center gap-1.5 p-1.5 rounded-xl bg-zinc-900/90 border border-white/[0.07] w-fit max-w-full mb-8">
            @foreach ($tabs as $tab)
                <button
                    type="button"
                    @click="activeTab = '{{ $tab['id'] }}'"
                    :class="activeTab === '{{ $tab['id'] }}'
                        ? 'bg-amber-500 text-zinc-950 font-bold shadow-sm'
                        : 'text-zinc-400 hover:text-zinc-100 hover:bg-white/[0.04] font-medium'"
                    class="px-3.5 py-2 rounded-lg text-xs transition-all duration-200 cursor-pointer whitespace-nowrap"
                >
                    {{ $tab['tab_label'] }}
                </button>
            @endforeach
        </div>

        {{-- Painel Interativo --}}
        <div
            x-data="abReveal(80)"
            :class="shown ? 'is-visible' : ''"
            class="ab-reveal rounded-2xl border border-white/[0.08] bg-zinc-900/50 p-5 sm:p-8 lg:p-10"
        >
            @foreach ($tabs as $tab)
                <div
                    x-show="activeTab === '{{ $tab['id'] }}'"
                    x-cloak
                    x-transition:enter="transition ease-out duration-250"
                    x-transition:enter-start="opacity-0 translate-y-1.5"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center"
                >
                    <div class="lg:col-span-5 space-y-4">
                        @if ($tab['badge'] !== '')
                            <span class="inline-block text-[11px] font-semibold uppercase tracking-[0.14em] text-amber-400">
                                {{ $tab['badge'] }}
                            </span>
                        @endif

                        <h3 class="text-2xl sm:text-3xl font-extrabold text-white tracking-[-0.02em] leading-tight">
                            {{ $tab['title'] }}
                        </h3>

                        <p class="text-sm text-zinc-400 leading-relaxed">
                            {{ $tab['description'] }}
                        </p>

                        @if (! empty($tab['benefits']))
                            <ul class="space-y-2.5 text-xs sm:text-sm text-zinc-300 pt-2">
                                @foreach ($tab['benefits'] as $benefit)
                                    <li class="flex items-start gap-2.5">
                                        <svg class="w-4 h-4 text-amber-400 mt-0.5 shrink-0" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>{{ $benefit }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="lg:col-span-7">
                        @if ($tab['image_url'])
                            <div class="rounded-xl border border-white/10 bg-zinc-950 shadow-2xl shadow-black/60 overflow-hidden">
                                <div class="flex items-center justify-between gap-2 px-3.5 py-2 bg-zinc-900/95 border-b border-white/[0.06]">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-400 shrink-0"></span>
                                        <span class="truncate text-[10px] font-mono text-zinc-400">
                                            {{ $tab['url_preview'] }}
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        @click="openLightbox(@js($tab['image_url']), @js($tab['title']))"
                                        class="inline-flex items-center gap-1 rounded-md border border-white/10 bg-zinc-950 px-2 py-0.5 text-[10px] font-medium text-zinc-300 hover:text-amber-300 hover:border-amber-500/40 transition-colors cursor-pointer shrink-0"
                                    >
                                        <svg class="w-3 h-3" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                            <path d="M10 2.5h3.5V6M6 13.5H2.5V10M13.5 2.5 9.25 6.75M2.5 13.5l4.25-4.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>Ampliar</span>
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    @click="openLightbox(@js($tab['image_url']), @js($tab['title']))"
                                    class="block w-full bg-zinc-950 cursor-zoom-in group overflow-hidden"
                                    aria-label="Ampliar imagem: {{ $tab['title'] }}"
                                >
                                    <img
                                        src="{{ $tab['image_url'] }}"
                                        alt="{{ $tab['title'] }} — Print real do AuroBarber"
                                        class="w-full h-auto object-contain transition-transform duration-500 ease-out group-hover:scale-[1.015]"
                                        loading="lazy"
                                    >
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Lightbox Tela Cheia --}}
    <template x-teleport="body">
        <div
            x-show="lightboxSrc"
            x-cloak
            x-transition.opacity.duration.200ms
            @click.self="closeLightbox()"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 p-3 sm:p-6 backdrop-blur-sm"
        >
            <div class="relative max-w-6xl w-full">
                <div class="flex items-center justify-between gap-4 mb-3">
                    <span class="text-xs sm:text-sm font-semibold text-white truncate" x-text="lightboxTitle"></span>
                    <button
                        type="button"
                        @click="closeLightbox()"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-zinc-900/90 border border-white/15 px-3.5 py-1.5 text-xs font-semibold text-white hover:border-amber-500 transition-colors cursor-pointer shrink-0"
                    >
                        <span>Fechar (ESC)</span>
                    </button>
                </div>
                <img
                    :src="lightboxSrc"
                    :alt="lightboxTitle"
                    class="w-full max-h-[84vh] object-contain rounded-xl border border-white/10 shadow-2xl bg-zinc-950"
                >
            </div>
        </div>
    </template>
</section>
