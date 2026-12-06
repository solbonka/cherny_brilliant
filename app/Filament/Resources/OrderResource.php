<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $pluralModelLabel = 'Заказы';

    protected static ?string $modelLabel = 'Заказ';

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Заказы';

    protected static ?int $navigationSort = 0;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Контакты')
                    ->schema([
                        Forms\Components\TextInput::make('phone')
                            ->label('Телефон')
                            ->required()
                            ->tel()
                            ->maxLength(20),
                        Forms\Components\Placeholder::make('delivery_address_display')
                            ->label('Адрес доставки')
                            ->content(fn (?Order $record): string => $record?->delivery_address
                                ? implode(', ', array_filter([
                                    $record->delivery_address['postal_code'] ?? null,
                                    $record->delivery_address['city'] ?? null,
                                    $record->delivery_address['street'] ?? null,
                                    isset($record->delivery_address['house']) ? 'д. '.$record->delivery_address['house'] : null,
                                    ! empty($record->delivery_address['apartment']) ? 'кв. '.$record->delivery_address['apartment'] : null,
                                    $record->delivery_address['comment'] ?? null,
                                ]))
                                : 'Не указан')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Состав заказа')
                    ->schema([
                        Forms\Components\Textarea::make('items')
                            ->label('Состав заказа')
                            ->rows(8)
                            ->formatStateUsing(function ($state): string {
                                return collect(is_array($state) ? $state : [])
                                    ->map(function (array $item): string {
                                        $title = $item['title'] ?? 'Товар';
                                        $variant = $item['variant_name'] ?? trim(implode(' / ', array_filter([
                                            $item['size'] ?? null,
                                            $item['color'] ?? null,
                                        ])));
                                        $label = $title.($variant !== '' ? " — {$variant}" : '');

                                        return $label.' · '.(int) ($item['quantity'] ?? 0).' шт. × '.number_format((float) ($item['price'] ?? 0), 0, '', ' ').' ₽';
                                    })
                                    ->implode("\n");
                            })
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull()
                            ->extraAttributes(['class' => 'font-medium']),
                    ]),

                Forms\Components\Section::make('Итого')
                    ->schema([
                        Forms\Components\TextInput::make('total_price')
                            ->label('Сумма')
                            ->numeric()
                            ->disabled()
                            ->prefix('руб.'),

                        Forms\Components\TextInput::make('total_items')
                            ->label('Количество товаров')
                            ->numeric()
                            ->disabled(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Статус и комментарий')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Статус')
                            ->options([
                                'new' => 'Новый',
                                'processing' => 'В обработке',
                                'confirmed' => 'Подтверждён',
                                'cancelled' => 'Отменён',
                            ])
                            ->default('new')
                            ->required(),

                        Forms\Components\Textarea::make('comment')
                            ->label('Комментарий')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('№')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('phone')
                    ->label('Телефон')
                    ->searchable(),

                Tables\Columns\TextColumn::make('total_items')
                    ->label('Товаров')
                    ->numeric()
                    ->sortable()
                    ->hiddenFrom('md'),

                Tables\Columns\TextColumn::make('items')
                    ->label('Состав')
                    ->state(function (Order $record): string {
                        $items = collect($record->items ?? []);
                        $summary = $items->take(2)->map(function (array $item): string {
                            $variant = $item['variant_name'] ?? null;

                            return ($item['title'] ?? 'Товар').($variant ? " · {$variant}" : '');
                        })->implode(', ');

                        return $items->count() > 2
                            ? $summary.' и ещё '.($items->count() - 2)
                            : ($summary ?: '—');
                    })
                    ->wrap()
                    ->limit(72)
                    ->hiddenFrom('md')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('total_price')
                    ->label('Сумма')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '', ' ').' ₽')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'new' => 'Новый',
                        'processing' => 'В обработке',
                        'confirmed' => 'Подтверждён',
                        'cancelled' => 'Отменён',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'primary',
                        'processing' => 'warning',
                        'confirmed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->hiddenFrom('md'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус заказа')
                    ->options([
                        'new' => 'Новые',
                        'processing' => 'В обработке',
                        'confirmed' => 'Подтверждённые',
                        'cancelled' => 'Отменённые',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->paginated([25, 50, 100])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
