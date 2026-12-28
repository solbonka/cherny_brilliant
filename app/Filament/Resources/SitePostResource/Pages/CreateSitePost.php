<?php

namespace App\Filament\Resources\SitePostResource\Pages;

use App\Filament\Resources\SitePostResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSitePost extends CreateRecord
{
    protected static string $resource = SitePostResource::class;

    public function getTitle(): string
    {
        return 'Новая публикация';
    }
}
