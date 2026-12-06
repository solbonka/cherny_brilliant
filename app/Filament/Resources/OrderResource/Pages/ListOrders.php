<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Filament\Resources\Concerns\HasTableLayoutToggle;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    use HasTableLayoutToggle;

    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->getTableLayoutToggleAction()];
    }

}
