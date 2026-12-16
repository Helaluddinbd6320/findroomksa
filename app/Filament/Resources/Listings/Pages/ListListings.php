<?php

namespace App\Filament\Resources\Listings\Pages;

use App\Enums\ListingStatus;
use App\Filament\Resources\Listings\ListingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListListings extends ListRecords
{
    protected static string $resource = ListingResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    public function getTabs(): array
    {
        $status = fn (ListingStatus $s) => Tab::make($s->getLabel())
            ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $s));

        return [
            'all' => Tab::make('All'),
            'available' => $status(ListingStatus::Available),
            'reserved' => $status(ListingStatus::Reserved),
            'rented' => $status(ListingStatus::Rented),
            'hidden' => $status(ListingStatus::Hidden),
            'needs_verification' => Tab::make('Needs verification')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('needs_verification', true)),
            'featured' => Tab::make('Featured')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('promotion', ['featured', 'sponsored'])),
        ];
    }
}