<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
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
        ];
    }
}
