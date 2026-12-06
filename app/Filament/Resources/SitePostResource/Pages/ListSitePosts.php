<?php

namespace App\Filament\Resources\SitePostResource\Pages;

use App\Filament\Resources\SitePostResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSitePosts extends ListRecords
{
    protected static string $resource = SitePostResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
