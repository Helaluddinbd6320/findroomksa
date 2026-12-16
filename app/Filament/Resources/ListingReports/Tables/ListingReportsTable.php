<?php

namespace App\Filament\Resources\ListingReports\Tables;

use App\Models\ListingReport;
use App\Services\ListingFreshness;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListingReportsTable
{
    private const REASONS = [
        'rented' => 'Already rented',
        'wrong_info' => 'Wrong information',
        'unreachable' => 'Cannot reach the contact',
        'other' => 'Other',
    ];

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('listing.code')->label('Listing')->searchable(),
                TextColumn::make('reason')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => self::REASONS[$state instanceof BackedEnum ? $state->value : $state] ?? (string) $state),
                TextColumn::make('note')->limit(50)->placeholder('—'),
                TextColumn::make('created_at')->label('Reported')->since()->sortable(),
                TextColumn::make('handled_at')->label('Handled')->since()->placeholder('Open'),
            ])
            ->filters([
                Filter::make('unhandled')
                    ->label('Open reports only')
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->whereNull('handled_at')),
            ])
            ->recordActions([
                Action::make('dismiss')
                    ->label('Dismiss')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('gray')
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription('The listing is still valid. It is marked verified today and all open reports for it are closed.')
                    ->visible(fn (ListingReport $record): bool => $record->handled_at === null)
                    ->action(fn (ListingReport $record) => app(ListingFreshness::class)->markVerified($record->listing)),
                Action::make('markRented')
                    ->label('Mark as rented')
                    ->icon(Heroicon::OutlinedKey)
                    ->color('warning')
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->visible(fn (ListingReport $record): bool => $record->handled_at === null)
                    ->action(fn (ListingReport $record) => app(ListingFreshness::class)->markRented($record->listing)),
            ]);
    }
}