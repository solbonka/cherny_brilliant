<?php

use App\Models\Product;

it('returns the first catalog batch and supports loading the next batch', function () {
    foreach (range(1, 13) as $index) {
        Product::query()->forceCreate([
            'title' => "Товар {$index}",
            'price' => 1000,
            'is_published' => true,
            'created_at' => now()->addSeconds($index),
            'updated_at' => now()->addSeconds($index),
        ]);
    }

    $this->get('/catalog')
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Index')
            ->has('products.data', 12)
            ->where('products.data.0.id', 13));

    $this->get('/catalog?page=2')
        ->assertInertia(fn ($page) => $page
            ->component('Catalog/Index')
            ->has('products.data', 1)
            ->where('products.data.0.id', 1));
});
