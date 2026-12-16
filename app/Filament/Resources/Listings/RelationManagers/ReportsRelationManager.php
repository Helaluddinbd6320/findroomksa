<?php

namespace App\Filament\Resources\Listings\RelationManagers;

use App\Filament\Resources\ListingReports\Tables\ListingReportsTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class ReportsRelationManager extends RelationManager
{
    protected static string $relationship = 'reports';
    protected static ?string $title = 'Visitor reports';

    public function table(Table $table): Table
    {
        return ListingReportsTable::configure($table);
    }
}