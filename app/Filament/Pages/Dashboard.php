<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\OrdersByStatusChart;
use App\Filament\Widgets\RecentOrdersWidget;
use App\Filament\Widgets\StatsOverviewWidget;
use App\Models\Order;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getHeaderWidgets(): array
    {
        $widgets = [
            StatsOverviewWidget::class,
        ];

        if (Order::exists()) {
            $widgets[] = OrdersByStatusChart::class;
        }

        return $widgets;
    }

    public function getHeaderWidgetsColumns(): int
    {
        return 2;
    }

    public function getWidgets(): array
    {
        return [
            RecentOrdersWidget::class,
        ];
    }
}
