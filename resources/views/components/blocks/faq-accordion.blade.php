@props([
    'data' => [],
])

@php
    $badge = $data['section_badge'] ?? 'Dúvidas frequentes';
    $title = $data['title'] ?? 'Perguntas frequentes sobre o AuroBarber';
    $subtitle = $data['subtitle'] ?? 'Respostas diretas sobre implantação, taxas, WhatsApp e operação no celular.';
    $faqs = $data['faqs'] ?? [
        [
            'question' => 'O cliente precisa baixar algum aplicativo na Play Store ou Apple Store?',
            'answer' => 'Não! Esse é um dos maiores diferenciais do AuroBarber. O seu cliente acessa um link direto e leve (ex: suabarbearia.aurobarber.com.br), sem senha e sem atrito. Se quiser, ele pode instalar o atalho PWA direto no celular em 1 toque.',
        ],
        [
            'question' => 'O AuroBarber cobra porcentagem sobre meus cortes ou sobre agendamentos?',
            'answer' => 'Zero por cento! Você paga apenas a mensalidade fixa do plano escolhido. Todo o dinheiro dos cortes, Pix e comandas vai 100% direto para o caixa da sua barbearia.',
        ],
        [
            'question' => 'Os barbeiros conseguem ver o faturamento total da barbearia?',
            'answer' => 'Não. Ao ativar a Visão Restrita para o login do barbeiro, ele só consegue visualizar os agendamentos da própria cadeira e o valor das próprias comissões. Os relatórios gerenciais e o lucro total da barbearia são visíveis exclusivamente para você (dono ou gerente).',
        ],
        [
            'question' => 'Como funciona o cálculo de comissões e a segurança jurídica?',
            'answer' => 'Você define as porcentagens de comissão de serviços e produtos para cada profissional. O sistema calcula automaticamente o valor bruto, desconta vales ou adiantamentos e emite um recibo detalhado de prestação de serviços com base na Lei do Salão Parceiro para o profissional assinar.',
        ],
        [
            'question' => 'Consigo controlar a venda de bebidas, cervejas e pomadas?',
            'answer' => 'Sim! O AuroBarber conta com módulo de Comanda e Balcão completo. Enquanto o cliente corta o cabelo, você adiciona cervejas ou cosméticos na comanda dele, dando baixa em tempo real no seu estoque.',
        ],
        [
            'question' => 'Como funciona a automação de WhatsApp do AuroBarber?',
            'answer' => 'Você conecta o próprio WhatsApp da barbearia escaneando um QR Code direto no painel, sem pagar taxa por mensagem. O sistema envia automaticamente confirmação do agendamento (com link para o cliente reagendar ou cancelar), lembrete antes do horário para zerar faltas, pedido de avaliação 5 estrelas após o corte, parabéns automático para aniversariantes e resumo diário do faturamento no WhatsApp do dono.',
        ],
        [
            'question' => 'Consigo criar um Clube de Assinatura mensal de cortes para meus clientes?',
            'answer' => 'Sim! Você cria planos mensais (ex.: Corte Ilimitado ou 4 cortes/mês), vincula os assinantes e o caixa reconhece automaticamente quando o cliente é do clube — zerando a cobrança no balcão sem duplicar receita e preservando integralmente a comissão do barbeiro.',
        ],
        [
            'question' => 'Como funciona o teste grátis de 14 dias?',
            'answer' => 'Clique em "Começar Teste Grátis", preencha os dados da sua barbearia e valide o código de 6 dígitos. Em menos de 3 minutos seu ambiente exclusivo fica pronto com link de agendamento, equipe e serviços para você testar tudo por 14 dias sem compromisso e sem cartão de crédito.',
        ],
    ];
@endphp

<section id="faq" class="py-20 sm:py-28 bg-zinc-900/40 border-b border-white/[0.07]" x-data="{ openFaq: 0 }">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div
            x-data="abReveal(0)"
            :class="shown ? 'is-visible' : ''"
            class="ab-reveal max-w-2xl mb-12"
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

        <div class="divide-y divide-white/[0.08] border-y border-white/[0.08]">
            @foreach($faqs as $index => $faq)
                <div>
                    <button
                        type="button"
                        @click="openFaq = (openFaq === {{ $index }} ? null : {{ $index }})"
                        class="w-full py-5 text-left flex items-center justify-between gap-4 cursor-pointer group"
                        :aria-expanded="openFaq === {{ $index }}"
                    >
                        <span class="text-sm sm:text-base font-semibold text-zinc-100 group-hover:text-amber-300 transition-colors">
                            {{ $faq['question'] ?? '' }}
                        </span>
                        <svg
                            class="w-4 h-4 text-amber-400 transition-transform duration-200 shrink-0"
                            :class="openFaq === {{ $index }} ? 'rotate-45' : ''"
                            viewBox="0 0 16 16"
                            fill="none"
                            aria-hidden="true"
                        >
                            <path d="M8 3v10M3 8h10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <div
                        x-show="openFaq === {{ $index }}"
                        x-cloak
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="pb-5 pr-8 text-xs sm:text-sm text-zinc-400 leading-relaxed"
                    >
                        {!! nl2br(e($faq['answer'] ?? '')) !!}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
