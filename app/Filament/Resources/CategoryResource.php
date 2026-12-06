<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $pluralModelLabel = 'Категории';

    protected static ?string $modelLabel = 'Категория';

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationGroup = 'Каталог';

    protected static ?int $navigationSort = 0;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Информация о категории')
                    ->schema([
                        Forms\Components\Select::make('parent_id')
                            ->label('Родительская категория')
                            ->options(fn (?Category $record): array => static::parentCategoryOptions($record))
                            ->searchable()
                            ->nullable()
                            ->helperText('Оставьте пустым для корневой категории'),

                        Forms\Components\Toggle::make('is_visible')
                            ->label('Показывать в магазине')
                            ->default(true)
                            ->helperText('Если выключить, товары останутся доступны через родительскую категорию.'),

                        Forms\Components\Toggle::make('is_featured')
                            ->label('Показывать на главной')
                            ->helperText('Отмеченные категории отображаются в карусели «Верхняя одежда» на главной странице.'),

                        Forms\Components\TextInput::make('name')
                            ->label('Базовое название')
                            ->required()
                            ->maxLength(255)
                            ->visible(fn (?Category $record): bool => blank($record?->onec_ref))
                            ->columnSpanFull(),

                        Forms\Components\Placeholder::make('onec_name')
                            ->label('Название группы из 1С')
                            ->content(fn (?Category $record): string => (string) ($record?->getRawOriginal('name') ?: '—'))
                            ->visible(fn (?Category $record): bool => filled($record?->onec_ref))
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('shop_name')
                            ->label('Название категории в магазине')
                            ->nullable()
                            ->maxLength(255)
                            ->helperText('Оставьте пустым, чтобы использовать название группы из 1С.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $productCounts = static::productCountsIncludingChildren();

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScope('withProducts'))
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Название')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('shop_name', 'like', "%{$search}%");
                    }))
                    ->sortable(),

                Tables\Columns\TextColumn::make('category_path')
                    ->label('Путь в каталоге')
                    ->state(fn (Category $record): string => static::categoryPath($record))
                    ->placeholder('Корневая категория')
                    ->wrap(),

                Tables\Columns\ToggleColumn::make('is_visible')
                    ->label('В магазине'),

                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('На главной')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('products_total_count')
                    ->label('Товаров всего')
                    ->tooltip('В этой категории и всех её подкатегориях')
                    ->state(fn (Category $record): int => $productCounts[$record->getKey()] ?? 0)
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создана')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->hiddenFrom('md'),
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
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }

    public static function booted(): void
    {
        static::addGlobalScope('withProducts', function (Builder $builder) {
            $builder->withCount('products');
        });
    }

    /** @return array<int, string> */
    private static function parentCategoryOptions(?Category $record): array
    {
        $categories = Category::query()
            ->when($record, fn (Builder $query) => $query->where('id', '!=', $record->getKey()))
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        $byId = $categories->keyBy('id');
        $excludedIds = [];

        if ($record) {
            $excludedIds[] = $record->getKey();
            $queue = [$record->getKey()];

            while ($queue !== []) {
                $parentId = array_shift($queue);
                foreach ($categories->where('parent_id', $parentId) as $child) {
                    $excludedIds[] = $child->getKey();
                    $queue[] = $child->getKey();
                }
            }
        }

        $options = [];
        foreach ($categories as $category) {
            if (in_array($category->getKey(), $excludedIds, true)) {
                continue;
            }

            $options[$category->getKey()] = static::categoryPath($category, $byId);
        }

        return $options;
    }

    /** @param  \Illuminate\Support\Collection<int, Category>|null  $categories */
    private static function categoryPath(Category $category, $categories = null): string
    {
        $parts = [$category->name];
        $parentId = $category->parent_id;
        $visited = [$category->getKey() => true];

        while ($parentId && ! isset($visited[$parentId])) {
            $visited[$parentId] = true;
            $parent = $categories?->get($parentId) ?? Category::query()->find($parentId);

            if (! $parent) {
                break;
            }

            array_unshift($parts, $parent->name);
            $parentId = $parent->parent_id;
        }

        return implode(' › ', $parts);
    }

    /** @return array<int, int> */
    private static function productCountsIncludingChildren(): array
    {
        $categories = Category::withoutGlobalScope('withProducts')->get(['id', 'parent_id']);
        $children = $categories->groupBy('parent_id');
        $directCounts = Product::query()
            ->whereNotNull('category_id')
            ->selectRaw('category_id, COUNT(*) AS product_count')
            ->groupBy('category_id')
            ->pluck('product_count', 'category_id');
        $totals = [];
        $visiting = [];

        $countFor = function (int $categoryId) use (&$countFor, &$totals, &$visiting, $children, $directCounts): int {
            if (array_key_exists($categoryId, $totals)) {
                return $totals[$categoryId];
            }

            if (isset($visiting[$categoryId])) {
                return 0;
            }

            $visiting[$categoryId] = true;
            $count = (int) $directCounts->get($categoryId, 0);

            foreach ($children->get($categoryId, collect()) as $child) {
                $count += $countFor((int) $child->getKey());
            }

            unset($visiting[$categoryId]);

            return $totals[$categoryId] = $count;
        };

        foreach ($categories as $category) {
            $countFor((int) $category->getKey());
        }

        return $totals;
    }
}
