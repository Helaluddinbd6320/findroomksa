<?php

namespace App\Filament\Widgets;

use App\Filament\Actions\MarkRentedAction;
use App\Filament\Actions\VerifiedTodayAction;
use App\Models\Listing;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class NeedsVerificationWidget extends TableWidget
{
    protected static ?int $sort = 3;
    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Needs verification')
            ->query(fn (): Builder => Listing::query()
                ->with('area')
                ->where('needs_verification', true)
                ->whereNotIn('status', ['draft', 'rented']))
            ->defaultSort('last_verified_at')
            ->paginated([5])
            ->columns([
                TextColumn::make('code'),
                TextColumn::make('area.name')->label('Area'),
                TextColumn::make('status')->badge(),
                TextColumn::make('last_verified_at')->label('Verified')->since()->placeholder('Never'),
            ])
            ->recordActions([
                VerifiedTodayAction::make(),
                MarkRentedAction::make(),
            ]);
    }
}