<?php

namespace App\Filament\Resources\RoomRequests\Pages;

use App\Filament\Resources\RoomRequests\RoomRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRoomRequests extends ListRecords
{
    protected static string $resource = RoomRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}