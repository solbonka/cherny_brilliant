<?php

use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function createFavoriteProduct(array $overrides = []): Product
{
    return Product::query()->create([
        'title' => 'Товар в каталоге',
        'price' => 100,
        'is_published' => true,
        ...$overrides,
    ]);
}

it('shows only the authenticated user’s published favorite products', function () {
    $user = User::factory()->create();
    $favorite = createFavoriteProduct();
    createFavoriteProduct(['title' => 'Не избранный товар']);
    $unpublished = createFavoriteProduct(['title' => 'Скрытый товар', 'is_published' => false]);

    $user->favoriteProducts()->attach([$favorite->id, $unpublished->id]);

    $this->actingAs($user)
        ->get(route('favorites'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Favorites/Index')
            ->has('products', 1)
            ->where('products.0.id', $favorite->id)
            ->where('favoriteProductIds', [$favorite->id]));
});

it('shows an empty favorite list to guests', function () {
    $this->get(route('favorites'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Favorites/Index')
            ->has('products', 0)
            ->where('favoriteProductIds', []));
});

it('syncs only published products to the authenticated user’s favorites', function () {
    $user = User::factory()->create();
    $published = createFavoriteProduct();
    $unpublished = createFavoriteProduct(['is_published' => false]);

    $this->actingAs($user)
        ->putJson(route('account.favorites.sync'), [
            'product_ids' => [$published->id, $unpublished->id],
        ])
        ->assertOk()
        ->assertJsonPath('product_ids', [$published->id]);

    $this->assertDatabaseHas('favorite_products', [
        'user_id' => $user->id,
        'product_id' => $published->id,
    ]);
    $this->assertDatabaseMissing('favorite_products', [
        'user_id' => $user->id,
        'product_id' => $unpublished->id,
    ]);
});
