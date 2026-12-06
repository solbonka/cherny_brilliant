<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Jobs\SendTelegramOrderNotification;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^7\d{10}$/'],
            'address_id' => ['nullable', 'integer'],
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|exists:products,id',
            'items.*.variant_id' => 'nullable|integer|exists:product_variants,id',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1|max:99',
        ]);

        $data['items'] = collect($data['items'])
            ->groupBy(fn (array $item): string => $item['id'].':'.($item['variant_id'] ?? ''))
            ->map(fn ($items): array => [
                ...$items->first(),
                'quantity' => $items->sum('quantity'),
            ])
            ->values()
            ->all();

        $products = Product::query()
            ->with('images')
            ->where('is_published', true)
            ->whereIn('id', collect($data['items'])->pluck('id'))
            ->get()
            ->keyBy('id');

        $variants = ProductVariant::query()
            ->whereIn('id', collect($data['items'])->pluck('variant_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $items = collect($data['items'])->map(function ($item) use ($products, $variants) {
            $product = $products->get($item['id']);
            if (! $product) {
                throw ValidationException::withMessages([
                    'items' => 'Один из товаров больше не опубликован в магазине. Обновите корзину.',
                ]);
            }

            $variant = ! empty($item['variant_id']) ? $variants->get((int) $item['variant_id']) : null;
            if (! empty($item['variant_id']) && (! $variant || $variant->product_id !== $product->id)) {
                throw ValidationException::withMessages(['items' => 'Выбранный вариант товара недоступен. Обновите корзину.']);
            }
            $currentPrice = (int) round((float) ($variant?->price ?? $product->price));

            if ((int) round((float) $item['price']) !== $currentPrice) {
                throw ValidationException::withMessages([
                    'items' => 'Цена одного из товаров изменилась. Обновите корзину и проверьте сумму заказа.',
                ]);
            }

            $availableStock = $variant?->stock ?? $product->stock;
            if ($availableStock !== null && (int) $item['quantity'] > (float) $availableStock) {
                throw ValidationException::withMessages([
                    'items' => "Недостаточно остатка товара «{$product->title}». Обновите количество в корзине.",
                ]);
            }

            return [
                'id' => $product->id,
                'title' => $product->title,
                'variant_id' => $variant?->id,
                'variant_name' => $variant?->name,
                'size' => $variant?->size,
                'color' => $variant?->color,
                'price' => $currentPrice,
                'old_price' => $product->old_price ? (int) round((float) $product->old_price) : null,
                'quantity' => (int) $item['quantity'],
                'image' => $product->images->first()?->thumbnail_url ?? '/images/placeholder.jpg',
            ];
        })->toArray();

        collect($items)->groupBy('id')->each(function ($productItems, int $productId) use ($products): void {
            $product = $products->get($productId);

            if ($product?->stock !== null && $productItems->sum('quantity') > (float) $product->stock) {
                throw ValidationException::withMessages([
                    'items' => "Недостаточно общего остатка товара «{$product->title}». Обновите количество в корзине.",
                ]);
            }
        });

        $totalPrice = collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']);
        $totalItems = collect($items)->sum('quantity');
        $address = null;

        if (filled($data['address_id'] ?? null)) {
            if (! SiteSetting::bool('customer_addresses_enabled', false)) {
                throw ValidationException::withMessages(['address_id' => 'Сохранённые адреса сейчас отключены.']);
            }

            $address = $request->user()?->addresses()->find($data['address_id']);
            if (! $address) {
                throw ValidationException::withMessages(['address_id' => 'Выберите адрес из вашего кабинета.']);
            }
        }

        $order = Order::create([
            'user_id' => $request->user()?->id,
            'phone' => $data['phone'],
            'delivery_address' => $address?->only('label', 'recipient_name', 'phone', 'city', 'street', 'house', 'apartment', 'postal_code', 'comment'),
            'items' => $items,
            'total_price' => $totalPrice,
            'total_items' => $totalItems,
            'status' => 'new',
        ]);

        if (config('services.telegram.token') && config('services.telegram.admin_chat_id')) {
            SendTelegramOrderNotification::dispatch($order->id)->afterCommit();
        }

        return back();
    }
}
