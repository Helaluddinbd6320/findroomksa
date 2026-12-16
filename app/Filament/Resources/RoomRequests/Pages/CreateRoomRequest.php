<?php

namespace App\Filament\Resources\RoomRequests\Pages;

use App\Filament\Resources\RoomRequests\RoomRequestResource;
use App\Services\MatchingService;
use Filament\Resources\Pages\CreateRecord;

class CreateRoomRequest extends CreateRecord
{
    protected static string $resource = RoomRequestResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['source'] = 'admin';

        return $data;
    }

    protected function afterCreate(): void
    {
        app(MatchingService::class)->matchRequest($this->getRecord());
    }
}