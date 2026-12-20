<?php

declare(strict_types=1);

use App\Filament\Saas\Resources\SatisfactionSurveys\SaasSatisfactionSurveyResource;
use App\Models\Barbershop;
use App\Models\Page;
use App\Models\SaasSatisfactionSurvey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows client to answer satisfaction survey via unique token and prevents duplicate submission', function (): void {
    $shop = Barbershop::create([
        'name' => 'Barbearia Marinho',
        'slug' => 'marinho',
        'city' => 'Fortaleza / CE',
        'whatsapp' => '85999998888',
        'is_active' => true,
    ]);

    $survey = SaasSatisfactionSurvey::create([
        'barbershop_id' => $shop->id,
        'barbershop_name' => $shop->name,
        'city' => $shop->city,
        'respondent_name' => 'Maria Marinho',
        'respondent_role' => 'Proprietária',
    ]);

    expect($survey->token)->not->toBeEmpty()
        ->and($survey->whatsappInviteUrl())->toContain('api.whatsapp.com/send');

    $this->get(route('saas.survey.show', ['token' => $survey->token]))
        ->assertOk()
        ->assertSee('Barbearia Marinho')
        ->assertSee('Enviar Avaliação');

    // Envia avaliação com consentimento LGPD
    $this->post(route('saas.survey.submit', ['token' => $survey->token]), [
        'rating' => 5,
        'comment' => 'O AuroBarber organizou 100% da nossa agenda e comissões pelo celular!',
        'respondent_name' => 'Maria Marinho',
        'respondent_role' => 'Proprietária',
        'allow_public_display' => '1',
        'website_url' => '',
    ])->assertRedirect(route('saas.survey.show', ['token' => $survey->token]));

    $survey->refresh();
    expect($survey->status)->toBe(SaasSatisfactionSurvey::STATUS_ANSWERED)
        ->and($survey->rating)->toBe(5)
        ->and($survey->allow_public_display)->toBeTrue()
        ->and($survey->canBePublished())->toBeTrue();

    // Tentativa de reenvio duplicado não sobrescreve a avaliação original
    $this->post(route('saas.survey.submit', ['token' => $survey->token]), [
        'rating' => 1,
        'comment' => 'Tentativa duplicada',
        'respondent_name' => 'Outro',
    ])->assertRedirect(route('saas.survey.show', ['token' => $survey->token]));

    expect($survey->fresh()->rating)->toBe(5);
});

it('only displays published LGPD-consented testimonials on the landing page and injects AggregateRating JSON-LD', function (): void {
    $shop = Barbershop::create([
        'name' => 'Barbearia Real',
        'slug' => 'barbearia-real',
        'city' => 'Recife / PE',
        'is_active' => true,
    ]);

    Page::updateOrCreate(
        ['slug' => '/'],
        [
            'title' => 'AuroBarber Home',
            'is_published' => true,
            'content' => [],
        ]
    );

    // Respondida mas ainda NÃO publicada -> não aparece na landing
    $answeredOnly = SaasSatisfactionSurvey::create([
        'barbershop_id' => $shop->id,
        'barbershop_name' => $shop->name,
        'city' => $shop->city,
        'respondent_name' => 'Ana Pendente',
        'rating' => 5,
        'comment' => 'Depoimento ainda em moderação',
        'allow_public_display' => true,
        'status' => SaasSatisfactionSurvey::STATUS_ANSWERED,
        'answered_at' => now(),
    ]);

    // Publicada mas SEM consentimento LGPD -> não aparece na landing
    SaasSatisfactionSurvey::create([
        'barbershop_id' => $shop->id,
        'barbershop_name' => $shop->name,
        'respondent_name' => 'Carlos Sem LGPD',
        'rating' => 5,
        'comment' => 'Nao autorizou exibir',
        'allow_public_display' => false,
        'status' => SaasSatisfactionSurvey::STATUS_PUBLISHED,
        'answered_at' => now(),
        'published_at' => now(),
    ]);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Depoimento ainda em moderação')
        ->assertDontSee('Nao autorizou exibir')
        ->assertDontSee('AggregateRating');

    // Ao aprovar e publicar, aparece na landing page e no JSON-LD AggregateRating
    $answeredOnly->update([
        'status' => SaasSatisfactionSurvey::STATUS_PUBLISHED,
        'published_at' => now(),
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Depoimento ainda em moderação')
        ->assertSee('Ana Pendente')
        ->assertSee('Cliente Verificado')
        ->assertSee('AggregateRating');
});

it('restricts SaasSatisfactionSurveyResource access strictly to master_admin', function (): void {
    $owner = User::factory()->create(['name' => 'Dono Comum', 'role' => 'owner']);
    $master = User::factory()->create(['name' => 'Master Admin', 'role' => 'master_admin']);

    $this->actingAs($owner);
    expect(SaasSatisfactionSurveyResource::canViewAny())->toBeFalse();

    $this->actingAs($master);
    expect(SaasSatisfactionSurveyResource::canViewAny())->toBeTrue();
});

it('shows discreet pending survey banner in tenant panel for owner only and hides once answered', function (): void {
    $shop = Barbershop::create([
        'name' => 'Barbearia Banner',
        'slug' => 'barbearia-banner',
        'is_active' => true,
        'license_status' => 'active',
        'license_expires_at' => now()->addMonths(3),
    ]);

    $owner = User::factory()->create([
        'name' => 'Dono Banner',
        'role' => 'owner',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $owner->barbershops()->attach($shop->id, ['role' => 'owner', 'is_primary' => true]);

    $barber = User::factory()->create([
        'name' => 'Barbeiro Banner',
        'role' => 'barber',
        'barbershop_id' => $shop->id,
        'is_active' => true,
    ]);
    $barber->barbershops()->attach($shop->id, ['role' => 'barber']);

    $survey = SaasSatisfactionSurvey::create([
        'barbershop_id' => $shop->id,
        'barbershop_name' => $shop->name,
        'title' => 'Conte sua experiência com o AuroBarber!',
    ]);

    // Dono vê o banner discreto no painel
    $this->actingAs($owner)
        ->get($shop->panelUrl())
        ->assertOk()
        ->assertSee('Conte sua experiência com o AuroBarber!')
        ->assertSee('Avaliar agora');

    // Barbeiro restrito NÃO vê o banner
    $this->flushSession();
    $this->actingAs($barber)
        ->get($shop->panelUrl('daily-schedule'))
        ->assertOk()
        ->assertDontSee('Conte sua experiência com o AuroBarber!');

    // Após respondida, some automaticamente para o dono
    $survey->update([
        'status' => SaasSatisfactionSurvey::STATUS_ANSWERED,
        'rating' => 5,
        'answered_at' => now(),
    ]);

    $this->flushSession();
    $this->actingAs($owner)
        ->get($shop->panelUrl())
        ->assertOk()
        ->assertDontSee('Conte sua experiência com o AuroBarber!');
});
