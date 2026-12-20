@props([
    'data' => [],
])

@php
    $badge = $data['section_badge'] ?? 'Tudo integrado';
    $title = $data['title'] ?? 'Da agenda no Instagram ao fechamento do caixa';
    $subtitle = $data['subtitle'] ?? 'Sem cobrança extra por módulo e sem taxas escondidas sobre os seus cortes.';
    $modules = $data['modules'] ?? [
        [
            'title' => 'Página Pública & App PWA',
            'tag' => 'Agendamento',
            'description' => 'Link próprio White-Label com suas cores e logotipo, instalável na tela inicial do celular dos seus clientes.',
        ],
        [
            'title' => 'WhatsApp Automático',
            'tag' => 'Automação',
            'description' => 'Conecte seu WhatsApp por QR Code para enviar confirmações, lembretes anti-falta, avaliação 5 estrelas, aniversariantes e resumo diário do dono.',
        ],
        [
            'title' => 'Clube de Assinatura',
            'tag' => 'Receita Recorrente',
            'description' => 'Planos mensais de corte e barba com controle de limite, reconhecimento automático no checkout e comissão do barbeiro preservada.',
        ],
        [
            'title' => 'Fidelidade & Retenção Ativa',
            'tag' => 'Fidelização',
            'description' => 'Selos digitais automáticos, resgate em 1 clique de clientes sumidos (+15 a +60 dias) e parabéns automático para aniversariantes.',
        ],
        [
            'title' => 'Comissões & Recibos',
            'tag' => 'Financeiro',
            'description' => 'Cálculo automático de comissões por barbeiro e emissão de recibo jurídico assinado para segurança trabalhista.',
        ],
        [
            'title' => 'Bar, Produtos & PDV',
            'tag' => 'Balcão',
            'description' => 'Controle de bebidas, pomadas e insumos com alerta de estoque baixo e lançamento direto na comanda do corte.',
        ],
        [
            'title' => 'Caixa Diário & Contas a Pagar',
            'tag' => 'Fluxo de Caixa',
            'description' => 'Abertura/fechamento de gaveta, pagamento dividido (PIX, Dinheiro, Cartão), despesas recorrentes e previsão de caixa.',
        ],
        [
            'title' => 'Equipe Restrita & Segurança 2FA',
            'tag' => 'Segurança',
            'description' => 'Cada barbeiro vê apenas sua agenda e comissões no celular, com cargos por barbearia, LGPD e proteção 2FA.',
        ],
    ];
@endphp

<section id="modulos" class="py-20 sm:py-28 bg-zinc-900/40 border-b border-white/[0.07] relative">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div
            x-data="abReveal(0)"
            :class="shown ? 'is-visible' : ''"
            class="ab-reveal max-w-3xl mb-12 sm:mb-14"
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

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($modules as $index => $mod)
                <div
                    x-data="abReveal({{ ($index % 4) * 65 }})"
                    :class="shown ? 'is-visible' : ''"
                    class="ab-reveal rounded-2xl border border-white/[0.07] bg-zinc-950/80 p-6 hover:border-amber-500/35 hover:bg-zinc-900/90 transition-all duration-300 group flex flex-col justify-between"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-5">
                            <span class="text-[11px] font-mono text-zinc-500 group-hover:text-amber-400/90 transition-colors">
                                {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                            </span>
                            @if(!empty($mod['tag']))
                                <span class="text-[10px] font-semibold uppercase tracking-[0.12em] text-amber-400/80">
                                    {{ $mod['tag'] }}
                                </span>
                            @endif
                        </div>

                        <h3 class="text-[15px] font-bold text-white group-hover:text-amber-300 transition-colors leading-snug">
                            {{ $mod['title'] ?? '' }}
                        </h3>

                        <p class="text-xs text-zinc-400 mt-2.5 leading-relaxed">
                            {{ $mod['description'] ?? '' }}
                        </p>
                    </div>

                    <div class="mt-5 h-px w-8 bg-white/10 group-hover:w-14 group-hover:bg-amber-400/70 transition-all duration-300"></div>
                </div>
            @endforeach
        </div>
    </div>
</section>
