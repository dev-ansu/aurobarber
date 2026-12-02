<?php

declare(strict_types=1);

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

it('renderiza SEO on-page otimizado na landing page CMS com title, description, H1 unico, H2s e JSON-LD', function () {
    $response = $this->get('/');

    $response->assertOk();

    $html = (string) $response->getContent();

    $expectedTitle = 'AuroBarber | Sistema para Barbearia e Agendamento Online';
    $expectedDescription = 'Organize a agenda, comissões de barbeiros e fluxo de caixa da sua barbearia em um só sistema. Conheça o AuroBarber online.';

    expect(mb_strlen($expectedTitle))->toBeLessThanOrEqual(60)
        ->and(mb_strlen($expectedDescription))->toBeLessThanOrEqual(155)
        ->and($html)->toContain("<title>{$expectedTitle}</title>")
        ->and($html)->toContain('<meta name="description" content="'.$expectedDescription.'">')
        ->and($html)->toContain('<meta name="robots" content="index, follow')
        ->and($html)->toContain('<link rel="canonical"')
        ->and($html)->toContain('<meta property="og:title" content="'.$expectedTitle.'">')
        ->and($html)->toContain('<meta name="twitter:card" content="summary_large_image">')
        ->and($html)->toContain('"@type":"SoftwareApplication"')
        ->and($html)->toContain('"@type":"FAQPage"');

    // Garante exatamente um H1 com o termo principal
    preg_match_all('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $h1Matches);
    expect($h1Matches[1])->toHaveCount(1)
        ->and(trim(strip_tags($h1Matches[1][0])))->toBe('Sistema Completo para Barbearia e Agendamento Online');

    // Garante os H2 secundários com intenção de compra
    preg_match_all('/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $h2Matches);
    $h2Texts = array_map(fn (string $text): string => trim(preg_replace('/\s+/', ' ', strip_tags($text))), $h2Matches[1]);

    expect($h2Texts)->toContain('Agendamento online 24h pelo celular')
        ->and($h2Texts)->toContain('Cálculo automático de comissões por barbeiro')
        ->and($h2Texts)->toContain('Controle financeiro e caixa diário');
});

it('mantem o SEO on-page otimizado no fallback da landing quando nao ha pagina CMS', function () {
    Page::query()->delete();
    Cache::forget('cms_page_'.md5('/'));

    $html = (string) $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<title>AuroBarber | Sistema para Barbearia e Agendamento Online</title>')
        ->and($html)->toContain('Organize a agenda, comissões de barbeiros e fluxo de caixa da sua barbearia em um só sistema. Conheça o AuroBarber online.');

    preg_match_all('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $h1Matches);
    expect($h1Matches[1])->toHaveCount(1)
        ->and(trim(preg_replace('/\s+/', ' ', strip_tags($h1Matches[1][0]))))
        ->toBe('Sistema Completo para Barbearia e Agendamento Online');

    preg_match_all('/<h2\b[^>]*>(.*?)<\/h2>/is', $html, $h2Matches);
    $h2Texts = array_map(fn (string $text): string => trim(preg_replace('/\s+/', ' ', strip_tags($text))), $h2Matches[1]);

    expect($h2Texts)->toContain('Agendamento online 24h pelo celular')
        ->and($h2Texts)->toContain('Cálculo automático de comissões por barbeiro')
        ->and($h2Texts)->toContain('Controle financeiro e caixa diário');
});
