<?php

use App\Http\Controllers\web\CartController;
use App\Http\Controllers\web\AccountController;
use App\Http\Controllers\web\CatalogController;
use App\Http\Controllers\web\FavoritesController;
use App\Http\Controllers\web\OrderController;
use App\Http\Controllers\web\SearchController;
use App\Http\Controllers\web\SitePostController;
use App\Models\Product;
use App\Models\SitePost;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    $products = Product::query()
        ->where('is_published', true)
        ->with(['images' => fn ($query) => $query->orderByDesc('is_main')->orderBy('sort_order')])
        ->orderByDesc('id')
        ->limit(8)
        ->get(['id', 'title', 'shop_title', 'description', 'shop_description', 'price', 'old_price']);
    $posts = SiteSetting::bool('homepage_posts_enabled', true)
        ? SitePost::query()
            ->visibleOnSite()
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('created_at')
            ->limit(3)
            ->get()
        : collect();

    return Inertia::render('Welcome', [
        'canRegister' => SiteSetting::bool('customer_registration_enabled', Features::enabled(Features::registration())),
        'products' => $products,
        'posts' => $posts,
    ]);
})->name('home');

Route::get('/api/search-products', [SearchController::class, 'index']);
Route::get('/favorites', [FavoritesController::class, 'index'])->name('favorites');
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::get('/api/cart/quote', [CartController::class, 'quote'])->middleware('throttle:20,1');
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:5,1')->name('orders.store');
Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('index');
    Route::put('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::post('/addresses', [AccountController::class, 'storeAddress'])->name('addresses.store');
    Route::put('/addresses/{address}', [AccountController::class, 'updateAddress'])->whereNumber('address')->name('addresses.update');
    Route::delete('/addresses/{address}', [AccountController::class, 'destroyAddress'])->whereNumber('address')->name('addresses.destroy');
    Route::put('/favorites', [FavoritesController::class, 'sync'])->name('favorites.sync');
});
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog');
Route::get('/catalog/{product}', [CatalogController::class, 'show'])
    ->name('catalog.product.show');
Route::get('/news', [SitePostController::class, 'index'])->name('news.index');
Route::get('/news/{sitePost}', [SitePostController::class, 'show'])->whereNumber('sitePost')->name('news.show');
Route::get('dashboard', fn () => redirect()->route('account.index'))
    ->middleware('auth')->name('dashboard');

require __DIR__.'/settings.php';
