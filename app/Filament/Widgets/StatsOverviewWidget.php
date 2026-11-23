<?php

namespace App\Filament\Widgets;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $totalRevenue = Order::sum('total_price') ?? 0;

        return [
            Stat::make('Всего заказов', number_format(Order::count(), 0, '', ' '))
                ->description('Заказов')
                ->descriptionIcon('heroicon-o-shopping-bag')
                ->color('primary'),

            Stat::make('Общая выручка', number_format($totalRevenue, 0, '', ' ').' ₽')
                ->description('Выручка')
                ->descriptionIcon('heroicon-o-currency-dollar')
                ->color('success'),

            Stat::make('Всего товаров', number_format(Product::count(), 0, '', ' '))
                ->description('Товаров')
                ->descriptionIcon('heroicon-o-tag')
                ->color('warning'),

            Stat::make('Всего категорий', number_format(Category::count(), 0, '', ' '))
                ->description('Категорий')
                ->descriptionIcon('heroicon-o-folder')
                ->color('info'),
        ];
    }
}
