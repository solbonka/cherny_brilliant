<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(Request $request): Response
    {
        $addressesEnabled = SiteSetting::bool('customer_addresses_enabled', false);
        $addresses = $addressesEnabled
            ? $request->user()?->addresses()->orderByDesc('is_default')->orderByDesc('created_at')->get()
            : collect();

        return Inertia::render('Cart/Index', [
            'addressesEnabled' => $addressesEnabled,
            'addresses' => $addresses ?? [],
            'defaultAddressId' => $addresses?->firstWhere('is_default', true)?->id,
            'profilePhone' => $request->user()?->phone,
            'isAuthenticated' => $request->user() !== null,
        ]);
    }

    public function quote(Request $request)
    {
        $data = $request->validate(['items' => 'required|string|max:4000']);
        $pairs = collect(explode(',', $data['items']))->take(100)->map(function (string $pair): ?array {
            [$id, $variantId] = array_pad(explode(':', $pair, 2), 2, '');

            return ctype_digit($id) && ($variantId === '' || ctype_digit($variantId)) ? [(int) $id, $variantId === '' ? null : (int) $variantId] : null;
        })->filter()->values();
        $products = Product::query()->with(['images' => fn ($query) => $query->orderBy('sort_order'), 'variants'])
            ->where('is_published', true)
            ->whereIn('id', $pairs->pluck(0)->unique())->get()->keyBy('id');
        $result = $pairs->map(function (array $pair) use ($products): ?array {
            $product = $products->get($pair[0]);
            if (! $product) {
                return null;
            }
            $variant = $pair[1] ? $product->variants->firstWhere('id', $pair[1]) : null;
            if ($pair[1] && ! $variant) {
                return null;
            }

            return [
                'id' => $product->id,
                'variantId' => $variant?->id,
                'variantName' => $variant?->name,
                'size' => $variant?->size,
                'color' => $variant?->color,
                'title' => $product->title,
                'description' => $product->description,
                'price' => (int) round((float) ($variant?->price ?? $product->price)),
                'old_price' => $product->old_price ? (int) round((float) $product->old_price) : null,
                'stock' => ($variant?->stock ?? $product->stock) === null ? null : (float) ($variant?->stock ?? $product->stock),
                'image' => $product->images->first()?->thumbnail_url ?? '/images/placeholder.jpg',
            ];
        })->filter()->values();

        return response()->json(['products' => $result]);
    }
}
