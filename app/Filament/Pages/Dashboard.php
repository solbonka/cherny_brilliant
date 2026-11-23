<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\OrdersByStatusChart;
use App\Filament\Widgets\RecentOrdersWidget;
use App\Filament\Widgets\StatsOverviewWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getHeaderWidgets(): array
    {
        return [
            StatsOverviewWidget::class,
            OrdersByStatusChart::class,
        ];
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
