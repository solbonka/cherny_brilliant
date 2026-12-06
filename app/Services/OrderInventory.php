<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderInventory
{
    public function ensureAvailableForConfirmation(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $items = collect($order->items ?? []);
            $productIds = $items->pluck('id')->map(fn ($id): int => (int) $id)->unique()->sort()->values();
            $variantIds = $items->pluck('variant_id')->filter()->map(fn ($id): int => (int) $id)->unique()->sort()->values();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $variants = ProductVariant::query()
                ->whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $reservedByProduct = [];
            $reservedByVariant = [];

            Order::query()
                ->where('status', 'confirmed')
                ->whereKeyNot($order->getKey())
                ->get(['items'])
                ->each(function (Order $confirmedOrder) use (&$reservedByProduct, &$reservedByVariant): void {
                    foreach ($confirmedOrder->items ?? [] as $item) {
                        $productId = (int) ($item['id'] ?? 0);
                        $quantity = (int) ($item['quantity'] ?? 0);
                        $variantId = isset($item['variant_id']) ? (int) $item['variant_id'] : null;

                        $reservedByProduct[$productId] = ($reservedByProduct[$productId] ?? 0) + $quantity;

                        if ($variantId !== null) {
                            $reservedByVariant[$variantId] = ($reservedByVariant[$variantId] ?? 0) + $quantity;
                        }
                    }
                });

            $itemsByProduct = $items->groupBy(fn (array $item): int => (int) ($item['id'] ?? 0));

            foreach ($itemsByProduct as $productId => $productItems) {
                $product = $products->get($productId);
                $quantity = $productItems->sum('quantity');

                if (! $product) {
                    throw ValidationException::withMessages([
                        'status' => 'Товар из заказа больше не найден в каталоге.',
                    ]);
                }

                if ($product->stock !== null && ($reservedByProduct[$productId] ?? 0) + $quantity > (float) $product->stock) {
                    throw ValidationException::withMessages([
                        'status' => "Недостаточно общего остатка товара «{$product->title}» для подтверждения заказа.",
                    ]);
                }

                foreach ($productItems->whereNotNull('variant_id') as $item) {
                    $variantId = (int) $item['variant_id'];
                    $variant = $variants->get($variantId);

                    if (! $variant || $variant->product_id !== $productId) {
                        throw ValidationException::withMessages([
                            'status' => 'Вариант товара из заказа больше не найден.',
                        ]);
                    }

                    $variantQuantity = $productItems
                        ->where('variant_id', $variantId)
                        ->sum('quantity');

                    if ($variant->stock !== null && ($reservedByVariant[$variantId] ?? 0) + $variantQuantity > (float) $variant->stock) {
                        throw ValidationException::withMessages([
                            'status' => "Недостаточно остатка выбранного варианта товара «{$product->title}».",
                        ]);
                    }
                }
            }
        });
    }
}
