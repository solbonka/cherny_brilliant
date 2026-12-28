<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SitePost;
use App\Models\SiteSetting;
use App\Services\CategoryCatalog;
use Inertia\Inertia;
use Laravel\Fortify\Features;

class HomeController extends Controller
{
    public function __construct(private CategoryCatalog $categoryCatalog) {}

    public function __invoke()
    {
        $productColumns = ['id', 'title', 'shop_title', 'description', 'shop_description', 'price', 'old_price', 'color', 'stock'];
        $productRelations = [
            'images' => fn ($query) => $query->orderByDesc('is_main')->orderBy('sort_order'),
            'variants' => fn ($query) => $query->select('product_id', 'color')->whereNotNull('color')->where('color', '!=', ''),
        ];

        $mapHomepageProduct = fn (Product $product): array => [
            'id' => $product->id,
            'title' => $product->title,
            'price' => $product->price,
            'old_price' => $product->old_price,
            'stock' => $product->variants_count > 0 ? $product->variants_sum_stock : $product->stock,
            'images' => $product->images,
            'colors' => $product->variants->pluck('color')
                ->when($product->color, fn ($colors) => $colors->push($product->color))
                ->filter()->unique()->take(6)->values()->all(),
        ];

        $products = Product::query()
            ->where('is_published', true)
            ->where('is_featured', true)
            ->with($productRelations)
            ->withCount('variants')
            ->withSum('variants', 'stock')
            ->orderByDesc('id')
            ->limit(20)
            ->get($productColumns)
            ->map($mapHomepageProduct);

        if ($products->isEmpty()) {
            $products = Product::query()
                ->where('is_published', true)
                ->with($productRelations)
                ->withCount('variants')
                ->withSum('variants', 'stock')
                ->orderByDesc('id')
                ->limit(8)
                ->get($productColumns)
                ->map($mapHomepageProduct);
        }

        $saleProducts = Product::query()
            ->where('is_published', true)
            ->whereNotNull('old_price')
            ->whereColumn('old_price', '>', 'price')
            ->with($productRelations)
            ->withCount('variants')
            ->withSum('variants', 'stock')
            ->orderByDesc('id')
            ->limit(12)
            ->get($productColumns)
            ->map($mapHomepageProduct);

        $posts = SiteSetting::bool('homepage_posts_enabled', true)
            ? SitePost::query()
                ->visibleOnSite()
                ->orderByRaw('COALESCE(published_at, created_at) DESC')
                ->orderByDesc('created_at')
                ->limit(10)
                ->get()
            : collect();

        $tiles = $this->categoryCatalog->tiles();
        $featuredTiles = $tiles->where('is_featured', true);

        return Inertia::render('Welcome', [
            'canRegister' => SiteSetting::bool('customer_registration_enabled', Features::enabled(Features::registration())),
            'products' => $products,
            'saleProducts' => $saleProducts,
            'categories' => ($featuredTiles->isNotEmpty() ? $featuredTiles : $tiles)->take(12)->values(),
            'posts' => $posts,
        ]);
    }
}
