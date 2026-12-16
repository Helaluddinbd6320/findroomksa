<?php

namespace App\Filament\Resources\RoomRequests;

use App\Filament\Resources\RoomRequests\Pages\CreateRoomRequest;
use App\Filament\Resources\RoomRequests\Pages\EditRoomRequest;
use App\Filament\Resources\RoomRequests\Pages\ListRoomRequests;
use App\Filament\Resources\RoomRequests\Schemas\RoomRequestForm;
use App\Filament\Resources\RoomRequests\Tables\RoomRequestsTable;
use App\Models\RoomRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RoomRequestResource extends Resource
{
    protected static ?string $model = RoomRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $navigationLabel = 'Requests';

    protected static ?string $modelLabel = 'request';

    protected static ?int $navigationSort = 20;

    public static function getNavigationBadge(): ?string
    {
        $count = RoomRequest::where('status', 'new')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return RoomRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RoomRequestsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoomRequests::route('/'),
            'create' => CreateRoomRequest::route('/create'),
            'edit' => EditRoomRequest::route('/{record}/edit'),
        ];
    }
}