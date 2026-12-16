<?php

namespace App\Filament\Resources\RoomRequests\Pages;

use App\Filament\Resources\RoomRequests\RoomRequestResource;
use App\Models\RoomRequest;
use App\Services\MatchingService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRoomRequest extends EditRecord
{
    protected static string $resource = RoomRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    // internal_notes is in $hidden, so it is not part of attributesToArray(): fill it explicitly.
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['internal_notes'] = $this->getRecord()->internal_notes;

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord()->refresh();

        if (in_array($record->status, RoomRequest::OPEN_STATUSES, true)) {
            app(MatchingService::class)->matchRequest($record);
        }
    }
}