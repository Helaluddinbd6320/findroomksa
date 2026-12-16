<?php

namespace App\Filament\Resources\Areas\Pages;

use App\Filament\Resources\Areas\AreaResource;
use App\Models\Area;
use App\Services\NeighborComputer;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListAreas extends ListRecords
{
    protected static string $resource = AreaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('computeNeighbors')
                ->label('Compute neighbors')
                ->icon('heroicon-o-arrows-pointing-out')
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('update', new Area()) ?? false)
                ->requiresConfirmation()
                ->modalDescription('Rebuilds adjacent/nearby links from latitude and longitude. Manually edited links are kept.')
                ->action(function (): void {
                    abort_unless(auth()->user()?->can('update', new Area()), 403);

                    $stats = app(NeighborComputer::class)->compute();

                    Notification::make()
                        ->title('Neighbors computed')
                        ->body("{$stats['saved']} pairs saved, {$stats['removed']} removed, {$stats['skipped_manual']} manual kept.")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}