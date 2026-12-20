@props([
    'data' => [],
])

@php
    $badge = $data['section_badge'] ?? 'Antes e depois';
    $title = $data['title'] ?? 'Rotina no caderno vs. operação no AuroBarber';
    $subtitle = $data['subtitle'] ?? 'Compare o dia a dia de quem ainda depende de WhatsApp manual ou aplicativos com taxa por corte frente à previsibilidade do AuroBarber.';
    $items = $data['items'] ?? [
        [
            'feature' => 'Agendamento pelo Cliente',
            'traditional_value' => 'Mensagens infinitas no WhatsApp, cliente desiste por demora no retorno',
            'aurobarber_value' => 'Link White-Label no Instagram, agendamento em 30 segundos 24h por dia',
        ],
        [
            'feature' => 'Taxas sobre Faturamento',
            'traditional_value' => 'Apps tradicionais cobram 10% a 20% sobre cada serviço ou cliente agendado',
            'aurobarber_value' => '0% de taxa por corte ou Pix. 100% do dinheiro da bancada fica no seu bolso',
        ],
        [
            'feature' => 'Fechamento de Comissões',
            'traditional_value' => 'Caderno rasurado, desconfiança de barbeiro e horas de cálculos no sábado',
            'aurobarber_value' => 'Cálculo automático em 1 clique com recibo jurídico impresso/assinado',
        ],
        [
            'feature' => 'Privacidade da Equipe',
            'traditional_value' => 'Barbeiros vendo o caixa geral da barbearia ou faturamento dos colegas',
            'aurobarber_value' => 'Visão restrita no celular: cada profissional só vê sua agenda e seu extrato',
        ],
        [
            'feature' => 'Consumo de Bar & Produtos',
            'traditional_value' => 'Cervejas sumindo da geladeira e pomadas vendidas sem registro na comanda',
            'aurobarber_value' => 'Comanda integrada ao corte com baixa imediata no estoque e markup de lucro',
        ],
        [
            'feature' => 'Confirmação e Lembretes',
            'traditional_value' => 'Clientes esquecem o horário e deixam a cadeira vazia gerando prejuízo',
            'aurobarber_value' => 'WhatsApp automático conectado por QR Code: confirmação, lembrete anti-falta e avaliação 5 estrelas',
        ],
        [
            'feature' => 'Retenção & Clube Mensal',
            'traditional_value' => 'Cartão de papel que o cliente perde e receita imprevisível todo mês',
            'aurobarber_value' => 'Clube de Assinatura recorrente, fidelidade digital, parabéns automático e resgate de sumidos',
        ],
    ];
@endphp

<section id="comparativo" class="py-20 sm:py-28 bg-zinc-950 border-b border-white/[0.07]">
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

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Coluna 1: O Jeito Antigo --}}
            <div
                x-data="abReveal(0)"
                :class="shown ? 'is-visible' : ''"
                class="ab-reveal rounded-2xl border border-white/[0.07] bg-zinc-900/40 p-7 sm:p-8 space-y-6"
            >
                <div class="pb-5 border-b border-white/[0.06]">
                    <span class="text-[11px] font-semibold uppercase tracking-[0.14em] text-zinc-500">Modelo tradicional</span>
                    <h3 class="text-lg font-bold text-zinc-200 mt-1">WhatsApp manual, caderno ou apps com taxa</h3>
                </div>

                <ul class="space-y-4">
                    @foreach($items as $item)
                        <li class="flex items-start gap-3 text-xs text-zinc-400 leading-relaxed">
                            <svg class="w-4 h-4 text-zinc-600 shrink-0 mt-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                <path d="M4.5 4.5l7 7m0-7-7 7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                            </svg>
                            <div>
                                <strong class="text-zinc-300 font-semibold block mb-0.5">{{ $item['feature'] }}</strong>
                                {{ $item['traditional_value'] }}
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Coluna 2: Com o AuroBarber --}}
            <div
                x-data="abReveal(90)"
                :class="shown ? 'is-visible' : ''"
                class="ab-reveal rounded-2xl border border-amber-500/35 bg-zinc-900/80 p-7 sm:p-8 space-y-6 relative overflow-hidden shadow-xl shadow-black/40"
            >
                <div class="absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-amber-600 via-amber-400 to-amber-600"></div>

                <div class="pb-5 border-b border-white/[0.08]">
                    <span class="text-[11px] font-semibold uppercase tracking-[0.14em] text-amber-400">Com o AuroBarber</span>
                    <h3 class="text-lg font-bold text-white mt-1">Operação padronizada, sem taxa por corte</h3>
                </div>

                <ul class="space-y-4">
                    @foreach($items as $item)
                        <li class="flex items-start gap-3 text-xs text-zinc-300 leading-relaxed">
                            <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                <path d="M3.5 8.5 6.5 11.5 12.5 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <div>
                                <strong class="text-white font-semibold block mb-0.5">{{ $item['feature'] }}</strong>
                                {{ $item['aurobarber_value'] }}
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>
