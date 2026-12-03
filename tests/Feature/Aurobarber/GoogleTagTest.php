<?php

declare(strict_types=1);

use App\Models\Barbershop;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renderiza a tag do Google exatamente uma vez logo apos head nas paginas do site', function (string $uri) {
    $response = $this->get($uri);

    $response->assertOk();

    $html = (string) $response->getContent();
    $scriptTag = '<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-PP9RF2SG"></script>';

    expect(substr_count($html, $scriptTag))->toBe(1)
        ->and($html)->toContain("gtag('js', new Date());")
        ->and(preg_match('/<head>\s*<script async src="https:\/\/www\.googletagmanager\.com\/gtm\.js\?id=GTM-PP9RF2SG"><\/script>/', $html))
        ->toBe(1);
})->with([
    'landing page' => ['/'],
    'cadastro trial' => ['/comecar'],
    'termos de uso' => ['/termos'],
    'privacidade' => ['/privacidade'],
    'login admin' => ['/admin/login'],
]);

it('renderiza a tag do Google na vitrine publica da barbearia e na entrada da demo', function () {
    $shop = Barbershop::create([
        'name' => 'Barbearia Tag Test',
        'slug' => 'tag-test',
        'is_active' => true,
        'schema_name' => 'tenant_tag_test',
    ]);

    $this->artisan('aurobarber:seed-demo-barbershop --reset')->assertSuccessful();

    foreach (["/{$shop->slug}", '/demo/painel'] as $uri) {
        $html = (string) $this->get($uri)->assertOk()->getContent();
        $scriptTag = '<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-PP9RF2SG"></script>';

        expect(substr_count($html, $scriptTag))->toBe(1)
            ->and(preg_match('/<head>\s*<script async src="https:\/\/www\.googletagmanager\.com\/gtm\.js\?id=GTM-PP9RF2SG"><\/script>/', $html))
            ->toBe(1);
    }
});

it('omite a tag do Google quando o ID nao esta configurado', function () {
    config()->set('services.google_tag.id', '');

    $html = (string) $this->get('/termos')->assertOk()->getContent();

    expect($html)->not->toContain('googletagmanager.com/gtm.js');
});
