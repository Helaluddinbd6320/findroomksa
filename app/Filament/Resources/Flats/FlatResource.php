<?php

namespace App\Filament\Resources\Flats;

use App\Filament\RelationManagers\PhotosRelationManager;
use App\Filament\Resources\Flats\Pages\CreateFlat;
use App\Filament\Resources\Flats\Pages\EditFlat;
use App\Filament\Resources\Flats\Pages\ListFlats;
use App\Filament\Resources\Flats\RelationManagers\ContactsRelationManager;
use App\Filament\Resources\Flats\RelationManagers\ListingsRelationManager;
use App\Filament\Resources\Flats\Schemas\FlatForm;
use App\Filament\Resources\Flats\Tables\FlatsTable;
use App\Models\Flat;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FlatResource extends Resource
{
    protected static ?string $model = Flat::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 50;

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return FlatForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FlatsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ListingsRelationManager::class,
            ContactsRelationManager::class,
            PhotosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFlats::route('/'),
            'create' => CreateFlat::route('/create'),
            'edit' => EditFlat::route('/{record}/edit'),
        ];
    }
}