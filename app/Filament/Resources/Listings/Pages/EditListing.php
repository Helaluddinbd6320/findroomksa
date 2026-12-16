<?php

namespace App\Filament\Resources\Listings\Pages;

use App\Filament\Concerns\HandlesMediaUploads;
use App\Filament\Resources\Listings\ListingResource;
use App\Filament\Actions\GenerateFacebookPostAction;
use App\Filament\Actions\MarkRentedAction;
use App\Filament\Actions\VerifiedTodayAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditListing extends EditRecord
{
    use HandlesMediaUploads;

    protected static string $resource = ListingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            VerifiedTodayAction::make(),
            MarkRentedAction::make(),
            GenerateFacebookPostAction::make(),
            DeleteAction::make(),

        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->restorePrivateData($data, ['promotion_note', 'internal_notes']);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->pullMedia($data);
    }

    protected function afterSave(): void
    {
        $this->saveMedia($this->record);
    }
}
