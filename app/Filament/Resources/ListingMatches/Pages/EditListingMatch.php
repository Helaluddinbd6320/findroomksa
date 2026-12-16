<?php

namespace App\Filament\Resources\ListingMatches\Pages;

use App\Filament\Resources\ListingMatches\ListingMatchResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditListingMatch extends EditRecord
{
    protected static string $resource = ListingMatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
