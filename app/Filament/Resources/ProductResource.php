<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $pluralModelLabel = 'Товары';

    protected static ?string $modelLabel = 'Товар';

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Каталог';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Основная информация')
                    ->schema([
                        Forms\Components\Select::make('category_id')
                            ->label('Категория')
                            ->options(Category::all()->pluck('name', 'id'))
                            ->searchable()
                            ->nullable()
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('title')
                            ->label('Название')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('description')
                            ->label('Описание')
                            ->columnSpanFull()
                            ->rows(4),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Цены')
                    ->schema([
                        Forms\Components\TextInput::make('price')
                            ->label('Цена')
                            ->numeric()
                            ->default(0)
                            ->prefix('руб.')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                $oldPrice = $get('old_price');
                                if ($oldPrice && $oldPrice < $state) {
                                    $set('old_price', null);
                                }
                            }),

                        Forms\Components\TextInput::make('old_price')
                            ->label('Старая цена')
                            ->numeric()
                            ->nullable()
                            ->prefix('руб.')
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                $price = $get('price');
                                if ($state && $state < $price) {
                                    $set('price', $state);
                                }
                            }),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Характеристики')
                    ->schema([
                        Forms\Components\TextInput::make('size')
                            ->label('Размер')
                            ->nullable(),

                        Forms\Components\TextInput::make('color')
                            ->label('Цвет')
                            ->nullable(),

                        Forms\Components\TextInput::make('material')
                            ->label('Материал')
                            ->nullable(),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Изображения')
                    ->schema([
                        FileUpload::make('images')
                            ->label('Изображения')
                            ->disk('public')
                            ->directory('products')
                            ->multiple()
                            ->maxFiles(10)
                            ->preserveFilenames()
                            ->image()
                            ->imageEditor()
                            ->reorderable()
                            ->helperText('Загрузите до 10 изображений. Первое будет основным.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Название')
                    ->searchable()
                    ->sortable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Категория')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('price')
                    ->label('Цена')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '', ' ').' руб.')
                    ->sortable(),

                Tables\Columns\TextColumn::make('old_price')
                    ->label('Старая цена')
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ' ').' руб.' : '—')
                    ->sortable(),

                Tables\Columns\TextColumn::make('images_count')
                    ->label('Фото')
                    ->counts('images')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->label('Категория'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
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
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }

    public static function booted(): void
    {
        static::addGlobalScope('withImages', function (Builder $builder) {
            $builder->withCount('images');
        });
    }
}
