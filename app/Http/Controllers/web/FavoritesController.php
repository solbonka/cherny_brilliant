<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class FavoritesController extends Controller
{
    /**
     * Показать страницу избранного
     */
    public function index(Request $request): Response
    {
        $products = $request->user()
            ? $request->user()->favoriteProducts()
                ->where('is_published', true)
                ->with(['images' => fn ($query) => $query->orderBy('sort_order')])
                ->get()
            : collect();

        return Inertia::render('Favorites/Index', [
            'products' => $products,
            'favoriteProductIds' => $products->pluck('id')->all(),
        ]);
    }

    public function sync(Request $request): SymfonyResponse
    {
        $data = $request->validate([
            'product_ids' => ['present', 'array', 'max:500'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
        ]);

        $ids = Product::query()
            ->where('is_published', true)
            ->whereIn('id', $data['product_ids'])
            ->pluck('id')
            ->all();

        $request->user()->favoriteProducts()->sync($ids);

        if ($request->expectsJson()) {
            return response()->json(['product_ids' => $ids]);
        }

        return back();
    }
}
