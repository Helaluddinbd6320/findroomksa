<?php

namespace App\Filament\Resources\RoomRequests\Tables;

use App\Filament\Resources\ListingMatches\ListingMatchResource;
use App\Models\RoomRequest;
use App\Services\MatchingService;
use App\Support\AuditLog;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

class RoomRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('areas'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Received')->since()->sortable(),
                TextColumn::make('name')->placeholder('—'),
                TextColumn::make('whatsapp_masked')->label('WhatsApp'),
                TextColumn::make('areas.name')->label('Areas')->badge(),
                TextColumn::make('max_budget')->label('Budget')->numeric()->suffix(' SAR')->sortable(),
                TextColumn::make('term')
                    ->placeholder('Any')
                    ->formatStateUsing(fn ($state) => RoomRequest::TERMS[$state] ?? $state),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => RoomRequest::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'new' => 'info',
                        'link_sent' => 'warning',
                        'viewing' => 'primary',
                        'rented' => 'success',
                        'lost' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('source')->placeholder('—')->toggleable(),
                TextColumn::make('follow_up_at')->label('Follow-up')->date()->placeholder('—')->sortable(),
                TextColumn::make('last_contacted_at')->label('Last contact')->since()->placeholder('Never')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(RoomRequest::STATUSES),
                SelectFilter::make('areas')->relationship('areas', 'name')->multiple()->searchable()->preload(),
                Filter::make('needs_follow_up')
                    ->label('Needs follow-up')
                    ->toggle()
                    ->query(fn ($query) => $query->needingFollowUp()),
            ])
            ->recordActions([
                EditAction::make(),

                Action::make('showNumber')
                    ->label('Show number')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->authorize('view')
                    ->action(function (RoomRequest $record) {
                        Gate::authorize('view', $record);
                        AuditLog::record('phone_unmasked', $record, ['request_id' => $record->getKey()]);

                        Notification::make()->title('WhatsApp number')->body($record->whatsapp)->persistent()->send();
                    }),

                Action::make('markContacted')
                    ->label('Mark contacted')
                    ->icon(Heroicon::OutlinedCheck)
                    ->authorize('update')
                    ->action(function (RoomRequest $record) {
                        Gate::authorize('update', $record);
                        $record->update(['last_contacted_at' => now()]);
                        Notification::make()->title('Marked as contacted')->success()->send();
                    }),

                Action::make('setFollowUp')
                    ->label('Set follow-up date')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->authorize('update')
                    ->fillForm(fn (RoomRequest $record) => ['follow_up_at' => $record->follow_up_at])
                    ->schema([DatePicker::make('follow_up_at')->label('Follow-up date')->required()->minDate(today())])
                    ->action(function (RoomRequest $record, array $data) {
                        Gate::authorize('update', $record);
                        $record->update(['follow_up_at' => $data['follow_up_at']]);
                    }),

                Action::make('markLost')
                    ->label('Mark lost')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->authorize('update')
                    ->visible(fn (RoomRequest $record) => $record->status !== 'lost')
                    ->schema([
                        Select::make('lost_reason')->options(RoomRequest::LOST_REASONS)->required(),
                        Textarea::make('lost_note')->rows(2),
                    ])
                    ->action(function (RoomRequest $record, array $data) {
                        Gate::authorize('update', $record);
                        $record->update([
                            'status' => 'lost',
                            'lost_reason' => $data['lost_reason'],
                            'lost_note' => $data['lost_note'] ?? null,
                        ]);
                    }),

                Action::make('findMatches')
                    ->label('Find matches')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->authorize('update')
                    ->visible(fn (RoomRequest $record) => in_array($record->status, RoomRequest::OPEN_STATUSES, true))
                    ->action(function (RoomRequest $record, $livewire) {
                        Gate::authorize('update', $record);

                        $count = app(MatchingService::class)->matchRequest($record, withAi: true);

                        if ($count === 0) {
                            Notification::make()->title('No matching listings yet')->warning()->send();

                            return;
                        }

                        Notification::make()->title($count . ' matching listings')->success()->send();

                        $livewire->redirect(ListingMatchResource::getUrl('index', ['request' => $record->getKey()]));
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}