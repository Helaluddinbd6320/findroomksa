<?php

namespace App\Filament\Resources\ListingReports\Tables;

use App\Filament\Support\ContactsModal;
use App\Models\ListingReport;
use App\Services\ListingFreshness;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['listing.flat.contacts']))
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
                Action::make('contactFlat')
                    ->label('Contact flat')
                    ->icon(Heroicon::OutlinedPhone)
                    ->color('gray')
                    ->visible(fn (ListingReport $record): bool => $record->listing?->flat !== null
                        && (bool) auth()->user()?->can('update', $record->listing->flat))
                    ->modalHeading(fn (ListingReport $record): string => 'Contact for '.$record->listing?->code)
                    ->modalDescription('Admin only. Opening this is recorded in the activity log.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(fn (ListingReport $record): HtmlString => ContactsModal::html($record->listing?->flat)),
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