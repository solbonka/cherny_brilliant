<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use App\Filament\Resources\ProductResource;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $newOrders = Order::where('status', 'new')->count();
        $todayOrders = Order::whereDate('created_at', today())->count();
        $monthRevenue = Order::where('status', 'confirmed')
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total_price');
        $availableProducts = Product::whereNotNull('onec_ref')->where('stock', '>', 0)->count();
        $productsWithoutPhotos = Product::query()
            ->where('is_published', true)
            ->whereDoesntHave('images')
            ->count();
        $productsWithoutStock = Product::query()
            ->where('is_published', true)
            ->where(fn ($query) => $query
                ->where(fn ($stockQuery) => $stockQuery->whereNotNull('stock')->where('stock', '<=', 0))
                ->orWhere(fn ($variantQuery) => $variantQuery
                    ->whereHas('variants')
                    ->whereDoesntHave('variants', fn ($availableVariantQuery) => $availableVariantQuery->where('stock', '>', 0))))
            ->count();
        $recentlyUpdatedProducts = Product::query()
            ->where('updated_at', '>=', now()->subDays(7))
            ->count();

        return [
            Stat::make('Новые заказы', number_format($newOrders, 0, '', ' '))
                ->description('Ожидают обработки')
                ->descriptionIcon('heroicon-o-bell-alert')
                ->color($newOrders > 0 ? 'warning' : 'success'),

            Stat::make('Заказы сегодня', number_format($todayOrders, 0, '', ' '))
                ->description('Оформлено за день')
                ->descriptionIcon('heroicon-o-shopping-bag')
                ->color('primary'),

            Stat::make('Выручка за месяц', number_format($monthRevenue, 0, '', ' ').' ₽')
                ->description('По подтверждённым заказам')
                ->descriptionIcon('heroicon-o-currency-dollar')
                ->color('success'),

            Stat::make('Товары в наличии', number_format($availableProducts, 0, '', ' '))
                ->description('По остаткам из 1С')
                ->descriptionIcon('heroicon-o-tag')
                ->color('info'),

            Stat::make('Без фотографий', number_format($productsWithoutPhotos, 0, '', ' '))
                ->description('Опубликованные товары')
                ->descriptionIcon('heroicon-o-photo')
                ->color($productsWithoutPhotos > 0 ? 'warning' : 'success'),

            Stat::make('Нет в наличии', number_format($productsWithoutStock, 0, '', ' '))
                ->description('Опубликованные товары')
                ->descriptionIcon('heroicon-o-archive-box-x-mark')
                ->color($productsWithoutStock > 0 ? 'danger' : 'success'),

            Stat::make('Изменены за 7 дней', number_format($recentlyUpdatedProducts, 0, '', ' '))
                ->description('Открыть список товаров')
                ->descriptionIcon('heroicon-o-clock')
                ->url(ProductResource::getUrl('index'))
                ->color('primary'),
        ];
    }
}
