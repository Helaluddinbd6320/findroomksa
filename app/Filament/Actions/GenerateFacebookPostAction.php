<?php

namespace App\Filament\Actions;

use App\Models\Listing;
use App\Models\Setting;
use App\Support\FacebookPost;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class GenerateFacebookPostAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'generateFacebookPost';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $refresh = function (Get $get, Set $set): void {
            $listing = Listing::with('area')->find($get('listing_id'));

            if ($listing) {
                $set('post', FacebookPost::render($listing, (string) $get('template'), (string) $get('src')));
            }
        };

        $this->label('Generate Facebook post')
            ->icon(Heroicon::OutlinedMegaphone)
            ->color('gray')
            ->authorize('view')
            ->modalHeading('Facebook post')
            ->modalDescription('Edit the template if you like. "Save template" keeps it for the next posts.')
            ->modalSubmitActionLabel('Save template')
            ->modalCancelActionLabel('Close')
            ->fillForm(function (Listing $record): array {
                $template = FacebookPost::template();

                return [
                    'listing_id' => $record->id,
                    'src' => 'fbgroup1',
                    'template' => $template,
                    'post' => FacebookPost::render($record->loadMissing('area'), $template, 'fbgroup1'),
                ];
            })
            ->schema([
                Hidden::make('listing_id'),
                TextInput::make('src')
                    ->label('Source tag (?src=)')
                    ->required()
                    ->alphaDash()
                    ->live(onBlur: true)
                    ->afterStateUpdated($refresh),
                Textarea::make('template')
                    ->rows(6)
                    ->required()
                    ->helperText('Variables: {code} {area} {offer_type} {price} {term} {suitable_for} {link}')
                    ->live(onBlur: true)
                    ->afterStateUpdated($refresh),
                Textarea::make('post')
                    ->label('Post (tap to select all, then copy)')
                    ->rows(7)
                    ->readOnly()
                    ->dehydrated(false)
                    ->extraInputAttributes(['onfocus' => 'this.select()']),
            ])
            ->action(function (array $data): void {
                Setting::put('facebook_post_template', $data['template']);

                Notification::make()->title('Template saved')->success()->send();
            });
    }
}