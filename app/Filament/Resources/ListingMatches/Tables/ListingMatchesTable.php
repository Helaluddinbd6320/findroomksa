<?php

namespace App\Filament\Resources\ListingMatches\Tables;

use App\Models\ListingMatch;
use App\Models\RoomRequest;
use App\Support\WhatsappLink;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\HtmlString;

class ListingMatchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['request.areas', 'listing.area', 'listing.countries']))
            ->defaultSort('score', 'desc')
            ->recordUrl(null)
            ->columns([
                TextColumn::make('listing.code')->label('Listing')->badge()->searchable(),
                TextColumn::make('request.whatsapp_masked')->label('Person'),
                TextColumn::make('wants')
                    ->label('Wants')
                    ->state(fn (ListingMatch $r) => $r->request->areas->pluck('name')->join(', '))
                    ->description(fn (ListingMatch $r) => 'Up to ' . number_format($r->request->max_budget) . ' SAR · '
                        . (RoomRequest::TERMS[$r->request->term] ?? 'Any term')),
                TextColumn::make('level')
                    ->badge()
                    ->formatStateUsing(fn ($state) => ucfirst($state))
                    ->description(fn (ListingMatch $r) => $r->score . '/100')
                    ->color(fn ($state) => match ($state) {
                        'strong' => 'success',
                        'good' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('reason')->wrap()->width('18rem'),
                TextColumn::make('nationality_warning')
                    ->label('Check')
                    ->badge()
                    ->color('warning')
                    ->state(function (ListingMatch $r) {
                        if ($r->listing->countries->isNotEmpty() && ! $r->request->country_id) {
                            return 'Open to: ' . $r->listing->countries->pluck('name')->join(', ') . ' only. Confirm before sending';
                        }

                        return null;
                    }),
                TextColumn::make('sent_at')->label('Sent')->since()->placeholder('Not sent'),
            ])
            ->filters([
                SelectFilter::make('listing_id')
                    ->label('Listing')
                    ->relationship('listing', 'code')
                    ->searchable()
                    ->preload()
                    ->default(fn () => request()->query('listing')),

                // Shows masked numbers only. Opened from Requests > Find matches via ?request={id}.
                SelectFilter::make('request_id')
                    ->label('Person')
                    ->options(fn (): array => RoomRequest::query()
                        ->latest('id')
                        ->limit(200)
                        ->get()
                        ->mapWithKeys(fn (RoomRequest $r) => [
                            $r->getKey() => $r->whatsapp_masked . ($r->name ? ' · ' . $r->name : ''),
                        ])
                        ->all())
                    ->searchable()
                    ->default(fn () => request()->query('request')),

                SelectFilter::make('level')->options(['strong' => 'Strong', 'good' => 'Good', 'possible' => 'Possible']),
            ])
            ->recordActions([
                Action::make('send')
                    ->label(fn (ListingMatch $record) => $record->sent_at ? 'Link sent' : 'Send link on WhatsApp')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color(fn (ListingMatch $record) => $record->sent_at ? 'gray' : 'success')
                    ->authorize('update')
                    ->url(fn (ListingMatch $record) => URL::signedRoute('matches.send', ['listingMatch' => $record->getKey()]))
                    ->openUrlInNewTab()
                    ->extraAttributes(fn (ListingMatch $record) => $record->sent_at
                        ? ['x-on:click' => "if (! confirm('This link was already sent. Send again?')) { \$event.preventDefault() }"]
                        : []),

                Action::make('preview')
                    ->label('Preview message')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading('Message preview')
                    ->modalContent(fn (ListingMatch $record) => new HtmlString(
                        '<p style="white-space:pre-line">' . e(WhatsappLink::message($record)) . '</p>'
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->action(fn () => null),
            ]);
    }
}