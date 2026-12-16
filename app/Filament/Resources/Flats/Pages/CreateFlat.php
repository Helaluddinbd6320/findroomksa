<?php

namespace App\Filament\Resources\Flats\Pages;

use App\Filament\Concerns\HandlesMediaUploads;
use App\Filament\Resources\Flats\FlatResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFlat extends CreateRecord
{
    use HandlesMediaUploads;

    protected static string $resource = FlatResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->pullMedia($data);
    }

    protected function afterCreate(): void
    {
        $this->saveMedia($this->record);
    }
}