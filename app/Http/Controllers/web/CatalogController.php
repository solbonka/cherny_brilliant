<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\CategoryCatalog;
use Illuminate\Support\Collection;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CatalogController extends Controller
{
    public function __construct(private CategoryCatalog $categoryCatalog) {}

    public function index(Request $request)
    {
        $isSale = $request->filled('sale');
        $isOuterwearGroup = $request->filled('group') && $request->query('group') === 'outerwear';

        $categories = Category::with('childrenRecursive')
            ->whereNull('parent_id')
            ->orderBy('id')
            ->get();

        $categories = $categories->flatMap(fn (Category $category) => $this->visibleCategoryTree($category));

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

        $products = Product::query()
            ->where('is_published', true)
            ->withCount('variants')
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

            // Фильтр распродажи
            ->when($isSale, function ($q) {
                $q->whereNotNull('old_price')->whereColumn('old_price', '>', 'price');
            })

            // Группа «Верхняя одежда» — только отмеченные категории и их подкатегории
            ->when($isOuterwearGroup && ($request->filled('all') || $isSale), function ($q) {
                $q->whereIn('category_id', $this->categoryCatalog->featuredSubtreeIds());
            })

            ->latest()
            ->paginate(12)
            ->withQueryString() // важно! сохраняет search и category_id в URL
            ->through(fn (Product $product): array => [
                'id' => $product->id,
                'title' => $product->title,
                'description' => $product->shop_description ?: $product->description,
                'price' => $product->price,
                'old_price' => $product->old_price,
                'stock' => $product->stock,
                'variants_count' => $product->variants_count,
                'images' => $product->images,
                'colors' => $product->variants->pluck('color')
                    ->when($product->color, fn ($colors) => $colors->push($product->color))
                    ->filter()->unique()->take(6)->values()->all(),
            ]);

        $tiles = $this->categoryCatalog->tiles();
        $outerwearTiles = $tiles->where('is_featured', true);

        if ($outerwearTiles->isEmpty()) {
            $outerwearTiles = $tiles;
        }

        $isLanding = ! $request->filled('search')
            && ! $request->filled('category_id')
            && ! $request->filled('length')
            && ! $request->filled('filler')
            && ! $isSale
            && ! $isOuterwearGroup;

        $showOuterwearMenu = $isOuterwearGroup && ! $request->filled('all') && ! $isSale;

        $saleCount = Product::query()
            ->where('is_published', true)
            ->whereNotNull('old_price')
            ->whereColumn('old_price', '>', 'price')
            ->count();

        return Inertia::render('Catalog/Index', [
            'products' => $products,
            'categories' => $categories,
            'isLanding' => $isLanding,
            'outerwearCount' => $outerwearTiles->sum('products_count'),
            'saleCount' => $saleCount,
            'categoryTiles' => ($isLanding || $showOuterwearMenu) ? $outerwearTiles->values() : null,

            'filters' => $request->only(['search', 'category_id', 'sale', 'group', 'all', 'length', 'filler']),
            'showFillerFilter' => $showFillerFilter,
        ]);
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
