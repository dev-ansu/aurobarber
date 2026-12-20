<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CmsInitialContentSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql'
            && DB::selectOne('SELECT current_schema() AS schema')->schema !== 'public') {
            return;
        }

        Page::updateOrCreate(
            ['slug' => '/'],
            [
                'title' => 'AuroBarber | Sistema para Barbearia e Agendamento Online',
                'slug' => '/',
                'meta_description' => 'Organize a agenda, comissões de barbeiros e fluxo de caixa da sua barbearia em um só sistema. Conheça o AuroBarber online.',
                'meta_keywords' => 'sistema para barbearia, agendamento online barbearia, cálculo automático de comissões barbeiro, controle financeiro barbearia, caixa diário barbearia, software gestão barbearia, aurobarber',
                'og_image' => null,
                'is_published' => true,
                'content' => [
                    [
                        'type' => 'hero',
                        'data' => [
                            'section_badge' => 'WhatsApp Automático • Clube de Assinatura • Pronto em 3 Minutos',
                            'title' => 'Sistema Completo para Barbearia e Agendamento Online',
                            'subtitle' => 'Link exclusivo White-Label para seu cliente agendar em 30 segundos sem baixar nada, comanda com estoque de bar e cosméticos, cartão fidelidade automático e visão restrita individual no celular de cada barbeiro.',
                            'primary_cta_text' => 'Quero Implantar na Minha Barbearia',
                            'secondary_cta_text' => 'Ver Demonstração Interativa',
                            'secondary_cta_url' => '#recursos',
                            'highlight_metrics' => [
                                ['value' => '30 seg', 'label' => 'Agendamento Online s/ Senha'],
                                ['value' => '0% Taxa', 'label' => '100% do Pix e Caixa é Seu'],
                                ['value' => 'App PWA', 'label' => 'Instalável no Android & iPhone'],
                                ['value' => 'Recibo PJ', 'label' => 'Comissão com Validade Jurídica'],
                            ],
                        ],
                    ],
                    [
                        'type' => 'features_showcase',
                        'data' => [
                            'section_badge' => 'Tecnologia Desenhada para a Bancada',
                            'title' => 'Agendamento online 24h pelo celular',
                            'subtitle' => 'Navegue pelas abas e veja como o AuroBarber resolve desde o agendamento no Instagram até o fechamento das comissões no sábado à noite.',
                            'features' => [
                                [
                                    'badge' => '⚡ Agendamento Online',
                                    'title' => 'Link White-Label no Instagram e App PWA',
                                    'description' => 'O cliente escolhe o profissional, serviço e horário sem baixar apps pesados da loja.',
                                    'benefits' => [
                                        'Sem necessidade de senha ou cadastro longo',
                                        'Confirmação instantânea sem conflito de horários',
                                        'Sua logomarca e suas cores personalizadas',
                                    ],
                                ],
                                [
                                    'badge' => '⚖️ Lei Salão Parceiro',
                                    'title' => 'Comissões Automáticas & Recibo Jurídico',
                                    'description' => 'Fechamento semanal da folha em 1 clique com desconto de vales e recibo detalhado.',
                                    'benefits' => [
                                        'Porcentagem individual por profissional',
                                        'Abatimento automático de taxas e adiantamentos',
                                        'Proteção jurídica para o dono da barbearia',
                                    ],
                                ],
                                [
                                    'badge' => '🍺 Bar & Estoque',
                                    'title' => 'Comanda Integrada de Cervejas e Cosméticos',
                                    'description' => 'Lance bebidas e pomadas no corte do cliente com baixa automática de estoque.',
                                    'benefits' => [
                                        'Aumento imediato do ticket médio por cliente',
                                        'Alerta automático de estoque mínimo',
                                        'Fechamento unificado no PIX ou Cartão',
                                    ],
                                ],
                                [
                                    'badge' => '🎁 Máquina de Retorno',
                                    'title' => 'Cartão Fidelidade Digital & Clientes Sumidos',
                                    'description' => 'Selos automáticos e alerta para chamar no WhatsApp quem não corta há mais de 20 dias.',
                                    'benefits' => [
                                        'Zero papel ou carimbos que se perdem',
                                        'Alerta automático de aniversariantes do mês',
                                        'Retenção comprovada com resgates protegidos',
                                    ],
                                ],
                                [
                                    'badge' => '💈 Sigilo e Privacidade',
                                    'title' => 'Visão Restrita do Barbeiro no Celular',
                                    'description' => 'Cada colaborador acompanha apenas seus próprios agendamentos e comissões.',
                                    'benefits' => [
                                        'O barbeiro não vê o caixa geral da barbearia',
                                        'Bloqueio automático de relatórios estratégicos',
                                        'Apenas o gestor dá baixa e liquida pagamentos',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    [
                        'type' => 'modules_grid',
                        'data' => [
                            'section_badge' => 'Ecossistema Completo',
                            'title' => 'Cálculo automático de comissões por barbeiro',
                            'subtitle' => 'Sem cobrança extra por módulo e sem taxas escondidas sobre os seus cortes.',
                            'modules' => [
                                [
                                    'icon' => '📱',
                                    'title' => 'Página Pública & App PWA',
                                    'tag' => 'Agendamento',
                                    'description' => 'Link próprio White-Label com suas cores e logotipo, instalável na tela inicial do celular dos seus clientes.',
                                ],
                                [
                                    'icon' => '💰',
                                    'title' => 'Comissões & Recibos',
                                    'tag' => 'Financeiro',
                                    'description' => 'Cálculo automático de comissões por barbeiro e emissão de recibo jurídico assinado para segurança trabalhista.',
                                ],
                                [
                                    'icon' => '🍺',
                                    'title' => 'Bar, Produtos & Estoque',
                                    'tag' => 'Balcão',
                                    'description' => 'Controle de bebidas, pomadas e insumos com alerta de estoque baixo e lançamento direto na comanda do corte.',
                                ],
                                [
                                    'icon' => '🎁',
                                    'title' => 'Cartão Fidelidade & CRM',
                                    'tag' => 'Fidelização',
                                    'description' => 'Selos automáticos a cada visita, alerta de clientes sumidos há +20 dias e lista de aniversariantes do mês.',
                                ],
                                [
                                    'icon' => '💬',
                                    'title' => 'WhatsApp Automático',
                                    'tag' => 'Automação',
                                    'description' => 'Conecte seu WhatsApp por QR Code para enviar confirmações, lembretes anti-falta, avaliação 5 estrelas, aniversariantes e resumo diário do dono.',
                                ],
                                [
                                    'icon' => '👑',
                                    'title' => 'Clube de Assinatura',
                                    'tag' => 'Receita Recorrente',
                                    'description' => 'Planos mensais de corte e barba com controle de limite, reconhecimento automático no checkout e comissão do barbeiro preservada.',
                                ],
                                [
                                    'icon' => '🏦',
                                    'title' => 'Fechamento de Caixa Diário',
                                    'tag' => 'Fluxo de Caixa',
                                    'description' => 'Controle de abertura de gaveta, sangrias, suprimentos e conferência por PIX, Dinheiro, Crédito e Débito.',
                                ],
                                [
                                    'icon' => '🛡️',
                                    'title' => 'Segurança 2FA + LGPD',
                                    'tag' => 'Segurança',
                                    'description' => 'Autenticação em 2 fatores (App ou E-mail), acesso restrito por barbeiro e proteção LGPD nos dados de clientes.',
                                ],
                            ],
                        ],
                    ],
                    [
                        'type' => 'comparison_table',
                        'data' => [
                            'section_badge' => 'A Evolução da Sua Barbearia',
                            'title' => 'Controle financeiro e caixa diário',
                            'subtitle' => 'Compare a rotina de quem ainda depende de caderno ou aplicativos engessados versus a liberdade do AuroBarber Cloud.',
                            'items' => [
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
                            ],
                        ],
                    ],
                    [
                        'type' => 'roi_calculator',
                        'data' => [
                            'section_badge' => 'Simulador de Impacto Financeiro',
                            'title' => 'Quanto sua barbearia pode faturar a mais por ano?',
                            'subtitle' => 'Ajuste abaixo a média de atendimentos diários da sua barbearia e veja o ganho estimado com redução de faltas, retorno de clientes e comanda de produtos:',
                            'default_cuts_day' => 25,
                            'default_ticket' => 50,
                        ],
                    ],
                    [
                        'type' => 'pricing_plans',
                        'data' => [
                            'section_badge' => 'Investimento Acessível & Sem Pegadinhas',
                            'title' => 'Escolha o plano ideal para o momento da sua barbearia',
                            'subtitle' => 'Todos os planos incluem página pública de agendamento, atalho PWA, cartão fidelidade e suporte direto.',
                            'use_database_plans' => true,
                        ],
                    ],
                    [
                        'type' => 'partners_network',
                        'data' => [
                            'section_badge' => 'Rede de Barbearias Parceiras',
                            'title' => 'Barbearias de elite que confiam no AuroBarber',
                            'subtitle' => 'Conheça estabelecimentos que transformaram sua gestão e o atendimento aos seus clientes.',
                            'show_search' => true,
                        ],
                    ],
                    [
                        'type' => 'testimonials',
                        'data' => [
                            'section_badge' => 'Avaliações Reais de Barbearias',
                            'title' => 'Quem usa o AuroBarber no dia a dia recomenda',
                            'subtitle' => 'Feedback verificado de donos e equipes que gerenciam agenda, caixa e comissões pelo celular.',
                        ],
                    ],
                    [
                        'type' => 'faq_accordion',
                        'data' => [
                            'section_badge' => 'Tire suas dúvidas',
                            'title' => 'Perguntas frequentes sobre o AuroBarber',
                            'subtitle' => 'Tudo o que você precisa saber antes de transformar a gestão da sua barbearia.',
                            'faqs' => [
                                [
                                    'question' => 'O cliente precisa baixar algum aplicativo na Play Store ou Apple Store?',
                                    'answer' => 'Não! Esse é um dos maiores diferenciais do AuroBarber. O seu cliente acessa um link direto e exclusivo da sua barbearia (ex: suabarbearia.aurobarber.com.br), sem senha e sem atrito. Se quiser, ele pode instalar o App PWA direto no celular em 1 toque.',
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
                            ],
                        ],
                    ],
                    [
                        'type' => 'cta_banner',
                        'data' => [
                            'title' => 'Pronto para profissionalizar a gestão da sua barbearia?',
                            'subtitle' => 'Junte-se às barbearias que abandonaram as planilhas e o caderno para ter agenda cheia e controle financeiro total.',
                            'button_text' => 'Começar Teste Grátis Agora',
                            'secondary_button_text' => 'Tirar Dúvidas no WhatsApp',
                            'secondary_button_url' => null,
                        ],
                    ],
                ],
            ]
        );

        Cache::forget('cms_page_'.md5('/'));
    }
}
