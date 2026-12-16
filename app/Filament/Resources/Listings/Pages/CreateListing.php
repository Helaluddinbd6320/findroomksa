<?php

namespace App\Filament\Resources\Listings\Pages;

use App\Filament\Concerns\HandlesMediaUploads;
use App\Filament\Resources\Listings\ListingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateListing extends CreateRecord
{
    use HandlesMediaUploads;

    protected static string $resource = ListingResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->pullMedia($data);
    }

    protected function afterCreate(): void
    {
        $this->saveMedia($this->record);
    }
}