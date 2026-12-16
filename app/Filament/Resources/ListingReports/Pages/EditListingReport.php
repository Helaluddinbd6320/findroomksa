<?php

namespace App\Filament\Resources\ListingReports\Pages;

use App\Filament\Resources\ListingReports\ListingReportResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditListingReport extends EditRecord
{
    protected static string $resource = ListingReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
