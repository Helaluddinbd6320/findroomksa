<?php

namespace App\Filament\Actions;

use App\Models\Listing;
use App\Services\ListingFreshness;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class VerifiedTodayAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'verifiedToday';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Verified today')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->authorize('update')
            ->visible(fn (Listing $record): bool => ! in_array($record->getRawOriginal('status'), ['draft', 'rented'], true))
            ->action(function (Listing $record): void {
                app(ListingFreshness::class)->markVerified($record);

                Notification::make()->title('Marked as verified today')->success()->send();
            });
    }
}