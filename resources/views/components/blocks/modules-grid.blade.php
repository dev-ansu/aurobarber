@props([
    'data' => [],
])

@php
    $badge = $data['section_badge'] ?? 'Ecossistema Completo';
    $title = $data['title'] ?? 'Tudo o que sua barbearia precisa em uma única assinatura';
    $subtitle = $data['subtitle'] ?? 'Sem cobrança extra por módulo e sem taxas escondidas sobre os seus cortes.';
    $modules = $data['modules'] ?? [
        [
            'icon' => '📱',
            'title' => 'Página Pública & App PWA',
            'tag' => 'Agendamento',
            'description' => 'Link próprio White-Label com suas cores e logotipo, instalável na tela inicial do celular dos seus clientes.'
        ],
        [
            'icon' => '💬',
            'title' => 'WhatsApp Automático',
            'tag' => 'Automação',
            'description' => 'Conecte seu WhatsApp por QR Code para enviar confirmações, lembretes anti-falta, avaliação 5 estrelas, aniversariantes e resumo diário do dono.'
        ],
        [
            'icon' => '👑',
            'title' => 'Clube de Assinatura',
            'tag' => 'Receita Recorrente',
            'description' => 'Planos mensais de corte e barba com controle de limite, reconhecimento automático no checkout e comissão do barbeiro preservada.'
        ],
        [
            'icon' => '🎁',
            'title' => 'Fidelidade & Retenção Ativa',
            'tag' => 'Fidelização',
            'description' => 'Selos digitais automáticos, resgate em 1 clique de clientes sumidos (+15 a +60 dias) e parabéns automático para aniversariantes.'
        ],
        [
            'icon' => '💰',
            'title' => 'Comissões & Recibos',
            'tag' => 'Financeiro',
            'description' => 'Cálculo automático de comissões por barbeiro e emissão de recibo jurídico assinado para segurança trabalhista.'
        ],
        [
            'icon' => '🍺',
            'title' => 'Bar, Produtos & PDV',
            'tag' => 'Balcão',
            'description' => 'Controle de bebidas, pomadas e insumos com alerta de estoque baixo e lançamento direto na comanda do corte.'
        ],
        [
            'icon' => '🏦',
            'title' => 'Caixa Diário & Contas a Pagar',
            'tag' => 'Fluxo de Caixa',
            'description' => 'Abertura/fechamento de gaveta, pagamento dividido (PIX, Dinheiro, Cartão), despesas recorrentes e previsão de caixa.'
        ],
        [
            'icon' => '🛡️',
            'title' => 'Equipe Restrita & Segurança 2FA',
            'tag' => 'Segurança',
            'description' => 'Cada barbeiro vê apenas sua agenda e comissões no celular, com cargos por barbearia, LGPD e proteção 2FA.'
        ],
    ];
@endphp

<section id="modulos" class="py-20 sm:py-28 bg-slate-950 border-b border-slate-800/80 relative">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto mb-14">
            <span class="text-xs font-bold text-amber-400 uppercase tracking-widest">{{ $badge }}</span>
            <h2 class="text-2xl sm:text-4xl font-black text-white mt-1.5 tracking-tight">
                {{ $title }}
            </h2>
            <p class="text-sm sm:text-base text-slate-400 mt-3 leading-relaxed">
                {{ $subtitle }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($modules as $mod)
                <div class="rounded-2xl border border-slate-800/90 bg-slate-900/60 p-6 hover:border-amber-500/40 hover:bg-slate-900 transition-all duration-300 group">
                    <div class="h-12 w-12 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition-transform">
                        {{ $mod['icon'] ?? '✂️' }}
                    </div>
                    @if(!empty($mod['tag']))
                        <span class="text-[10px] font-bold uppercase tracking-wider text-amber-400/80 mb-1 block">
                            {{ $mod['tag'] }}
                        </span>
                    @endif
                    <h3 class="text-base font-bold text-white group-hover:text-amber-400 transition">
                        {{ $mod['title'] ?? '' }}
                    </h3>
                    <p class="text-xs text-slate-400 mt-2 leading-relaxed">
                        {{ $mod['description'] ?? '' }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>
</section>
