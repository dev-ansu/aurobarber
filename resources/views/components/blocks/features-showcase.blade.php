@props([
    'data' => [],
])

@php
    $badge = $data['section_badge'] ?? 'Tour Real por Dentro do Sistema';
    $title = $data['title'] ?? 'Veja o AuroBarber funcionando na prática';
    $subtitle = $data['subtitle'] ?? 'Navegue pelas abas abaixo e clique em qualquer tela para ampliar. Prints reais do sistema em operação — do agendamento online ao DRE mensal.';

    $defaultTabs = [
        [
            'icon' => '📅',
            'tab_label' => 'Agenda Diária',
            'badge' => 'Adeus Furos e Confusão na Recepção',
            'title' => 'Agenda em Grade Dinâmica por Barbeiro',
            'description' => 'Controle toda a barbearia em uma tela limpa e rápida. Visualize agendamentos por cadeira, faça encaixes de balcão, abra comandas e conclua atendimentos em segundos.',
            'benefits' => [
                'Cores por status em tempo real (Confirmado, Em atendimento, Concluído)',
                'Encaixe rápido, bloqueio recorrente e lista de espera inteligente',
                'Checkout integrado com pagamento dividido, produtos e fidelidade',
            ],
            'url_preview' => 'aurobarber.com.br/admin/sua-barbearia/daily-schedule',
            'image' => 'screenshots/daily_schedule.png',
        ],
        [
            'icon' => '📱',
            'tab_label' => 'Vitrine & Agendamento',
            'badge' => 'Seu Link Exclusivo na Bio do Instagram',
            'title' => 'Página White-Label que Agenda Sozinha 24h',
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
            'icon' => '💰',
            'tab_label' => 'Comissões da Equipe',
            'badge' => 'Transparência Total • Lei do Salão Parceiro',
            'title' => 'Fechamento de Comissões sem Planilhas',
            'description' => 'Esqueça contas manuais no sábado à noite. O AuroBarber calcula automaticamente a comissão de cada barbeiro por serviço e produto, gera recibo e lança a saída no caixa.',
            'benefits' => [
                'Cálculo automático por profissional (serviços + produtos vendidos)',
                'Liquidação em 1 clique com opção de sangria automática no caixa do dia',
                'Barbeiro acompanha apenas a própria agenda e suas próprias comissões',
            ],
            'url_preview' => 'aurobarber.com.br/admin/sua-barbearia/commissions-page',
            'image' => 'screenshots/team_payments.png',
        ],
        [
            'icon' => '🧾',
            'tab_label' => 'Fechamento de Caixa',
            'badge' => 'Dinheiro, PIX e Cartão Conferidos no Centavo',
            'title' => 'Caixa Diário & PDV Integrados',
            'description' => 'Acompanhe entradas, vendas avulsas de produtos, sangrias e suprimentos em tempo real, com quebra automática por forma de pagamento para fechar o dia sem furo.',
            'benefits' => [
                'Resumo instantâneo por PIX, Dinheiro, Crédito e Débito',
                'Registro rápido de sangrias, suprimentos e despesas do balcão',
                'Integração automática com atendimentos concluídos e vendas do PDV',
            ],
            'url_preview' => 'aurobarber.com.br/admin/sua-barbearia/cash-register-page',
            'image' => 'screenshots/fechamento_caixa.png',
        ],
        [
            'icon' => '📊',
            'tab_label' => 'DRE Mensal & Lucro',
            'badge' => 'Visão de Dono em 1 Clique',
            'title' => 'DRE Mensal Simplificado com Lucro Líquido Real',
            'description' => 'Saiba exatamente quanto entrou, quanto saiu em comissões, custo de produtos e despesas fixas — com comparativo do mês anterior e impressão em A4/PDF.',
            'benefits' => [
                'Receita Bruta − Comissões − CMV − Despesas = Lucro Líquido Real',
                'Comparativo automático com o mês anterior e margem percentual',
                'Exportação CSV e relatório A4 pronto para impressão ou PDF',
            ],
            'url_preview' => 'aurobarber.com.br/admin/sua-barbearia/dre-mensal',
            'image' => 'screenshots/mensal_dre.png',
        ],
        [
            'icon' => '💬',
            'tab_label' => 'WhatsApp Automático',
            'badge' => 'Reduza Faltas Sem Mandar Mensagem Manual',
            'title' => 'Confirmações, Lembretes e Alertas no WhatsApp',
            'description' => 'Conecte o WhatsApp da sua barbearia por QR Code e automatize confirmação na hora do agendamento, lembrete antes do corte, pedido de avaliação e resumo diário do dono.',
            'benefits' => [
                'Lembrete automático com botão de confirmação/reagendamento em 1 clique',
                'Parabéns automático de aniversário e resgate de clientes sumidos',
                'Resumo noturno de faturamento e alerta matinal financeiro/estoque',
            ],
            'url_preview' => 'aurobarber.com.br/admin/sua-barbearia/whatsapp-automacoes',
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

        return [
            'id' => 'tab_'.$index,
            'icon' => (string) ($item['icon'] ?? '✨'),
            'tab_label' => (string) ($item['tab_label'] ?? \Illuminate\Support\Str::limit((string) ($item['title'] ?? 'Tela '.($index + 1)), 24)),
            'badge' => (string) ($item['badge'] ?? ''),
            'title' => (string) ($item['title'] ?? ''),
            'description' => (string) ($item['description'] ?? ''),
            'benefits' => is_array($item['benefits'] ?? null) ? $item['benefits'] : [],
            'url_preview' => (string) ($item['url_preview'] ?? 'aurobarber.com.br'),
            'image_url' => $resolvedImage,
        ];
    })->all();
@endphp

<section
    id="recursos"
    class="py-20 sm:py-28 bg-slate-950 border-b border-slate-800/80 relative"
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
        <div class="text-center max-w-3xl mx-auto mb-10 sm:mb-14">
            <span class="text-xs font-bold text-amber-400 uppercase tracking-widest">{{ $badge }}</span>
            <h2 class="text-2xl sm:text-4xl font-black text-white mt-1.5 tracking-tight">
                {{ $title }}
            </h2>
            <p class="text-sm sm:text-base text-slate-400 mt-3 leading-relaxed">
                {{ $subtitle }}
            </p>
        </div>

        {{-- Seletor de Abas do Tour Real --}}
        <div class="flex flex-wrap items-center justify-center gap-2 mb-8">
            @foreach ($tabs as $tab)
                <button
                    type="button"
                    @click="activeTab = '{{ $tab['id'] }}'"
                    :class="activeTab === '{{ $tab['id'] }}' ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/25 border-amber-400' : 'bg-slate-900/90 text-slate-300 border-slate-800 hover:bg-slate-800 hover:text-white'"
                    class="px-4 py-2.5 rounded-xl border font-bold text-xs transition cursor-pointer flex items-center gap-2 active:scale-95"
                >
                    <span>{{ $tab['icon'] }}</span>
                    <span>{{ $tab['tab_label'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- Painel Interativo com Print Real + Moldura + Zoom --}}
        <div class="rounded-3xl border border-slate-800 bg-slate-900/60 p-5 sm:p-8 lg:p-10 shadow-2xl">
            @foreach ($tabs as $tab)
                <div
                    x-show="activeTab === '{{ $tab['id'] }}'"
                    x-cloak
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center"
                >
                    <div class="lg:col-span-5 space-y-4">
                        @if ($tab['badge'] !== '')
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/10 border border-amber-500/20 text-amber-400 text-xs font-bold">
                                <span>{{ $tab['icon'] }}</span>
                                <span>{{ $tab['badge'] }}</span>
                            </div>
                        @endif

                        <h3 class="text-2xl sm:text-3xl font-black text-white leading-tight">
                            {{ $tab['title'] }}
                        </h3>

                        <p class="text-sm text-slate-300 leading-relaxed">
                            {{ $tab['description'] }}
                        </p>

                        @if (! empty($tab['benefits']))
                            <ul class="space-y-2.5 text-xs sm:text-sm text-slate-300 pt-2">
                                @foreach ($tab['benefits'] as $benefit)
                                    <li class="flex items-start gap-2.5">
                                        <span class="text-emerald-400 font-bold mt-0.5 shrink-0">✓</span>
                                        <span>{{ $benefit }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="lg:col-span-7">
                        @if ($tab['image_url'])
                            <div class="rounded-2xl border border-slate-700/80 bg-slate-950 shadow-2xl shadow-black/60 overflow-hidden ring-1 ring-white/5">
                                <div class="flex items-center justify-between gap-2 px-3.5 py-2 bg-slate-900/95 border-b border-slate-800">
                                    <div class="flex items-center gap-1.5">
                                        <span class="h-2.5 w-2.5 rounded-full bg-rose-500/80"></span>
                                        <span class="h-2.5 w-2.5 rounded-full bg-amber-400/80"></span>
                                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-500/80"></span>
                                    </div>
                                    <span class="hidden sm:inline-block truncate max-w-[320px] rounded-md bg-slate-950 border border-slate-800 px-2.5 py-0.5 text-[10px] font-mono text-slate-400">
                                        {{ $tab['url_preview'] }}
                                    </span>
                                    <button
                                        type="button"
                                        @click="openLightbox(@js($tab['image_url']), @js($tab['title']))"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-700 bg-slate-950 px-2 py-0.5 text-[10px] font-semibold text-slate-300 hover:text-amber-300 hover:border-amber-500/40 transition cursor-pointer"
                                    >
                                        <span>🔍</span>
                                        <span>Ampliar</span>
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    @click="openLightbox(@js($tab['image_url']), @js($tab['title']))"
                                    class="block w-full bg-slate-950 cursor-zoom-in group overflow-hidden"
                                    aria-label="Ampliar imagem: {{ $tab['title'] }}"
                                >
                                    <img
                                        src="{{ $tab['image_url'] }}"
                                        alt="{{ $tab['title'] }} — Print real do AuroBarber"
                                        class="w-full h-auto object-contain transition duration-300 group-hover:scale-[1.015]"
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
            @click.self="closeLightbox()"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 p-3 sm:p-6 backdrop-blur-sm"
        >
            <div class="relative max-w-6xl w-full">
                <div class="flex items-center justify-between gap-4 mb-3">
                    <span class="text-xs sm:text-sm font-bold text-white truncate" x-text="lightboxTitle"></span>
                    <button
                        type="button"
                        @click="closeLightbox()"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900/90 border border-slate-700 px-3.5 py-1.5 text-xs font-bold text-white hover:border-amber-500 cursor-pointer shrink-0"
                    >
                        <span>✕ Fechar</span>
                    </button>
                </div>
                <img
                    :src="lightboxSrc"
                    :alt="lightboxTitle"
                    class="w-full max-h-[84vh] object-contain rounded-2xl border border-slate-700 shadow-2xl bg-slate-950"
                >
            </div>
        </div>
    </template>
</section>
