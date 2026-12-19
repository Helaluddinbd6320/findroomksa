<?php

namespace App\Filament\Resources\Listings\Schemas;

use App\Enums\BathroomType;
use App\Enums\BillingType;
use App\Enums\GenderPolicy;
use App\Enums\ListingStatus;
use App\Enums\OfferType;
use App\Enums\Promotion;
use App\Enums\Term;
use App\Enums\SupplyType;
use App\Filament\Resources\Flats\FlatResource;
use App\Filament\Support\FlatFields;
use App\Filament\Support\FlatOptions;
use App\Filament\Support\MediaFields;
use App\Filament\Support\Selects;
use App\Models\Area;
use App\Models\Flat;
use App\Models\Listing;
use App\Models\Room;
use App\Support\AuditLog;
use App\Support\Phone;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Operation;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;

class ListingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Listing code')->disabled()->dehydrated(false)->visibleOn(Operation::Edit),

            Tabs::make('listing')
                ->key('listing-tabs')
                ->persistTabInQueryString()
                ->columnSpanFull()
                ->tabs([
                    self::basicsTab(),
                    self::mediaTab(),
                    self::contactsTab(),
                    self::statusTab(),
                ]),
        ]);
    }

    private static function basicsTab(): Tab
    {
        $is = fn (OfferType $type) => fn (Get $get): bool => $get('offer_type') === $type->value;

        return Tab::make('Basics')->components([
            Section::make('Flat')->columns(2)->components([
                // Step 1: the area narrows the flat list. Not saved, the listing takes its area from the flat.
                Select::make('area_filter')
                    ->label('Area')
                    ->options(fn () => Area::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->live()
                    ->dehydrated(false)
                    ->afterStateHydrated(function (Select $component, ?Listing $record): void {
                        $component->state(
                            $record?->area_id ?? Flat::query()->whereKey(request()->integer('flat'))->value('area_id')
                        );
                    })
                    ->afterStateUpdated(fn (Set $set) => $set('flat_id', null))
                    ->helperText('Pick the area first, then choose the flat.'),

                // Step 2: the flat. Opened from a flat page, it arrives already selected (?flat=ID).
                Select::make('flat_id')
                    ->label('Flat')
                    ->default(fn () => request()->integer('flat') ?: null)
                    ->searchable()
                    ->live()
                    ->required()
                    ->options(fn (Get $get): array => FlatOptions::search('', $get('area_filter')))
                    ->getSearchResultsUsing(fn (string $search, Get $get): array => FlatOptions::search($search, $get('area_filter')))
                    ->getOptionLabelUsing(fn ($value): ?string => FlatOptions::label($value))
                    ->afterStateUpdated(fn (Set $set) => $set('room_id', null))
                    ->helperText('Type to search by flat name. Each flat shows its owner (masked) and how many listings it has.')
                    ->createOptionForm([
                        Selects::area()->live(),
                        FlatFields::label(),
                        Select::make('supply_type')->options(SupplyType::class)->required(),
                        TextInput::make('total_rooms')->numeric()->minValue(1)->default(1)->required(),
                        TextInput::make('total_bathrooms')->numeric()->minValue(1)->default(1)->required(),
                        FlatFields::duplicateNotice(),
                    ])
                    ->createOptionUsing(fn (array $data): int => Flat::create($data)->getKey()),
            ]),

            Section::make('What is offered')->columns(2)->components([
                ToggleButtons::make('offer_type')
                    ->options(OfferType::class)
                    ->inline()
                    ->live()
                    ->required()
                    ->columnSpanFull(),

                Select::make('room_id')
                    ->label('Room in the flat')
                    ->options(fn (Get $get) => Room::query()->where('flat_id', $get('flat_id'))->pluck('label', 'id'))
                    ->searchable()
                    ->required()
                    ->visible($is(OfferType::PrivateRoom))
                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        $belongs = Room::query()->whereKey($value)->where('flat_id', $get('flat_id'))->exists();

                        if (filled($value) && ! $belongs) {
                            $fail('This room does not belong to the selected flat.');
                        }
                    })
                    ->createOptionForm([
                        TextInput::make('label')->required()->maxLength(60)->placeholder('Room 1'),
                        TextInput::make('beds_total')->numeric()->minValue(1)->default(1)->required(),
                    ])
                    ->createOptionUsing(fn (array $data, Get $get): int => Room::create([...$data, 'flat_id' => $get('flat_id')])->getKey()),

                TextInput::make('bedrooms')->numeric()->minValue(1)->required()->visible($is(OfferType::WholeUnit)),
                TextInput::make('beds_available')->numeric()->minValue(1)->required()->visible($is(OfferType::BedSpace)),
            ]),

            Section::make('Suitable for')->columns(2)->components([
                ToggleButtons::make('gender_policy')->label('Suitable for')->options(GenderPolicy::class)->inline()->required()->columnSpanFull(),
                Selects::countries(),
                TextInput::make('nationality_note')->maxLength(160)->placeholder('Filipino residents only'),
            ]),

            Section::make('Price and term')->columns(2)->components([
                TextInput::make('price')
                    ->numeric()->minValue(1)->required()->suffix('SAR')
                    ->helperText(fn (Get $get): ?string => match ($get('offer_type')) {
                        'bed_space' => 'Price per bed',
                        'private_room' => 'Price per room',
                        'whole_unit' => 'Price for the whole flat',
                        default => null,
                    }),
                ToggleButtons::make('term')->options(Term::class)->inline()->required(),
                TextInput::make('deposit')->numeric()->minValue(0)->suffix('SAR'),
                DatePicker::make('available_from')->default(now())->required(),
                Select::make('furnished')
                    ->options(['yes' => 'Yes', 'no' => 'No'])
                    ->placeholder('Not set')
                    ->formatStateUsing(fn ($state) => $state === null ? null : ($state ? 'yes' : 'no'))
                    ->dehydrateStateUsing(fn ($state) => blank($state) ? null : $state === 'yes'),
            ]),

            Section::make('Bathroom')->columns(2)->components([
                ToggleButtons::make('bathroom_type')->options(BathroomType::class)->inline()->live()->required(),
                TextInput::make('bathroom_shared_with')->label('Shared with (people)')->numeric()->minValue(1)->required()
                    ->visible(fn (Get $get): bool => $get('bathroom_type') === BathroomType::Shared->value),
            ]),

            Section::make('Bills')->columns(2)->components([
                ...self::billing('electricity', 'Electricity'),
                ...self::billing('water', 'Water'),
            ]),
        ]);
    }

    /** @return array<int, \Filament\Schemas\Components\Component> */
    private static function billing(string $prefix, string $label): array
    {
        return [
            Select::make("{$prefix}_billing")->label($label)->options(BillingType::class)
                ->default(BillingType::Included->value)->live()->required(),
            TextInput::make("{$prefix}_amount")->label("{$label} amount")->numeric()->minValue(1)->suffix('SAR')->required()
                ->visible(fn (Get $get): bool => $get("{$prefix}_billing") === BillingType::Fixed->value),
        ];
    }

    private static function mediaTab(): Tab
    {
        return Tab::make('Media')
            ->badge(fn (?Listing $record) => $record?->photos()->count() ?: null)
            ->components([
                Section::make('Room photos')
                    ->description('Watermarked with the site name and the listing code.')
                    ->components([MediaFields::upload('room', 'Room photos')]),

                Section::make('Shared flat photos')
                    ->description('Belong to the flat and show on every listing of this flat.')
                    ->components([
                        MediaFields::upload('kitchen', 'Kitchen photos'),
                        MediaFields::upload('bathroom', 'Bathroom photos'),
                        MediaFields::upload('building', 'Building photos'),
                    ]),

                Section::make('Video')->components([MediaFields::video()]),
            ]);
    }

    private static function contactsTab(): Tab
    {
        // Both buttons need a saved listing and the right to update its flat.
        $canManage = fn (?Listing $record): bool => $record?->flat !== null
            && (bool) auth()->user()?->can('update', $record->flat);

        return Tab::make('Contacts and location')->components([
            Section::make('Admin only')
                ->description('Contacts and the location link are edited on the flat page. Numbers are masked here.')
                ->components([
                    Text::make(fn (?Listing $record): string => $record?->flat?->contacts
                        ->map(fn ($c) => "{$c->role->getLabel()}: {$c->name} ".Phone::mask($c->phone))
                        ->implode(' · ') ?: 'No contacts yet.'),

                    Actions::make([
                        Action::make('showContacts')
                            ->label('Show contact and location')
                            ->icon(Heroicon::OutlinedEye)
                            ->color('gray')
                            ->visible($canManage)
                            ->modalHeading('Contact and location')
                            ->modalDescription('Admin only. Opening this is recorded in the activity log.')
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Close')
                            ->modalContent(fn (?Listing $record): HtmlString => self::contactsModal($record)),

                        Action::make('editFlatContacts')
                            ->label('Edit flat contacts')
                            ->icon(Heroicon::OutlinedPencilSquare)
                            ->color('gray')
                            ->visible($canManage)
                            ->url(fn (?Listing $record): string => FlatResource::getUrl('edit', ['record' => $record->flat_id])),
                    ]),
                ]),
        ]);
    }

    /** Full numbers and the location link, for the admin only. Logged (at most once per 30 s per admin and flat). */
    private static function contactsModal(?Listing $record): HtmlString
    {
        $flat = $record?->flat;

        if (! $flat || ! auth()->user()?->can('update', $flat)) {
            return new HtmlString('');
        }

        if (Cache::add('contacts-opened:'.auth()->id().':'.$flat->getKey(), 1, 30)) {
            AuditLog::phoneUnmasked($flat, 'contacts');
        }

        $button = 'display:inline-block;padding:4px 10px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;margin:4px 6px 0 0;background:#fff;color:#111827;text-decoration:none;cursor:pointer';
        $copy = "navigator.clipboard.writeText(this.dataset.copy);this.textContent='Copied';";
        $html = '';

        foreach ($flat->contacts as $contact) {
            $phone = (string) $contact->phone;
            $digits = preg_replace('/\D+/', '', $phone);

            $html .= '<div style="padding:10px 0;border-bottom:1px solid #e5e7eb">'
                .'<div style="font-weight:600">'.e($contact->role->getLabel()).': '.e($contact->name).'</div>';

            if ($phone !== '') {
                $html .= '<div style="margin-top:2px">'.e($phone).'</div>'
                    .'<button type="button" style="'.$button.'" data-copy="'.e($phone).'" onclick="'.e($copy).'">Copy number</button>'
                    .'<a style="'.$button.'" href="https://wa.me/'.e($digits).'" target="_blank" rel="noopener">WhatsApp</a>';
            }

            $html .= '</div>';
        }

        if ($flat->contacts->isEmpty()) {
            $html .= '<p>No contacts yet. Add them on the flat page.</p>';
        }

        $location = (string) $flat->location_url;

        $html .= '<div style="padding-top:12px"><div style="font-weight:600">Location</div>';

        if (preg_match('#^https?://#i', $location)) {
            $html .= '<a style="'.$button.'" href="'.e($location).'" target="_blank" rel="noopener">Open in Maps</a>'
                .'<button type="button" style="'.$button.'" data-copy="'.e($location).'" onclick="'.e($copy).'">Copy link</button>';
        } else {
            $html .= '<p>No location link yet.</p>';
        }

        return new HtmlString($html.'</div>');
    }

    private static function statusTab(): Tab
    {
        $promoted = fn (Get $get): bool => ($get('promotion') ?? 'none') !== Promotion::None->value;

        return Tab::make('Status and promotion')->columns(2)->components([
            Select::make('status')->options(ListingStatus::class)->default(ListingStatus::Draft->value)->required(),
            Select::make('broker_id')->label('Broker')->relationship('broker', 'name')->searchable()->preload(),

            ToggleButtons::make('promotion')->options(Promotion::class)->inline()->default(Promotion::None->value)->live()->required()->columnSpanFull(),
            DateTimePicker::make('promoted_from')->visible($promoted),
            DateTimePicker::make('promoted_until')->after('promoted_from')->visible($promoted),
            TextInput::make('promotion_note')->label('Promotion note (private)')->maxLength(255)->columnSpanFull(),

            DateTimePicker::make('last_verified_at')
                ->label('Last verified at')
                ->readOnly()
                ->dehydrated(false)
                ->suffixAction(
                    Action::make('markVerified')
                        ->label('Verified now')
                        ->tooltip('Mark as verified now')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->visible(fn (?Listing $record): bool => filled($record))
                        ->action(function (?Listing $record, $livewire): void {
                            $record->update([
                                'last_verified_at' => now(),
                                'needs_verification' => false,
                            ]);

                            $livewire->refreshFormData(['last_verified_at']);

                            Notification::make()->title('Marked as verified')->success()->send();
                        }),
                ),
            Textarea::make('internal_notes')->rows(3)->columnSpanFull(),
        ]);
    }
}