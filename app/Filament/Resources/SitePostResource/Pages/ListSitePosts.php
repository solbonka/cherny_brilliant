<?php

namespace App\Filament\Resources\SitePostResource\Pages;

use App\Filament\Resources\SitePostResource;
use App\Filament\Resources\Concerns\HasTableLayoutToggle;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSitePosts extends ListRecords
{
    use HasTableLayoutToggle;

    protected static string $resource = SitePostResource::class;

    public function getTitle(): string
    {
        return 'Новости и акции';
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->getTableLayoutToggleAction(),
            Actions\CreateAction::make()
                ->label('Новая публикация')
                ->icon('heroicon-o-plus'),
        ];
    }
}
