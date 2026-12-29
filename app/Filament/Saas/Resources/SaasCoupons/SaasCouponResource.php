<?php

declare(strict_types=1);

namespace App\Filament\Saas\Resources\SaasCoupons;

use App\Filament\Saas\Resources\SaasCoupons\Pages\ManageSaasCoupons;
use App\Models\Barbershop;
use App\Models\SaasCoupon;
use App\Models\SaasPlan;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Layout\Panel;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SaasCouponResource extends Resource
{
    protected static ?string $model = SaasCoupon::class;

    protected static bool $isScopedToTenant = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationLabel = 'Cupons & Condições';

    protected static ?string $modelLabel = 'Cupom';

    protected static ?string $pluralModelLabel = 'Cupons & Condições';

    protected static string|UnitEnum|null $navigationGroup = 'Cobrança de Licenças';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return auth()->user() instanceof User
            && auth()->user()->role === 'master_admin';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label('Código do Cupom')
                ->placeholder('Ex: MARINHO50, PRIMEIROMES')
                ->required()
                ->maxLength(40)
                ->unique(ignoreRecord: true)
                ->helperText('Convertido automaticamente para MAIÚSCULAS sem espaços.'),

            TextInput::make('name')
                ->label('Nome da Campanha / Condição')
                ->placeholder('Ex: Indicação do Marinho — 50% OFF no 1º mês')
                ->required()
                ->maxLength(120),

            Select::make('discount_type')
                ->label('Tipo de Benefício')
                ->options([
                    SaasCoupon::TYPE_PERCENT => 'Desconto Percentual (%)',
                    SaasCoupon::TYPE_FIXED => 'Desconto Fixo (R$)',
                    SaasCoupon::TYPE_TRIAL_DAYS => 'Dias Grátis Extras (+Dias)',
                ])
                ->default(SaasCoupon::TYPE_PERCENT)
                ->required(),

            TextInput::make('discount_value')
                ->label('Valor do Benefício')
                ->numeric()
                ->minValue(0.01)
                ->step(0.01)
                ->required()
                ->helperText('Informe % (ex: 50), R$ (ex: 30.00) ou quantidade de dias (ex: 15).'),

            TextInput::make('duration_months')
                ->label('Duração (meses)')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->placeholder('Opcional (ex: 1, 3)')
                ->helperText('Apenas informativo para controle comercial na nota do contrato.'),

            TextInput::make('max_uses')
                ->label('Limite Máximo de Usos')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->placeholder('Ilimitado'),

            Select::make('saas_plan_id')
                ->label('Restringir ao Plano (Opcional)')
                ->options(fn (): array => SaasPlan::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                ->placeholder('Qualquer plano')
                ->searchable()
                ->preload(),

            DateTimePicker::make('valid_from')
                ->label('Válido a partir de')
                ->nullable(),

            DateTimePicker::make('valid_until')
                ->label('Válido até')
                ->nullable(),

            Toggle::make('is_active')
                ->label('Cupom ativo')
                ->default(true),

            Textarea::make('description')
                ->label('Observações internas')
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('code')
                            ->label('Código')
                            ->fontFamily('mono')
                            ->weight('bold')
                            ->copyable()
                            ->copyMessage('Código copiado!')
                            ->searchable()
                            ->sortable(),

                        TextColumn::make('name')
                            ->label('Campanha')
                            ->size('xs')
                            ->color('gray')
                            ->searchable(),
                    ])->space(1),

                    Stack::make([
                        TextColumn::make('discount_value')
                            ->label('Benefício')
                            ->badge()
                            ->color('primary')
                            ->alignEnd()
                            ->formatStateUsing(fn (SaasCoupon $record): string => $record->formattedBenefit()),

                        TextColumn::make('is_active')
                            ->label('Status')
                            ->badge()
                            ->alignEnd()
                            ->formatStateUsing(fn (SaasCoupon $record): string => $record->isValidNow() ? 'Ativo' : 'Inativo/Expirado')
                            ->color(fn (SaasCoupon $record): string => $record->isValidNow() ? 'success' : 'gray'),
                    ])->space(1)->grow(false),
                ])->from('xs'),

                Panel::make([
                    Split::make([
                        Stack::make([
                            TextColumn::make('uses_count')
                                ->label('Usos')
                                ->size('xs')
                                ->color('gray')
                                ->formatStateUsing(fn (SaasCoupon $record): string => 'Usos: '.$record->uses_count.($record->max_uses ? "/{$record->max_uses}" : ' (ilimitado)')),

                            TextColumn::make('saasPlan.name')
                                ->label('Plano')
                                ->prefix('Plano: ')
                                ->size('xs')
                                ->color('gray')
                                ->placeholder('Qualquer plano'),
                        ])->space(1),

                        Stack::make([
                            TextColumn::make('valid_until')
                                ->label('Validade')
                                ->prefix('Válido até: ')
                                ->dateTime('d/m/Y H:i')
                                ->size('xs')
                                ->color('gray')
                                ->placeholder('Sem expiração'),

                            TextColumn::make('description')
                                ->label('Observação')
                                ->size('xs')
                                ->color('gray')
                                ->wrap()
                                ->placeholder('—'),
                        ])->space(1),
                    ])->from('md'),
                ])->collapsible(),
            ])
            ->filters([
                SelectFilter::make('discount_type')
                    ->label('Tipo')
                    ->options([
                        SaasCoupon::TYPE_PERCENT => 'Percentual (%)',
                        SaasCoupon::TYPE_FIXED => 'Valor Fixo (R$)',
                        SaasCoupon::TYPE_TRIAL_DAYS => 'Dias Grátis',
                    ]),
            ])
            ->recordActions([
                Action::make('apply_to_barbershop')
                    ->label('Aplicar em Barbearia')
                    ->tooltip('Aplicar cupom em uma barbearia')
                    ->iconButton()
                    ->icon('heroicon-m-sparkles')
                    ->color('success')
                    ->visible(fn (SaasCoupon $record): bool => $record->isValidNow())
                    ->modalHeading(fn (SaasCoupon $record): string => "Aplicar Cupom {$record->code}")
                    ->modalDescription(fn (SaasCoupon $record): string => "Benefício: {$record->formattedBenefit()}. A condição será aplicada imediatamente na barbearia escolhida e registrada nas notas contratuais.")
                    ->modalSubmitActionLabel('Aplicar Condição')
                    ->form([
                        Select::make('barbershop_id')
                            ->label('Barbearia')
                            ->options(fn (): array => Barbershop::query()
                                ->whereNull('parent_id')
                                ->where('slug', '!=', (string) config('demo.slug', 'demo'))
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->action(function (SaasCoupon $record, array $data): void {
                        if (! $record->isValidNow()) {
                            Notification::make()
                                ->title('Cupom inválido ou esgotado')
                                ->danger()
                                ->send();

                            return;
                        }

                        $barbershop = Barbershop::query()->with('saasPlan')->findOrFail((int) $data['barbershop_id']);
                        $summary = $record->applyToBarbershop($barbershop);

                        Notification::make()
                            ->title("Cupom {$record->code} aplicado em {$barbershop->name}!")
                            ->body($summary)
                            ->success()
                            ->send();
                    }),

                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])
                    ->tooltip('Mais ações')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->color('gray'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSaasCoupons::route('/'),
        ];
    }
}
