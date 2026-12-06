<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::with('childrenRecursive')
            ->whereNull('parent_id')
            ->orderBy('id')
            ->get();

        $categories = $categories->flatMap(fn (Category $category) => $this->visibleCategoryTree($category));

        $products = Product::query()
            ->where('is_published', true)
            ->withCount('variants')
            ->with(['images' => fn ($q) => $q->orderBy('sort_order')])
            ->with('category') // если нужно имя категории на фронте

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

            ->latest()
            ->paginate(12)
            ->withQueryString(); // важно! сохраняет search и category_id в URL

        return Inertia::render('Catalog/Index', [
            'products' => $products,
            'categories' => $categories,

            'filters' => $request->only(['search', 'category_id']),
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

        $product->load(['images' => fn ($q) => $q->orderBy('sort_order'), 'variants']);

        return Inertia::render('Catalog/ProductShow', [
            'product' => $product,
        ]);
    }
}
