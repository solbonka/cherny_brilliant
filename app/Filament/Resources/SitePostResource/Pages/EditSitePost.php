<?php

namespace App\Filament\Resources\SitePostResource\Pages;

use App\Filament\Resources\SitePostResource;
use App\Models\SitePost;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSitePost extends EditRecord
{
    protected static string $resource = SitePostResource::class;

    public function getTitle(): string
    {
        return 'Редактировать публикацию';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('openOnSite')
                ->label('Открыть на сайте')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn (SitePost $record): string => route('news.show', $record))
                ->openUrlInNewTab()
                ->visible(fn (SitePost $record): bool => SitePost::query()->visibleOnSite()->whereKey($record)->exists()),
            Actions\DeleteAction::make(),
        ];
    }
}
