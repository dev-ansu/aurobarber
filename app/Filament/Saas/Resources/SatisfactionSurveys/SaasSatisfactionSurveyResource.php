<?php

declare(strict_types=1);

namespace App\Filament\Saas\Resources\SatisfactionSurveys;

use App\Filament\Saas\Resources\SatisfactionSurveys\Pages\ManageSaasSatisfactionSurveys;
use App\Models\Barbershop;
use App\Models\SaasSatisfactionSurvey;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SaasSatisfactionSurveyResource extends Resource
{
    protected static ?string $model = SaasSatisfactionSurvey::class;

    protected static bool $isScopedToTenant = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationLabel = 'Pesquisas de Satisfação';

    protected static ?string $modelLabel = 'Pesquisa de Satisfação';

    protected static ?string $pluralModelLabel = 'Pesquisas de Satisfação';

    protected static string|UnitEnum|null $navigationGroup = 'SaaS Master';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return auth()->user() instanceof User
            && auth()->user()->role === 'master_admin';
    }

    public static function getNavigationBadge(): ?string
    {
        $answeredCount = SaasSatisfactionSurvey::query()
            ->where('status', SaasSatisfactionSurvey::STATUS_ANSWERED)
            ->count();

        return $answeredCount > 0 ? (string) $answeredCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('barbershop_id')
                ->label('Barbearia Cliente')
                ->options(fn (): array => Barbershop::query()
                    ->where('slug', '!=', (string) config('demo.slug', 'demo'))
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(function ($state, Set $set): void {
                    if (! $state) {
                        return;
                    }
                    $shop = Barbershop::query()->with('owner')->find($state);
                    if (! $shop) {
                        return;
                    }
                    $set('barbershop_name', $shop->name);
                    $set('city', $shop->city);
                    if ($shop->owner?->name) {
                        $set('respondent_name', $shop->owner->name);
                    }
                    $set('respondent_role', 'Proprietário(a)');
                })
                ->helperText('Ao selecionar a barbearia, os dados de exibição e o WhatsApp de convite são preenchidos automaticamente.')
                ->columnSpanFull(),

            TextInput::make('title')
                ->label('Pergunta / Título da Pesquisa')
                ->default('Como está sua experiência com o AuroBarber?')
                ->required()
                ->maxLength(160)
                ->columnSpanFull(),

            TextInput::make('respondent_name')
                ->label('Nome do Responsável')
                ->placeholder('Ex: Maria Silva')
                ->maxLength(120),

            TextInput::make('respondent_role')
                ->label('Cargo / Papel')
                ->placeholder('Ex: Proprietária')
                ->default('Proprietário(a)')
                ->maxLength(120),

            TextInput::make('barbershop_name')
                ->label('Nome da Barbearia (exibição)')
                ->maxLength(150),

            TextInput::make('city')
                ->label('Cidade / UF')
                ->placeholder('Ex: Fortaleza / CE')
                ->maxLength(120),

            Select::make('rating')
                ->label('Nota (1 a 5 estrelas)')
                ->options([
                    5 => '⭐⭐⭐⭐⭐ (5)',
                    4 => '⭐⭐⭐⭐ (4)',
                    3 => '⭐⭐⭐ (3)',
                    2 => '⭐⭐ (2)',
                    1 => '⭐ (1)',
                ])
                ->nullable(),

            Select::make('status')
                ->label('Status')
                ->options([
                    SaasSatisfactionSurvey::STATUS_PENDING => 'Aguardando resposta',
                    SaasSatisfactionSurvey::STATUS_ANSWERED => 'Respondida (aguardando moderação)',
                    SaasSatisfactionSurvey::STATUS_PUBLISHED => 'Publicada na Landing Page',
                    SaasSatisfactionSurvey::STATUS_ARCHIVED => 'Arquivada',
                ])
                ->default(SaasSatisfactionSurvey::STATUS_PENDING)
                ->required(),

            Textarea::make('comment')
                ->label('Depoimento / Comentário')
                ->rows(3)
                ->maxLength(500)
                ->columnSpanFull(),

            Toggle::make('allow_public_display')
                ->label('Cliente autorizou exibição pública na Landing Page (LGPD)')
                ->default(false),

            Toggle::make('is_featured')
                ->label('Destacar primeiro na Landing Page')
                ->default(false),

            DateTimePicker::make('expires_at')
                ->label('Expiração do link (opcional)')
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('barbershop_name')
                            ->label('Barbearia')
                            ->weight('bold')
                            ->placeholder('Pesquisa Avulsa')
                            ->searchable(),

                        TextColumn::make('respondent_name')
                            ->label('Responsável')
                            ->size('xs')
                            ->color('gray')
                            ->placeholder('Aguardando preenchimento')
                            ->searchable(),
                    ])->space(1),

                    Stack::make([
                        TextColumn::make('rating')
                            ->label('Nota')
                            ->badge()
                            ->alignEnd()
                            ->color(fn (?int $state): string => $state >= 4 ? 'success' : ($state ? 'warning' : 'gray'))
                            ->formatStateUsing(fn (?int $state): string => $state ? str_repeat('★', $state)." ({$state}/5)" : 'Sem nota'),

                        TextColumn::make('status')
                            ->label('Status')
                            ->badge()
                            ->alignEnd()
                            ->formatStateUsing(fn (SaasSatisfactionSurvey $record): string => $record->statusLabel())
                            ->color(fn (SaasSatisfactionSurvey $record): string => $record->statusColor()),
                    ])->space(1)->grow(false),
                ])->from('xs'),

                Panel::make([
                    Stack::make([
                        TextColumn::make('comment')
                            ->label('Depoimento')
                            ->placeholder('Ainda não respondida.')
                            ->wrap(),

                        Split::make([
                            TextColumn::make('city')
                                ->label('Cidade')
                                ->prefix('Cidade: ')
                                ->placeholder('—'),

                            IconColumn::make('allow_public_display')
                                ->label('Autorizou LGPD')
                                ->boolean(),

                            IconColumn::make('is_featured')
                                ->label('Destaque')
                                ->boolean(),

                            TextColumn::make('answered_at')
                                ->label('Respondida em')
                                ->prefix('Respondida: ')
                                ->dateTime('d/m/Y H:i')
                                ->placeholder('—'),
                        ])->from('md'),
                    ])->space(2),
                ])->collapsible(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        SaasSatisfactionSurvey::STATUS_PENDING => 'Aguardando resposta',
                        SaasSatisfactionSurvey::STATUS_ANSWERED => 'Respondidas',
                        SaasSatisfactionSurvey::STATUS_PUBLISHED => 'Publicadas na Landing',
                        SaasSatisfactionSurvey::STATUS_ARCHIVED => 'Arquivadas',
                    ]),
            ])
            ->recordActions([
                Action::make('whatsapp_invite')
                    ->label('Enviar no WhatsApp')
                    ->tooltip('Enviar link da pesquisa pelo WhatsApp')
                    ->iconButton()
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->visible(fn (SaasSatisfactionSurvey $record): bool => $record->status === SaasSatisfactionSurvey::STATUS_PENDING && filled($record->whatsappInviteUrl()))
                    ->url(fn (SaasSatisfactionSurvey $record): string => (string) $record->whatsappInviteUrl())
                    ->openUrlInNewTab(),

                Action::make('copy_link')
                    ->label('Link da Pesquisa')
                    ->tooltip('Ver / Copiar link público da pesquisa')
                    ->iconButton()
                    ->icon('heroicon-o-link')
                    ->color('info')
                    ->modalHeading('Link da Pesquisa de Satisfação')
                    ->modalDescription('Envie este link para o responsável pela barbearia responder em menos de 15 segundos.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fechar')
                    ->form([
                        TextInput::make('survey_url')
                            ->label('Link exclusivo')
                            ->default(fn (SaasSatisfactionSurvey $record): string => $record->publicSurveyUrl())
                            ->readOnly()
                            ->columnSpanFull(),
                    ]),

                Action::make('publish')
                    ->label('Publicar na Landing')
                    ->tooltip('Aprovar e publicar na Landing Page')
                    ->iconButton()
                    ->icon('heroicon-o-globe-alt')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Publicar avaliação na Landing Page?')
                    ->modalDescription('Esta avaliação passará a aparecer como prova social verificada na página oficial do AuroBarber.')
                    ->visible(fn (SaasSatisfactionSurvey $record): bool => $record->canBePublished())
                    ->action(function (SaasSatisfactionSurvey $record): void {
                        $record->update([
                            'status' => SaasSatisfactionSurvey::STATUS_PUBLISHED,
                            'published_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Avaliação publicada na Landing Page!')
                            ->success()
                            ->send();
                    }),

                Action::make('unpublish')
                    ->label('Ocultar da Landing')
                    ->tooltip('Remover da Landing Page')
                    ->iconButton()
                    ->icon('heroicon-o-eye-slash')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (SaasSatisfactionSurvey $record): bool => $record->status === SaasSatisfactionSurvey::STATUS_PUBLISHED)
                    ->action(function (SaasSatisfactionSurvey $record): void {
                        $record->update([
                            'status' => SaasSatisfactionSurvey::STATUS_ANSWERED,
                            'published_at' => null,
                        ]);

                        Notification::make()
                            ->title('Avaliação removida da Landing Page.')
                            ->warning()
                            ->send();
                    }),

                EditAction::make()
                    ->iconButton()
                    ->tooltip('Editar'),

                DeleteAction::make()
                    ->iconButton()
                    ->tooltip('Excluir'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSaasSatisfactionSurveys::route('/'),
        ];
    }
}
