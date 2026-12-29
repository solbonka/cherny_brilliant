<?php

use App\Http\Controllers\web\AccountController;
use App\Http\Controllers\web\CartController;
use App\Http\Controllers\web\CatalogController;
use App\Http\Controllers\web\FavoritesController;
use App\Http\Controllers\web\HomeController;
use App\Http\Controllers\web\InfoController;
use App\Http\Controllers\web\OrderController;
use App\Http\Controllers\web\ProductQuestionController;
use App\Http\Controllers\web\SearchController;
use App\Http\Controllers\web\SitemapController;
use App\Http\Controllers\web\SitePostController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/api/search-products', [SearchController::class, 'index']);
Route::get('/favorites', [FavoritesController::class, 'index'])->name('favorites');
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::get('/api/cart/quote', [CartController::class, 'quote'])->middleware('throttle:20,1');
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:5,1')->name('orders.store');
Route::post('/product-questions', [ProductQuestionController::class, 'store'])->middleware('throttle:10,1')->name('product-questions.store');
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
Route::get('/info/{page}', [InfoController::class, 'show'])->name('info.page');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow:\n\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']))->name('robots');
Route::get('dashboard', fn () => redirect()->route('account.index'))
    ->middleware('auth')->name('dashboard');

require __DIR__.'/settings.php';
