<?php

declare(strict_types=1);

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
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

        if (! Schema::hasTable('pages')) {
            return;
        }

        $home = Page::query()->whereIn('slug', ['/', 'home'])->first();
        if (! $home) {
            return;
        }

        $blocks = is_array($home->content) ? $home->content : [];

        foreach ($blocks as &$block) {
            $type = $block['type'] ?? null;

            if ($type === 'hero' && isset($block['data']) && is_array($block['data'])) {
                $block['data']['title'] = 'Sistema Completo para Barbearia e Agendamento Online';
            }

            if ($type === 'features_showcase' && isset($block['data']) && is_array($block['data'])) {
                $block['data']['title'] = 'Agendamento online 24h pelo celular';
            }

            if ($type === 'modules_grid' && isset($block['data']) && is_array($block['data'])) {
                $block['data']['title'] = 'Cálculo automático de comissões por barbeiro';
            }

            if ($type === 'comparison_table' && isset($block['data']) && is_array($block['data'])) {
                $block['data']['title'] = 'Controle financeiro e caixa diário';
            }
        }
        unset($block);

        $home->forceFill([
            'title' => 'AuroBarber | Sistema para Barbearia e Agendamento Online',
            'meta_description' => 'Organize a agenda, comissões de barbeiros e fluxo de caixa da sua barbearia em um só sistema. Conheça o AuroBarber online.',
            'meta_keywords' => 'sistema para barbearia, agendamento online barbearia, cálculo automático de comissões barbeiro, controle financeiro barbearia, caixa diário barbearia, software gestão barbearia, aurobarber',
            'content' => $blocks,
        ])->save();

        Cache::forget('cms_page_'.md5('/'));
        Cache::forget('cms_page_'.md5('home'));
        Cache::forget('aurobarber_landing_cms');
    }

    public function down(): void
    {
        // Não destrutiva em produção
    }
};
