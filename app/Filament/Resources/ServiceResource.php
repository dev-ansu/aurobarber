<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceResource\Pages;
use App\Models\Barbershop;
use App\Models\Service;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-scissors';

    protected static string|\UnitEnum|null $navigationGroup = 'Serviços';

    protected static ?string $navigationLabel = 'Catálogo de Serviços';

    protected static ?string $modelLabel = 'Serviço';

    protected static ?string $pluralModelLabel = 'Serviços';

    public static function canViewAny(): bool
    {
        return ! auth()->user()?->isRestrictedBarber();
    }

    public static function getEloquentQuery(): Builder
    {
        $tenant = filament()->getTenant();
        $user = auth()->user();

        if (! $tenant instanceof Barbershop || ! $user?->canAccessTenant($tenant)) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        return parent::getEloquentQuery()
            ->where('services.barbershop_id', $tenant->getKey());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Serviço')
                    ->tabs([
                        Tab::make('Dados do Serviço')
                            ->icon('heroicon-o-scissors')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome do Serviço')
                                    ->required()
                                    ->placeholder('Ex: Corte Degradê, Barboterapia')
                                    ->maxLength(255)
                                    ->columnSpanFull(),

                                Forms\Components\Select::make('category')
                                    ->label('Categoria do Serviço')
                                    ->options([
                                        'cabelo' => 'Cabelo',
                                        'barba' => 'Barba',
                                        'combo' => 'Combo / Pacote',
                                        'tratamentos' => 'Tratamentos & Química',
                                    ])
                                    ->default('cabelo')
                                    ->columnSpanFull(),

                                Forms\Components\Textarea::make('description')
                                    ->label('Descrição do Serviço')
                                    ->placeholder('Descreva os detalhes e o que está incluso no atendimento')
                                    ->rows(3)
                                    ->columnSpanFull(),

                                Forms\Components\FileUpload::make('image_url')
                                    ->label('Foto do Serviço (Opcional)')
                                    ->image()
                                    ->disk('public')
                                    ->directory('services')
                                    ->maxSize(5120)
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                    ->imageEditor()
                                    ->disabled(fn (): bool => (bool) filament()->getTenant()?->isDemo())
                                    ->dehydrated(fn (): bool => ! (bool) filament()->getTenant()?->isDemo())
                                    ->helperText(fn (): string => filament()->getTenant()?->isDemo() ? 'Upload de imagens desativado no Modo Demonstração.' : 'Exibida na página pública de agendamento. Formatos JPG, PNG ou WebP (máximo 5 MB).')
                                    ->columnSpanFull(),

                                Forms\Components\Toggle::make('is_active')
                                    ->label('Disponível para Agendamento Online')
                                    ->default(true)
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Preço & Tempo')
                            ->icon('heroicon-o-clock')
                            ->schema([
                                Forms\Components\TextInput::make('price')
                                    ->label('Preço do Serviço (R$)')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->required()
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('duration_minutes')
                                    ->label('Duração Estimada (minutos)')
                                    ->numeric()
                                    ->default(30)
                                    ->suffix('minutos')
                                    ->helperText('Usado para calcular a grade de horários disponíveis sem sobreposição.')
                                    ->required()
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Split::make([
                    Tables\Columns\ImageColumn::make('image_url')
                        ->label('Foto')
                        ->disk('public')
                        ->circular()
                        ->defaultImageUrl(null)
                        ->grow(false),

                    Stack::make([
                        Tables\Columns\TextColumn::make('name')
                            ->label('Serviço')
                            ->searchable()
                            ->weight('bold'),

                        Tables\Columns\TextColumn::make('duration_minutes')
                            ->label('Duração')
                            ->size('xs')
                            ->color('gray')
                            ->suffix(' min')
                            ->sortable(),
                    ])->space(1),

                    Stack::make([
                        Tables\Columns\TextColumn::make('price')
                            ->label('Preço')
                            ->money('BRL')
                            ->weight('bold')
                            ->color('primary')
                            ->alignEnd()
                            ->sortable(),
                    ])->grow(false),
                ])->from('xs'),

                Panel::make([
                    Split::make([
                        Tables\Columns\TextColumn::make('category')
                            ->label('Categoria')
                            ->badge(),

                        Tables\Columns\IconColumn::make('is_active')
                            ->label('Ativo')
                            ->boolean(),
                    ])->from('md'),
                ])->collapsible(),
            ])
            ->actions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Editar'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }
}
