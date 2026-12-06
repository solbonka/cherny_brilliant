<?php

use App\Models\Order;
use App\Models\Product;
use App\Services\OrderInventory;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;

function createOrderProduct(array $overrides = []): Product
{
    return Product::query()->create([
        'title' => 'Тестовый товар',
        'price' => 100,
        'stock' => 5,
        'is_published' => true,
        ...$overrides,
    ]);
}

function createTestOrder(Product $product, int $quantity, string $status = 'new'): Order
{
    return Order::query()->create([
        'phone' => '71234567890',
        'items' => [[
            'id' => $product->id,
            'title' => $product->title,
            'price' => 100,
            'quantity' => $quantity,
        ]],
        'total_price' => 100 * $quantity,
        'total_items' => $quantity,
        'status' => $status,
    ]);
}

it('creates an order using the current product price', function () {
    Queue::fake();
    $product = createOrderProduct();

    $this->post(route('orders.store'), [
        'phone' => '71234567890',
        'items' => [[
            'id' => $product->id,
            'price' => 100,
            'quantity' => 2,
        ]],
    ])->assertRedirect();

    $this->assertDatabaseHas('orders', [
        'total_price' => 200,
        'total_items' => 2,
    ]);
});

it('rejects repeated order lines whose combined quantity exceeds stock', function () {
    $product = createOrderProduct(['stock' => 3]);

    $this->from('/cart')->post(route('orders.store'), [
        'phone' => '71234567890',
        'items' => [
            ['id' => $product->id, 'price' => 100, 'quantity' => 2],
            ['id' => $product->id, 'price' => 100, 'quantity' => 2],
        ],
    ])->assertSessionHasErrors('items');

    $this->assertDatabaseCount('orders', 0);
});

it('does not confirm an order when previously confirmed orders consume the stock', function () {
    $product = createOrderProduct(['stock' => 5]);
    createTestOrder($product, 4, 'confirmed');
    $pendingOrder = createTestOrder($product, 2);

    expect(fn () => app(OrderInventory::class)->ensureAvailableForConfirmation($pendingOrder))
        ->toThrow(ValidationException::class);
});
