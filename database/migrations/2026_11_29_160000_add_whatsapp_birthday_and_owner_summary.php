<?php

declare(strict_types=1);

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $currentSchema = (string) (DB::selectOne('SELECT current_schema() AS s')?->s ?? 'public');
            if ($currentSchema !== 'public') {
                return;
            }
        }

        if (Schema::hasTable('barbershops')) {
            Schema::table('barbershops', function (Blueprint $table): void {
                if (! Schema::hasColumn('barbershops', 'whatsapp_auto_birthday')) {
                    $table->boolean('whatsapp_auto_birthday')->default(false)->after('whatsapp_send_rating');
                }
                if (! Schema::hasColumn('barbershops', 'whatsapp_daily_owner_summary')) {
                    $table->boolean('whatsapp_daily_owner_summary')->default(false)->after('whatsapp_auto_birthday');
                }
                if (! Schema::hasColumn('barbershops', 'whatsapp_owner_summary_last_sent_date')) {
                    $table->date('whatsapp_owner_summary_last_sent_date')->nullable()->after('whatsapp_daily_owner_summary');
                }
            });
        }

        // Atualiza a página inicial do CMS em produção (7 dias -> 14 dias + FAQ/Módulos de WhatsApp e Clube)
        if (Schema::hasTable('pages')) {
            $home = Page::query()->where('is_home', true)->first();
            if ($home && is_array($home->content_blocks)) {
                $blocks = $home->content_blocks;
                $changed = false;

                foreach ($blocks as &$block) {
                    $type = $block['type'] ?? null;

                    if ($type === 'faq_accordion' && isset($block['data']['faqs']) && is_array($block['data']['faqs'])) {
                        $hasWhatsAppFaq = false;
                        $hasClubFaq = false;

                        foreach ($block['data']['faqs'] as &$faq) {
                            $q = (string) ($faq['question'] ?? '');
                            if (str_contains(mb_strtolower($q), 'whatsapp')) {
                                $hasWhatsAppFaq = true;
                            }
                            if (str_contains(mb_strtolower($q), 'clube') || str_contains(mb_strtolower($q), 'assinatura')) {
                                $hasClubFaq = true;
                            }
                            if (str_contains($q, '7 dias')) {
                                $faq['question'] = str_replace('7 dias', '14 dias', $q);
                                $faq['answer'] = 'Clique em "Começar Teste Grátis", preencha os dados da sua barbearia e valide o código de 6 dígitos. Em menos de 3 minutos seu ambiente exclusivo fica pronto com link de agendamento, equipe e serviços para você testar tudo por 14 dias sem compromisso e sem cartão de crédito.';
                                $changed = true;
                            }
                        }
                        unset($faq);

                        if (! $hasWhatsAppFaq) {
                            array_splice($block['data']['faqs'], max(0, count($block['data']['faqs']) - 1), 0, [[
                                'question' => 'Como funciona a automação de WhatsApp do AuroBarber?',
                                'answer' => 'Você conecta o próprio WhatsApp da barbearia escaneando um QR Code direto no painel, sem pagar taxa por mensagem. O sistema envia automaticamente confirmação do agendamento (com link para o cliente reagendar ou cancelar), lembrete antes do horário para zerar faltas, pedido de avaliação 5 estrelas após o corte, parabéns automático para aniversariantes e resumo diário do faturamento no WhatsApp do dono.',
                            ]]);
                            $changed = true;
                        }

                        if (! $hasClubFaq) {
                            array_splice($block['data']['faqs'], max(0, count($block['data']['faqs']) - 1), 0, [[
                                'question' => 'Consigo criar um Clube de Assinatura mensal de cortes para meus clientes?',
                                'answer' => 'Sim! Você cria planos mensais (ex.: Corte Ilimitado ou 4 cortes/mês), vincula os assinantes e o caixa reconhece automaticamente quando o cliente é do clube — zerando a cobrança no balcão sem duplicar receita e preservando integralmente a comissão do barbeiro.',
                            ]]);
                            $changed = true;
                        }
                    }

                    if ($type === 'modules_grid' && isset($block['data']['modules']) && is_array($block['data']['modules'])) {
                        $hasWhatsAppMod = collect($block['data']['modules'])->contains(
                            fn ($m) => str_contains(mb_strtolower((string) ($m['title'] ?? '')), 'whatsapp')
                        );
                        if (! $hasWhatsAppMod) {
                            array_splice($block['data']['modules'], 1, 0, [[
                                'icon' => '💬',
                                'title' => 'WhatsApp Automático',
                                'tag' => 'Automação',
                                'description' => 'Conecte seu WhatsApp por QR Code para enviar confirmações, lembretes anti-falta, avaliação 5 estrelas, aniversariantes e resumo diário do dono.',
                            ]]);
                            $changed = true;
                        }
                    }
                }
                unset($block);

                if ($changed) {
                    $home->forceFill(['content_blocks' => $blocks])->saveQuietly();
                    Cache::forget('aurobarber_landing_cms');
                }
            }
        }
    }

    public function down(): void
    {
        // Não destrutiva em produção
    }
};
