<?php

namespace App\Filament\Actions;

use App\Filament\Resources\ListingMatches\ListingMatchResource;
use App\Models\Listing;
use App\Services\MatchingService;
use App\Support\Val;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

class FindMatchesAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'findMatches';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Find matches')
            ->icon(Heroicon::OutlinedSparkles)
            ->authorize('update')
            ->action(function (Listing $record, $livewire) {
                Gate::authorize('update', $record);

                if (Val::of($record->status) !== 'available') {
                    Notification::make()
                        ->title('Only available listings can be matched')
                        ->warning()
                        ->send();

                    return;
                }

                $count = app(MatchingService::class)->matchListing($record, withAi: true);

                Notification::make()
                    ->title($count . ' matching requests')
                    ->success()
                    ->send();

                $livewire->redirect(
                    ListingMatchResource::getUrl('index', ['listing' => $record->getKey()])
                );
            });
    }
}