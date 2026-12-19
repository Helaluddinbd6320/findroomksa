<?php

namespace App\Filament\Resources\Flats\RelationManagers;

use App\Filament\Resources\Listings\ListingResource;
use App\Models\Listing;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ListingsRelationManager extends RelationManager
{
    protected static string $relationship = 'listings';

    protected static ?string $title = 'Listings';

    /** Number of listings next to the tab title. */
    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord->listings()->count();

        return $count > 0 ? (string) $count : null;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->defaultSort('id', 'desc')
            ->recordUrl(fn (Listing $record): string => ListingResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('code')->label('Code')->searchable()->weight('bold'),
                TextColumn::make('offer_type')->label('Offered as')->badge(),
                TextColumn::make('price')
                    ->label('Price')
                    ->getStateUsing(fn (Listing $record): string => $record->priceLabel()),
                TextColumn::make('term')->badge(),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Listing $record): string => ListingResource::getUrl('edit', ['record' => $record])),
            ])
            ->emptyStateHeading('No listings yet')
            ->emptyStateDescription('Use "Add listing for this flat" at the top of this page.');
    }
}