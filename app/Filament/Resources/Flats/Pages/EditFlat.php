<?php

namespace App\Filament\Resources\Flats\Pages;

use App\Filament\Concerns\HandlesMediaUploads;
use App\Filament\Resources\Flats\FlatResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFlat extends EditRecord
{
    use HandlesMediaUploads;

    protected static string $resource = FlatResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->restorePrivateData($data, ['address_note', 'location_url', 'internal_notes']);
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