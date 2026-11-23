<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

class OrdersByStatusChart extends ChartWidget
{
    protected static ?string $heading = 'Заказы по статусам';

    protected function getData(): array
    {
        $statusLabels = [
            'new' => 'Новые',
            'processing' => 'В обработке',
            'confirmed' => 'Подтверждены',
            'cancelled' => 'Отменены',
        ];

        $ordersByStatus = Order::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $labels = [];
        $data = [];

        foreach ($statusLabels as $key => $label) {
            $labels[] = $label;
            $data[] = $ordersByStatus[$key] ?? 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Количество заказов',
                    'data' => $data,
                    'backgroundColor' => [
                        'rgba(212, 175, 55, 0.6)',
                        'rgba(59, 130, 246, 0.6)',
                        'rgba(34, 197, 94, 0.6)',
                        'rgba(239, 68, 68, 0.6)',
                    ],
                    'borderColor' => [
                        'rgb(212, 175, 55)',
                        'rgb(59, 130, 246)',
                        'rgb(34, 197, 94)',
                        'rgb(239, 68, 68)',
                    ],
                    'borderWidth' => 1,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
