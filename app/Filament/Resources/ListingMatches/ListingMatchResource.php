<?php

namespace App\Filament\Resources\ListingMatches;

use App\Filament\Resources\ListingMatches\Pages\ListListingMatches;
use App\Filament\Resources\ListingMatches\Tables\ListingMatchesTable;
use App\Models\ListingMatch;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListingMatchResource extends Resource
{
    protected static ?string $model = ListingMatch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static ?string $navigationLabel = 'Matches';
    protected static ?string $modelLabel = 'match';

    protected static ?string $pluralModelLabel = 'matches';

    protected static ?int $navigationSort = 30;

    public static function canCreate(): bool
    {
        return false;
    }

    // Only matches that still matter: open request + available listing.
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('request', fn($q) => $q->open())
            ->whereHas('listing', fn($q) => $q->where('status', 'available'));
    }

    public static function table(Table $table): Table
    {
        return ListingMatchesTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => ListListingMatches::route('/')];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'primary'; // success, warning, danger, info, gray
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'মোট ম্যাচ';
    }
}
