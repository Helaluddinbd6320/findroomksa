<?php

namespace App\Filament\Resources\ListingReports;

use App\Filament\Resources\ListingReports\Pages\ListListingReports;
use App\Filament\Resources\ListingReports\Tables\ListingReportsTable;
use App\Models\ListingReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ListingReportResource extends Resource
{
    protected static ?string $model = ListingReport::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;
    protected static ?string $navigationLabel = 'Visitor reports';
    protected static ?int $navigationSort = 60;

    public static function table(Table $table): Table
    {
        return ListingReportsTable::configure($table);
    }

    public static function getNavigationBadge(): ?string
    {
        $open = ListingReport::whereNull('handled_at')->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListListingReports::route('/')];
    }
}