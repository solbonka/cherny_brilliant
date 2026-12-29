<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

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
                            ->options(fn (): array => Category::query()
                                ->get()
                                ->mapWithKeys(fn (Category $category): array => [$category->id => $category->name])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('title')
                            ->label('Базовое название')
                            ->required()
                            ->maxLength(255)
                            ->visible(fn (?Product $record): bool => blank($record?->onec_ref))
                            ->columnSpanFull(),

                        Forms\Components\Placeholder::make('onec_title')
                            ->label('Название из 1С')
                            ->content(fn (?Product $record): string => (string) ($record?->getRawOriginal('title') ?: '—'))
                            ->visible(fn (?Product $record): bool => filled($record?->onec_ref))
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('shop_title')
                            ->label('Название в магазине')
                            ->nullable()
                            ->maxLength(255)
                            ->helperText('Оставьте пустым, чтобы использовать название из источника.')
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('description')
                            ->label('Базовое описание')
                            ->columnSpanFull()
                            ->rows(4)
                            ->visible(fn (?Product $record): bool => blank($record?->onec_ref)),

                        Forms\Components\Placeholder::make('onec_description')
                            ->label('Описание из 1С')
                            ->content(fn (?Product $record): string => (string) ($record?->getRawOriginal('description') ?: '—'))
                            ->visible(fn (?Product $record): bool => filled($record?->onec_ref))
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('shop_description')
                            ->label('Описание в магазине')
                            ->nullable()
                            ->columnSpanFull()
                            ->rows(4)
                            ->helperText('Оставьте пустым, чтобы использовать описание из источника.'),

                        Forms\Components\Toggle::make('is_published')
                            ->label('Опубликован в магазине')
                            ->helperText('Выключите, чтобы скрыть товар из каталога и поиска.')
                            ->default(true)
                            ->columnSpanFull(),

                        Forms\Components\Toggle::make('is_featured')
                            ->label('Показывать на главной')
                            ->helperText('Товар попадёт в карусель «Верхняя одежда» на главной странице.')
                            ->default(false)
                            ->columnSpanFull(),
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
                                if ($oldPrice && (float) $oldPrice < (float) $state) {
                                    $set('old_price', null);
                                }
                            })
                            ->disabled(fn (?Product $record): bool => filled($record?->onec_ref))
                            ->dehydrated(fn (?Product $record): bool => blank($record?->onec_ref)),

                        Forms\Components\TextInput::make('old_price')
                            ->label('Старая цена')
                            ->numeric()
                            ->nullable()
                            ->prefix('руб.')
                            ->rule(fn (Get $get, ?Product $record) => function (string $attribute, $value, \Closure $fail) use ($get, $record): void {
                                $price = $get('price') ?? $record?->price;
                                if ($value !== null && $value !== '' && (float) $price > 0 && (float) $value < (float) $price) {
                                    $fail('Старая цена должна быть больше текущей цены.');
                                }
                            })
                            ->helperText('Старая цена задаётся в магазине и не меняется при синхронизации с 1С.'),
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

                        Forms\Components\Select::make('length_type')
                            ->label('Длина изделия')
                            ->options([
                                'above_knee' => 'Выше колен',
                                'below_knee' => 'Ниже колен',
                            ])
                            ->nullable()
                            ->helperText('Используется в фильтре каталога.'),

                        Forms\Components\Select::make('filler')
                            ->label('Наполнитель')
                            ->options([
                                'down' => 'Натуральный пух',
                                'bio_camel' => 'Биопух / верблюжья шерсть',
                            ])
                            ->nullable()
                            ->helperText('Актуально для пуховиков.'),

                        Forms\Components\TextInput::make('stock')
                            ->label('Остаток из 1С')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Контент карточки')
                    ->description('Показываются аккордеоном на странице товара. Каждое поле — только если заполнено.')
                    ->schema([
                        Forms\Components\Textarea::make('composition')
                            ->label('Состав')
                            ->nullable()
                            ->rows(3)
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('model_measurements')
                            ->label('Обмеры модели')
                            ->nullable()
                            ->rows(4)
                            ->helperText('Например: Рост: 169 см, ОГ/ОТ/ОБ: 90/65/88, Размер на модели: M')
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('product_measurements')
                            ->label('Обмеры изделия')
                            ->nullable()
                            ->rows(6)
                            ->helperText('Каждая строка — отдельный параметр, например: Длина по центру спинки: 59 см')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Изображения')
                    ->schema([
                        Forms\Components\Repeater::make('images')
                            ->label('Изображения')
                            ->relationship()
                            ->schema([
                                Forms\Components\FileUpload::make('path')
                                    ->label('Файл')
                                    ->disk('public')
                                    ->directory('products')
                                    ->image()
                                    ->required(),
                                Forms\Components\Toggle::make('is_main')
                                    ->label('Основное изображение')
                                    ->default(false),
                            ])
                            ->maxItems(10)
                            ->orderColumn('sort_order')
                            ->reorderable()
                            ->helperText('Загрузите до 10 изображений и перетащите их, чтобы изменить порядок.'),
                    ]),

                Forms\Components\Section::make('Варианты и остатки из 1С')
                    ->description('Размеры, цены и остатки синхронизируются из 1С и доступны только для просмотра.')
                    ->schema([
                        Forms\Components\Placeholder::make('variants_summary')
                            ->label('Размер · цена · остаток')
                            ->content(fn (?Product $record): string => $record
                                ? $record->variants()->get()->map(function ($variant): string {
                                    $label = $variant->name ?: trim(implode(' / ', array_filter([$variant->size, $variant->color]))) ?: 'Вариант';

                                    return $label.' — '.number_format((float) $variant->price, 0, '', ' ').' ₽ · '.rtrim(rtrim(number_format((float) $variant->stock, 3, '.', ' '), '0'), '.').' шт.';
                                })->implode("\n") ?: 'Варианты пока не загружены.'
                                : 'Варианты появятся после загрузки из 1С.')
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (?Product $record): bool => filled($record?->onec_ref)),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('images'))
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Название')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(function (Builder $query) use ($search): void {
                        $query->where('title', 'like', "%{$search}%")
                            ->orWhere('shop_title', 'like', "%{$search}%")
                            ->orWhere('onec_ref', 'like', "%{$search}%");
                    }))
                    ->sortable()
                    ->wrap()
                    ->width('30%')
                    ->limit(56),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Категория')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->hiddenFrom('md')
                    ->limit(36)
                    ->width('24%'),

                Tables\Columns\TextColumn::make('price')
                    ->label('Цена')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '', ' ').' руб.')
                    ->sortable(),

                Tables\Columns\TextColumn::make('variants_count')
                    ->label('Варианты')
                    ->counts('variants')
                    ->badge()
                    ->color('gray')
                    ->hiddenFrom('lg')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('stock')
                    ->label('Остаток')
                    ->badge()
                    ->numeric(decimalPlaces: 3)
                    ->sortable()
                    ->color(fn ($state): string => $state === null ? 'gray' : ((float) $state > 0 ? 'success' : 'danger')),

                Tables\Columns\ToggleColumn::make('is_published')
                    ->label('В магазине'),

                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('На главной')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('old_price')
                    ->label('Старая цена')
                    ->formatStateUsing(fn ($state) => $state ? number_format($state, 0, '', ' ').' руб.' : '—')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('images_count')
                    ->label('Фото')
                    ->counts('images')
                    ->badge()
                    ->color('primary')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('onec_ref')
                    ->label('Источник')
                    ->state(fn (Product $record): string => $record->onec_ref ? '1С' : 'Вручную')
                    ->badge()
                    ->color(fn (Product $record): string => $record->onec_ref ? 'info' : 'gray')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('onec_ref', 'like', "%{$search}%"))
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Категория')
                    ->options(fn (): array => self::categoryFilterOptions())
                    ->searchable()
                    ->preload()
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereIn('category_id', self::categoryAndDescendantIds((int) $data['value']))
                        : $query),
                Tables\Filters\SelectFilter::make('publication')
                    ->label('Публикация')
                    ->options(['published' => 'Опубликованные', 'hidden' => 'Скрытые'])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'published' => $query->where('is_published', true),
                        'hidden' => $query->where('is_published', false),
                        default => $query,
                    }),
                Tables\Filters\TernaryFilter::make('featured')
                    ->label('На главной')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->where('is_featured', true),
                        false: fn (Builder $query): Builder => $query->where('is_featured', false),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                Tables\Filters\SelectFilter::make('source')
                    ->label('Источник')
                    ->options(['onec' => 'Из 1С', 'manual' => 'Добавлен вручную'])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'onec' => $query->whereNotNull('onec_ref'),
                        'manual' => $query->whereNull('onec_ref'),
                        default => $query,
                    }),
                Tables\Filters\SelectFilter::make('availability')
                    ->label('Наличие')
                    ->options([
                        'in_stock' => 'Есть остаток',
                        'out_of_stock' => 'Нет в наличии',
                        'unknown' => 'Остаток не указан',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'in_stock' => $query->where(fn (Builder $query): Builder => $query->where('stock', '>', 0)
                            ->orWhereHas('variants', fn (Builder $variantQuery): Builder => $variantQuery->where('stock', '>', 0))),
                        'out_of_stock' => $query->where(fn (Builder $query): Builder => $query
                            ->where(fn (Builder $stockQuery): Builder => $stockQuery->whereNotNull('stock')->where('stock', '<=', 0))
                            ->orWhere(fn (Builder $variantQuery): Builder => $variantQuery->whereHas('variants')
                                ->whereDoesntHave('variants', fn (Builder $availableVariantQuery): Builder => $availableVariantQuery->where('stock', '>', 0)))),
                        'unknown' => $query->whereNull('stock'),
                        default => $query,
                    }),
                Tables\Filters\Filter::make('price_range')
                    ->label('Цена')
                    ->form([
                        Forms\Components\TextInput::make('min')
                            ->label('От')
                            ->numeric()
                            ->prefix('₽'),
                        Forms\Components\TextInput::make('max')
                            ->label('До')
                            ->numeric()
                            ->prefix('₽'),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(filled($data['min'] ?? null), fn (Builder $query) => $query->where('price', '>=', $data['min']))
                        ->when(filled($data['max'] ?? null), fn (Builder $query) => $query->where('price', '<=', $data['max']))),
                Tables\Filters\SelectFilter::make('discount')
                    ->label('Старая цена')
                    ->options(['with_discount' => 'Есть скидка', 'without_discount' => 'Без скидки'])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'with_discount' => $query->whereNotNull('old_price')->whereColumn('old_price', '>', 'price'),
                        'without_discount' => $query->where(fn (Builder $query) => $query->whereNull('old_price')->orWhereColumn('old_price', '<=', 'price')),
                        default => $query,
                    }),
                Tables\Filters\SelectFilter::make('photos')
                    ->label('Фотографии')
                    ->options(['with_photos' => 'С фотографиями', 'without_photos' => 'Без фотографий'])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'with_photos' => $query->whereHas('images'),
                        'without_photos' => $query->whereDoesntHave('images'),
                        default => $query,
                    }),
                Tables\Filters\SelectFilter::make('variants')
                    ->label('Варианты')
                    ->options(['with_variants' => 'Есть варианты', 'without_variants' => 'Без вариантов'])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'with_variants' => $query->whereHas('variants'),
                        'without_variants' => $query->whereDoesntHave('variants'),
                        default => $query,
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->iconButton()
                    ->tooltip('Редактировать'),
                Tables\Actions\DeleteAction::make()
                    ->iconButton()
                    ->tooltip('Удалить'),
            ])
            ->defaultSort('updated_at', 'desc')
            ->paginated([25, 50, 100])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('publishSelected')
                        ->label('Опубликовать')
                        ->icon('heroicon-o-eye')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn (EloquentCollection $records) => $records->each->update(['is_published' => true])),
                    Tables\Actions\BulkAction::make('hideSelected')
                        ->label('Скрыть в магазине')
                        ->icon('heroicon-o-eye-slash')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->action(fn (EloquentCollection $records) => $records->each->update(['is_published' => false])),
                    Tables\Actions\BulkAction::make('setManualPrice')
                        ->label('Изменить цену')
                        ->icon('heroicon-o-banknotes')
                        ->modalDescription('Изменение применяется только к товарам без синхронизации из 1С и без вариантов.')
                        ->form([
                            Forms\Components\TextInput::make('price')
                                ->label('Новая цена')
                                ->numeric()
                                ->minValue(0)
                                ->required(),
                        ])
                        ->action(function (EloquentCollection $records, array $data): void {
                            $records
                                ->filter(fn (Product $product): bool => blank($product->onec_ref) && ! $product->variants()->exists())
                                ->each(fn (Product $product) => $product->update(['price' => $data['price']]));
                        }),
                    Tables\Actions\BulkAction::make('setManualStock')
                        ->label('Изменить остаток')
                        ->icon('heroicon-o-archive-box')
                        ->modalDescription('Изменение применяется только к товарам без синхронизации из 1С и без вариантов.')
                        ->form([
                            Forms\Components\TextInput::make('stock')
                                ->label('Количество')
                                ->numeric()
                                ->minValue(0)
                                ->required(),
                        ])
                        ->action(function (EloquentCollection $records, array $data): void {
                            $records
                                ->filter(fn (Product $product): bool => blank($product->onec_ref) && ! $product->variants()->exists())
                                ->each(fn (Product $product) => $product->update(['stock' => $data['stock']]));
                        }),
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

    /** @return array<int, string> */
    private static function categoryFilterOptions(): array
    {
        $categories = Category::query()->get(['id', 'name', 'shop_name', 'parent_id']);
        $byId = $categories->keyBy('id');

        return $categories
            ->mapWithKeys(function (Category $category) use ($byId): array {
                $parts = [$category->name];
                $parentId = $category->parent_id;
                $visited = [$category->getKey() => true];

                while ($parentId && ! isset($visited[$parentId]) && ($parent = $byId->get($parentId))) {
                    $visited[$parentId] = true;
                    $parts[] = $parent->name;
                    $parentId = $parent->parent_id;
                }

                return [$category->getKey() => implode(' / ', array_reverse($parts))];
            })
            ->all();
    }

    /** @return array<int, int> */
    private static function categoryAndDescendantIds(int $categoryId): array
    {
        $children = Category::query()
            ->get(['id', 'parent_id'])
            ->groupBy('parent_id');

        $ids = [$categoryId];
        $visited = [$categoryId => true];

        for ($index = 0; $index < count($ids); $index++) {
            foreach ($children->get($ids[$index], collect()) as $child) {
                if (isset($visited[$child->id])) {
                    continue;
                }

                $visited[$child->id] = true;
                $ids[] = (int) $child->id;
            }
        }

        return $ids;
    }
}
