<?php

namespace App\Filament\Actions;

use App\Models\Flat;
use App\Models\Listing;
use App\Support\OwnerMessage;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

final class AskOwnerAction
{
    /** Table action for the Flats table. */
    public static function forFlat(): Action
    {
        return Action::make('askOwner')
            ->label('Ask owner')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->tooltip(fn (Flat $record): ?string => OwnerMessage::describe($record))
            ->url(fn (Flat $record): ?string => OwnerMessage::forFlat($record), shouldOpenInNewTab: true)
            ->hidden(fn (Flat $record): bool => OwnerMessage::forFlat($record) === null);
    }

    /** Table action for the Listings table: asks about this exact room by its code. */
    public static function forListing(): Action
    {
        return Action::make('askOwner')
            ->label('Ask owner')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->tooltip(fn (Listing $record): ?string => OwnerMessage::describe($record->flat))
            ->url(fn (Listing $record): ?string => OwnerMessage::forListing($record), shouldOpenInNewTab: true)
            ->hidden(fn (Listing $record): bool => OwnerMessage::forListing($record) === null);
    }
}