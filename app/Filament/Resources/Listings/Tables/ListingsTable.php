<?php

namespace App\Filament\Resources\Listings\Tables;

use App\Enums\ListingStatus;
use App\Enums\OfferType;
use App\Filament\Actions\AskOwnerAction;
use App\Filament\Actions\FindMatchesAction;
use App\Filament\Actions\GenerateFacebookPostAction;
use App\Filament\Actions\MarkRentedAction;
use App\Filament\Actions\VerifiedTodayAction;
use App\Queries\NeedsVerification;
use App\Queries\RentedThisMonth;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['flat.contacts', 'flat.area', 'area']))
            ->columns([
                ImageColumn::make('cover.thumb_path')->label('')->disk('public')->visibility('public')->square()->imageHeight(48),
                TextColumn::make('code')->searchable()->sortable()->weight('bold'),
                TextColumn::make('area.name')->sortable(),
                TextColumn::make('offer_type')->label('Offered as')->badge(),
                TextColumn::make('price')->numeric()->suffix(' SAR')->sortable(),
                TextColumn::make('term')->badge(),
                TextColumn::make('gender_policy')->label('Suitable for')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('promotion')->badge()->color('warning')
                    ->formatStateUsing(fn($state) => $state->value === 'none' ? null : $state->getLabel()),
                TextColumn::make('last_verified_at')->label('Checked')->since()->sortable(),
                IconColumn::make('needs_verification')->boolean()->label('Needs check'),
            ])
            ->filters([
                SelectFilter::make('status')->options(ListingStatus::class),
                SelectFilter::make('area_id')->label('Area')->relationship('area', 'name')->searchable()->preload(),
                SelectFilter::make('offer_type')->label('Offered as')->options(OfferType::class),
                // Same rule as the dashboard card, so the counts always match.
                Filter::make('needs_verification')->toggle()
                    ->query(fn(Builder $query) => NeedsVerification::apply($query)),
                Filter::make('rented_this_month')->label('Rented this month')->toggle()
                    ->query(fn(Builder $query) => RentedThisMonth::apply($query)),
                Filter::make('featured')->toggle()
                    ->query(fn(Builder $query) => $query->whereIn('promotion', ['featured', 'sponsored'])),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                AskOwnerAction::forListing(),
                ActionGroup::make([
                    VerifiedTodayAction::make(),
                    MarkRentedAction::make(),
                    GenerateFacebookPostAction::make(),
                ]),
                EditAction::make(),
                FindMatchesAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}