<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

class CategoryCatalog
{
    /**
     * @return Collection<int, array{id: int, name: string, products_count: int, image: ?string, is_featured: bool}>
     */
    public function tiles(): Collection
    {
        $roots = Category::with('childrenRecursive')
            ->whereNull('parent_id')
            ->orderBy('id')
            ->get();

        $productsPerCategory = Product::query()
            ->where('is_published', true)
            ->selectRaw('category_id, COUNT(*) as aggregate')
            ->groupBy('category_id')
            ->pluck('aggregate', 'category_id');

        $visibleCategories = $roots->flatMap(fn (Category $category) => $this->visibleTree($category));

        $subtrees = $visibleCategories
            ->mapWithKeys(fn (Category $category): array => [$category->id => $this->subtreeIds($category)]);

        $categoryImages = $this->previewImages($subtrees->flatten()->unique()->all());

        return $visibleCategories
            ->map(function (Category $category) use ($productsPerCategory, $subtrees, $categoryImages): array {
                $subtreeIds = $subtrees[$category->id];
                $count = collect($subtreeIds)
                    ->sum(fn (int $id): int => (int) ($productsPerCategory[$id] ?? 0));

                $imageCategoryId = collect($subtreeIds)
                    ->first(fn (int $id): bool => isset($categoryImages[$id]));

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'products_count' => $count,
                    'image' => $imageCategoryId !== null ? $categoryImages[$imageCategoryId] : null,
                    'is_featured' => (bool) $category->is_featured,
                ];
            })
            ->filter(fn (array $category): bool => $category['products_count'] > 0)
            ->sortByDesc('products_count')
            ->values();
    }

    /**
     * ID всех категорий (включая дочерние), помеченных is_featured, вместе с их потомками.
     *
     * @return array<int, int>
     */
    public function featuredSubtreeIds(): array
    {
        $roots = Category::with('childrenRecursive')
            ->whereNull('parent_id')
            ->get();

        $ids = [];

        foreach ($roots as $root) {
            foreach ($this->visibleTree($root) as $category) {
                if ($category->is_featured) {
                    $ids = array_merge($ids, $this->subtreeIds($category));
                }
            }
        }

        $ids = array_values(array_unique($ids));

        if ($ids === []) {
            $ids = Category::query()->pluck('id')->all();
        }

        return $ids;
    }

    /**
     * @param  array<int, int>  $categoryIds
     * @return array<int, string>
     */
    private function previewImages(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        return Product::query()
            ->where('is_published', true)
            ->whereIn('category_id', $categoryIds)
            ->with(['images' => fn ($query) => $query->orderByDesc('is_main')->orderBy('sort_order')->limit(1)])
            ->orderByDesc('id')
            ->get(['id', 'category_id'])
            ->unique('category_id')
            ->mapWithKeys(function (Product $product): array {
                $image = $product->images->first();

                return [$product->category_id => $image?->thumbnail_url ?: $image?->url];
            })
            ->filter()
            ->all();
    }

    private function visibleTree(Category $category): Collection
    {
        $items = $category->is_visible ? collect([$category]) : collect();

        foreach ($category->childrenRecursive ?? [] as $child) {
            $items = $items->merge($this->visibleTree($child));
        }

        return $items;
    }

    private function subtreeIds(Category $category): array
    {
        $ids = [$category->id];

        foreach ($category->childrenRecursive ?? [] as $child) {
            $ids = array_merge($ids, $this->subtreeIds($child));
        }

        return $ids;
    }
}
