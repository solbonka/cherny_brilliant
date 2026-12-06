<?php

namespace App\Filament\Resources\Concerns;

use Filament\Actions\Action;
use Filament\Tables\Table;

trait HasTableLayoutToggle
{
    public bool $showTableAsCards = false;

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->content(fn ($livewire, $table) => $livewire->showTableAsCards
                ? view('filament.tables.cards', ['columns' => $table->getVisibleColumns(), 'table' => $table])
                : null)
            ->contentGrid(fn ($livewire): ?array => $livewire->showTableAsCards
                ? ['default' => 1, 'sm' => 2, 'xl' => 3]
                : null);
    }

    protected function getTableLayoutToggleAction(): Action
    {
        return Action::make('toggleTableLayout')
            ->label(fn (): string => $this->showTableAsCards ? 'Список' : 'Карточки')
            ->icon(fn (): string => $this->showTableAsCards ? 'heroicon-o-list-bullet' : 'heroicon-o-squares-2x2')
            ->color('gray')
            ->action(fn () => $this->toggleTableLayout());
    }

    public function toggleTableLayout(): void
    {
        $this->showTableAsCards = ! $this->showTableAsCards;
    }
}
