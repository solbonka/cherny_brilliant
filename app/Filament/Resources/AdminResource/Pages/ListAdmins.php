<?php

namespace App\Filament\Resources\AdminResource\Pages;

use App\Filament\Resources\AdminResource;
use App\Filament\Resources\Concerns\HasTableLayoutToggle;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAdmins extends ListRecords
{
    use HasTableLayoutToggle;

    protected static string $resource = AdminResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->getTableLayoutToggleAction(),
            Actions\CreateAction::make(),
        ];
    }
}
