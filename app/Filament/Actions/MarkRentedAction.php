<?php

namespace App\Filament\Actions;

use App\Models\Listing;
use App\Services\ListingFreshness;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class MarkRentedAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'markRented';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Mark as rented')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->authorize('update')
            ->requiresConfirmation()
            ->visible(fn (Listing $record): bool => $record->getRawOriginal('status') !== 'rented')
            ->action(function (Listing $record): void {
                app(ListingFreshness::class)->markRented($record);

                Notification::make()->title('Listing marked as rented')->success()->send();
            });
    }
}