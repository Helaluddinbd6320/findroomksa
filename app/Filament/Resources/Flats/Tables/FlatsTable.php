<?php

namespace App\Filament\Resources\Flats\Tables;

use App\Enums\SupplyType;
use App\Filament\Actions\AskOwnerAction;
use App\Filament\Resources\Listings\ListingResource;
use App\Models\Flat;
use App\Support\OwnerMessage;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FlatsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['area', 'contacts']))
            ->columns([
                TextColumn::make('label')->searchable()->sortable(),
                TextColumn::make('area.name')->searchable()->sortable(),
                TextColumn::make('supply_type')->badge(),
                TextColumn::make('contact')
                    ->label('Contact')
                    ->state(fn (Flat $record): ?string => OwnerMessage::describe($record))
                    ->placeholder('No contact yet'),
                TextColumn::make('rooms_count')->counts('rooms')->label('Rooms'),
                TextColumn::make('listings_count')->counts('listings')->label('Listings'),
                TextColumn::make('broker.name'),
            ])
            ->filters([
                SelectFilter::make('area_id')->label('Area')->relationship('area', 'name')->searchable()->preload(),
                SelectFilter::make('supply_type')->options(SupplyType::class),
                Filter::make('no_listings')->label('Without listings')->toggle()
                    ->query(fn (Builder $query) => $query->doesntHave('listings')),
                Filter::make('no_contact')->label('Without contact')->toggle()
                    ->query(fn (Builder $query) => $query->doesntHave('contacts')),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                AskOwnerAction::forFlat(),
                Action::make('addListing')
                    ->label('Add listing')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (Flat $record): string => ListingResource::getUrl('create', ['flat' => $record->getKey()])),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}