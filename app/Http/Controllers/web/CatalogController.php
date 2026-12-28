<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CategoryCatalog;
use Illuminate\Support\Collection;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CatalogController extends Controller
{
    private const CATALOG_COLOR_ALIASES = [
        'Бежевый' => ['беж', 'песоч'],
        'Белый' => ['бел'],
        'Бордовый' => ['бордов', 'вин'],
        'Голубой' => ['голуб'],
        'Жёлтый' => ['желт', 'золот'],
        'Зелёный' => ['зелен', 'хаки'],
        'Коричневый' => ['корич', 'шоколад', 'кофе', 'соболь'],
        'Красный' => ['красн'],
        'Молочный' => ['молоч', 'крем'],
        'Пастель' => ['пастел'],
        'Розовый' => ['розов', 'фукси'],
        'Серебристый' => ['серебр'],
        'Серый' => ['сер', 'графит'],
        'Синий' => ['син'],
        'Чёрный' => ['черн'],
    ];

    public function __construct(private CategoryCatalog $categoryCatalog) {}

    public function index(Request $request)
    {
        $isSale = $request->filled('sale');
        $isOuterwearGroup = $request->filled('group') && $request->query('group') === 'outerwear';
        $sort = $request->query('sort', 'newest');
        $allowedSorts = ['newest', 'price_asc', 'price_desc', 'discount', 'name'];
        $priceMin = is_numeric($request->query('price_min')) ? max(0, (int) $request->query('price_min')) : null;
        $priceMax = is_numeric($request->query('price_max')) ? max(0, (int) $request->query('price_max')) : null;
        $size = trim((string) $request->query('size', ''));
        $color = trim((string) $request->query('color', ''));

        if ($priceMin !== null && $priceMax !== null && $priceMin > $priceMax) {
            [$priceMin, $priceMax] = [$priceMax, $priceMin];
        }

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'newest';
        }

        $categories = Category::with('childrenRecursive')
            ->whereNull('parent_id')
            ->orderBy('id')
            ->get();

        $categories = $categories->flatMap(fn (Category $category) => $this->visibleCategoryTree($category));

        $categoryProductCounts = Product::query()
            ->where('is_published', true)
            ->selectRaw('category_id, COUNT(*) AS products_count')
            ->groupBy('category_id')
            ->pluck('products_count', 'category_id');

        $categories->each(fn (Category $category) => $this->attachVisibleProductCount($category, $categoryProductCounts));

        // ID выбранной категории и всех её потомков (для фильтров и контекста)
        $selectedCategoryIds = collect();
        if ($request->filled('category_id')) {
            $category = Category::with('childrenRecursive')->find((int) $request->category_id);
            if ($category) {
                $selectedCategoryIds = collect([(int) $category->id]);
                $queue = collect([$category]);
                while ($queue->isNotEmpty()) {
                    $current = $queue->pop();
                    if ($current->childrenRecursive?->isNotEmpty()) {
                        $selectedCategoryIds = $selectedCategoryIds->merge($current->childrenRecursive->pluck('id'));
                        $queue = $queue->merge($current->childrenRecursive);
                    }
                }
            }
        }

        // Фильтр наполнителя показываем внутри категории «Пуховики» (id 7) и её подкатегорий
        $downJacketIds = [7, 17, 18];
        $showFillerFilter = $selectedCategoryIds->intersect($downJacketIds)->isNotEmpty();

        $productsQuery = Product::query()
            ->where('is_published', true)
            ->withCount('variants')
            ->withSum('variants', 'stock')
            ->with(['images' => fn ($q) => $q->orderBy('sort_order')])
            ->with([
                'category', // если нужно имя категории на фронте
                'variants' => fn ($q) => $q->select('product_id', 'color')->whereNotNull('color')->where('color', '!=', ''),
            ])

            // Поиск по названию и описанию
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;
                $q->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('shop_title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('shop_description', 'like', "%{$search}%");
                });
            })

            // Фильтр по категории (и всем её дочерним рекурсивно)
            ->when($request->filled('category_id'), function ($q) use ($request) {
                $categoryId = (int) $request->category_id;

                // Загружаем категорию со всем её рекурсивным поддеревом (один запрос)
                $category = Category::with('childrenRecursive')->findOrFail($categoryId);

                // Рекурсивно собираем ВСЕ ID потомков + сама категория
                $descendantIds = collect([$categoryId]);

                $queue = collect([$category]);

                while ($queue->isNotEmpty()) {
                    $current = $queue->pop();

                    if ($current->childrenRecursive?->isNotEmpty()) {
                        $childIds = $current->childrenRecursive->pluck('id');

                        $descendantIds = $descendantIds->merge($childIds);
                        $queue = $queue->merge($current->childrenRecursive);
                    }
                }

                $q->whereIn('category_id', $descendantIds);
            })

            // Фильтр по длине изделия
            ->when($request->filled('length'), function ($q) use ($request) {
                $q->where('length_type', $request->query('length'));
            })

            // Фильтр по наполнителю (пуховики)
            ->when($request->filled('filler'), function ($q) use ($request) {
                $q->where('filler', $request->query('filler'));
            })

            ->when($request->boolean('in_stock'), function ($q) {
                $q->where(function ($availabilityQuery) {
                    $availabilityQuery->where('stock', '>', 0)
                        ->orWhereHas('variants', fn ($variantQuery) => $variantQuery->where('stock', '>', 0));
                });
            })

            ->when($request->boolean('new'), fn ($q) => $q->where('created_at', '>=', now()->subDays(30)))

            ->when($size !== '', function ($q) use ($size) {
                $sizePatterns = [$size, "р. {$size}", "р.{$size}"];

                $q->where(function ($sizeQuery) use ($size, $sizePatterns) {
                    $sizeQuery->whereIn('size', $sizePatterns)
                        ->orWhere('size', 'like', "{$size}%")
                        ->orWhere('size', 'like', "р. {$size}%")
                        ->orWhere('size', 'like', "р.{$size}%")
                        ->orWhereHas('variants', function ($variantQuery) use ($size, $sizePatterns) {
                            $variantQuery->where(function ($variantSizeQuery) use ($size, $sizePatterns) {
                                $variantSizeQuery->whereIn('size', $sizePatterns)
                                    ->orWhere('size', 'like', "{$size}%")
                                    ->orWhere('size', 'like', "р. {$size}%")
                                    ->orWhere('size', 'like', "р.{$size}%");
                            });
                        });
                });
            })

            ->when($color !== '', function ($q) use ($color) {
                $aliases = self::CATALOG_COLOR_ALIASES[$color] ?? [mb_strtolower($color)];

                $q->where(function ($colorQuery) use ($aliases) {
                    foreach ($aliases as $alias) {
                        $pattern = '%'.mb_strtolower($alias).'%';
                        $colorQuery->orWhereRaw('LOWER(color) LIKE ?', [$pattern]);
                    }

                    $colorQuery->orWhereHas('variants', function ($variantQuery) use ($aliases) {
                        $variantQuery->where(function ($variantColorQuery) use ($aliases) {
                            foreach ($aliases as $alias) {
                                $variantColorQuery->orWhereRaw('LOWER(color) LIKE ?', ['%'.mb_strtolower($alias).'%']);
                            }
                        });
                    });
                });
            })

            ->when($priceMin !== null, fn ($q) => $q->where('price', '>=', $priceMin))
            ->when($priceMax !== null, fn ($q) => $q->where('price', '<=', $priceMax))

            // Фильтр распродажи
            ->when($isSale, function ($q) {
                $q->whereNotNull('old_price')->whereColumn('old_price', '>', 'price');
            })

            // Группа «Верхняя одежда» — только отмеченные категории и их подкатегории
            ->when($isOuterwearGroup && ($request->filled('all') || $isSale), function ($q) {
                $q->whereIn('category_id', $this->categoryCatalog->featuredSubtreeIds());
            });

        match ($sort) {
            'price_asc' => $productsQuery->orderBy('price')->orderByDesc('id'),
            'price_desc' => $productsQuery->orderByDesc('price')->orderByDesc('id'),
            'discount' => $productsQuery
                ->orderByRaw('CASE WHEN old_price > price AND old_price > 0 THEN (old_price - price) / old_price ELSE 0 END DESC')
                ->orderByDesc('id'),
            'name' => $productsQuery->orderBy('title')->orderByDesc('id'),
            default => $productsQuery->latest(),
        };

        $tiles = $this->categoryCatalog->tiles();
        $outerwearTiles = $tiles->where('is_featured', true);

        if ($outerwearTiles->isEmpty()) {
            $outerwearTiles = $tiles;
        }

        $isLanding = ! $request->filled('search')
            && ! $request->filled('category_id')
            && ! $request->filled('length')
            && ! $request->filled('filler')
            && ! $request->filled('all')
            && ! $request->filled('in_stock')
            && ! $request->filled('new')
            && ! $request->filled('price_min')
            && ! $request->filled('price_max')
            && ! $request->filled('size')
            && ! $request->filled('color')
            && $sort === 'newest'
            && ! $isSale
            && ! $isOuterwearGroup;

        $showOuterwearMenu = $isOuterwearGroup
            && ! $request->filled('all')
            && ! $isSale
            && ! $request->filled('search')
            && ! $request->filled('length')
            && ! $request->filled('filler')
            && ! $request->boolean('in_stock')
            && ! $request->boolean('new')
            && ! $request->filled('price_min')
            && ! $request->filled('price_max')
            && ! $request->filled('size')
            && ! $request->filled('color')
            && $sort === 'newest';

        $saleCount = Product::query()
            ->where('is_published', true)
            ->whereNotNull('old_price')
            ->whereColumn('old_price', '>', 'price')
            ->count();

        $quickFilterBaseQuery = Product::query()->where('is_published', true);

        if ($selectedCategoryIds->isNotEmpty()) {
            $quickFilterBaseQuery->whereIn('category_id', $selectedCategoryIds);
        } elseif ($isOuterwearGroup) {
            $quickFilterBaseQuery->whereIn('category_id', $this->categoryCatalog->featuredSubtreeIds());
        }

        $quickFilterCounts = [
            'in_stock' => (clone $quickFilterBaseQuery)
                ->where(fn ($query) => $query->where('stock', '>', 0)
                    ->orWhereHas('variants', fn ($variantQuery) => $variantQuery->where('stock', '>', 0)))
                ->count(),
            'sale' => (clone $quickFilterBaseQuery)
                ->whereNotNull('old_price')
                ->whereColumn('old_price', '>', 'price')
                ->count(),
            'new' => (clone $quickFilterBaseQuery)
                ->where('created_at', '>=', now()->subDays(30))
                ->count(),
        ];

        $priceBounds = Product::query()
            ->where('is_published', true)
            ->selectRaw('COALESCE(MIN(price), 0) AS min_price, COALESCE(MAX(price), 0) AS max_price')
            ->first();

        $sizeOptions = Product::query()
            ->where('is_published', true)
            ->whereNotNull('size')
            ->distinct()
            ->pluck('size')
            ->merge(ProductVariant::query()
                ->whereNotNull('size')
                ->whereHas('product', fn ($query) => $query->where('is_published', true))
                ->distinct()
                ->pluck('size'))
            ->map(fn (?string $value): ?string => $this->normalizeCatalogSize($value))
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL)
            ->values();

        $rawColors = Product::query()
            ->where('is_published', true)
            ->whereNotNull('color')
            ->distinct()
            ->pluck('color')
            ->merge(ProductVariant::query()
                ->whereNotNull('color')
                ->whereHas('product', fn ($query) => $query->where('is_published', true))
                ->distinct()
                ->pluck('color'));

        $colorOptions = collect(array_keys(self::CATALOG_COLOR_ALIASES))
            ->filter(fn (string $label): bool => $rawColors->contains(
                fn (?string $value): bool => $this->normalizeCatalogColor($value) === $label
            ))
            ->values();

        $resultCount = (clone $productsQuery)->count();

        return Inertia::render('Catalog/Index', [
            'products' => Inertia::scroll(fn () => $productsQuery
                ->paginate(12)
                ->withQueryString()
                ->through(fn (Product $product): array => [
                    'id' => $product->id,
                    'title' => $product->title,
                    'description' => $product->shop_description ?: $product->description,
                    'price' => $product->price,
                    'old_price' => $product->old_price,
                'stock' => $product->variants_count > 0 ? $product->variants_sum_stock : $product->stock,
                    'variants_count' => $product->variants_count,
                    'images' => $product->images,
                    'colors' => $product->variants->pluck('color')
                        ->when($product->color, fn ($colors) => $colors->push($product->color))
                        ->filter()->unique()->take(6)->values()->all(),
                ])),
            'categories' => $categories,
            'isLanding' => $isLanding,
            'outerwearCount' => $outerwearTiles->sum('products_count'),
            'saleCount' => $saleCount,
            'quickFilterCounts' => $quickFilterCounts,
            'categoryTiles' => ($isLanding || $showOuterwearMenu) ? $outerwearTiles->values() : null,

            'filters' => [...$request->only(['search', 'category_id', 'sale', 'group', 'all', 'length', 'filler', 'in_stock', 'new', 'price_min', 'price_max', 'size', 'color']), 'sort' => $sort],
            'showFillerFilter' => $showFillerFilter,
            'resultCount' => $resultCount,
            'priceRange' => [
                'min' => (int) $priceBounds->min_price,
                'max' => (int) $priceBounds->max_price,
            ],
            'filterOptions' => [
                'sizes' => $sizeOptions,
                'colors' => $colorOptions,
            ],
        ]);
    }

    private function normalizeCatalogSize(?string $value): ?string
    {
        $value = trim((string) $value);

        if (preg_match('/\b(5XL|4XL|3XL|2XL|XXXL|XXL|XL|XS|XXS|S|M|L)\b/i', $value, $matches)) {
            return strtoupper($matches[1]);
        }

        if (preg_match('/(?<!\d)(3[6-9]|[4-6]\d|70)(?!\d)/', $value, $matches)) {
            return $matches[1];
        }

        if (preg_match('/\b(?:free|one size|универсальный)\b/i', $value)) {
            return 'Free';
        }

        return null;
    }

    private function normalizeCatalogColor(?string $value): ?string
    {
        $value = mb_strtolower(trim((string) $value));

        foreach (self::CATALOG_COLOR_ALIASES as $label => $aliases) {
            foreach ($aliases as $alias) {
                if (str_contains($value, $alias)) {
                    return $label;
                }
            }
        }

        return null;
    }

    private function visibleCategoryTree(Category $category): Collection
    {
        $visibleChildren = collect();

        foreach ($category->childrenRecursive ?? [] as $child) {
            $visibleChildren = $visibleChildren->concat($this->visibleCategoryTree($child));
        }

        $category->setRelation('childrenRecursive', $visibleChildren->values());

        return $category->is_visible ? collect([$category]) : $visibleChildren;
    }

    private function attachVisibleProductCount(Category $category, Collection $directCounts): int
    {
        $count = (int) $directCounts->get($category->id, 0);

        foreach ($category->childrenRecursive ?? [] as $child) {
            $count += $this->attachVisibleProductCount($child, $directCounts);
        }

        $category->setAttribute('products_count', $count);

        return $count;
    }

    public function show(Product $product)
    {
        abort_unless($product->is_published, 404);

        $product->load(['images' => fn ($q) => $q->orderBy('sort_order'), 'variants', 'category']);

        $relatedProducts = Product::query()
            ->where('is_published', true)
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->with(['images' => fn ($q) => $q->orderBy('sort_order')->limit(1)])
            ->latest()
            ->limit(8)
            ->get(['id', 'title', 'price', 'old_price', 'category_id']);

        return Inertia::render('Catalog/ProductShow', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
