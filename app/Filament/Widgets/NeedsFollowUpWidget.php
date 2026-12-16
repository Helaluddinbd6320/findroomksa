<?php

namespace App\Filament\Widgets;

use App\Models\RoomRequest;
use App\Queries\NeedsFollowUp;
use App\Support\Phone;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class NeedsFollowUpWidget extends TableWidget
{
    protected static ?int $sort = 2;
    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Needs follow-up')
            ->query(fn (): Builder => NeedsFollowUp::query())
            ->defaultSort('created_at')
            ->paginated([5])
            ->columns([
                TextColumn::make('name')->placeholder('No name'),
                TextColumn::make('whatsapp')->label('WhatsApp')->formatStateUsing(fn ($state): string => Phone::mask((string) $state)),
                TextColumn::make('max_budget')->label('Budget')->suffix(' SAR'),
                TextColumn::make('last_contacted_at')->label('Last contact')->since()->placeholder('Never'),
            ])
            ->recordActions([
                Action::make('markContacted')
                    ->label('Mark contacted')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->authorize('update')
                    ->action(fn (RoomRequest $record) => $record->forceFill([
                        'last_contacted_at' => now(),
                        'follow_up_at' => null, // the follow-up is done
                    ])->save()),
            ]);
    }
}