<?php

namespace App\Filament\Resources\Flats\Schemas;

use App\Enums\SupplyType;
use App\Filament\Resources\Listings\ListingResource;
use App\Filament\Support\FlatFields;
use App\Filament\Support\MediaFields;
use App\Filament\Support\Selects;
use App\Models\Flat;
use App\Models\FlatContact;
use App\Support\Phone;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Operation;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class FlatForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Actions::make([
                Action::make('addListing')
                    ->label('Add listing for this flat')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (?Flat $record): ?string => $record
                        ? ListingResource::getUrl('create', ['flat' => $record->getKey()])
                        : null),
            ])->visibleOn(Operation::Edit),

            // Lets the duplicate check ignore the flat being edited.
            Hidden::make('id')->dehydrated(false),

            Section::make('Flat')->columns(2)->components([
                Selects::area()->live(),
                FlatFields::label(),
                Select::make('supply_type')->options(SupplyType::class)->required(),
                Select::make('broker_id')->label('Broker')->relationship('broker', 'name')->searchable()->preload(),

                TextInput::make('total_rooms')
                    ->numeric()->minValue(1)->default(1)->required()
                    ->live(onBlur: true)
                    ->suffixAction(
                        // Create only: on an existing flat this would replace the rooms and break listings that use them.
                        Action::make('generateRooms')
                            ->icon(Heroicon::OutlinedSquares2x2)
                            ->tooltip('Create Room 1 … Room N from this number')
                            ->visible(fn (string $operation): bool => $operation === 'create')
                            ->action(function (Get $get, Set $set): void {
                                $count = max(1, min(50, (int) $get('total_rooms')));

                                $set('rooms', collect(range(1, $count))
                                    ->mapWithKeys(fn (int $i) => [
                                        (string) Str::uuid() => ['label' => "Room {$i}", 'beds_total' => 1, 'is_occupied' => false],
                                    ])
                                    ->all());
                            })
                    ),

                TextInput::make('total_bathrooms')->numeric()->minValue(1)->default(1)->required(),
                TextInput::make('kitchen_shared_with')->numeric()->minValue(0)->helperText('How many people share the kitchen'),
                FlatFields::duplicateNotice(),
            ]),

            Section::make('Contacts (admin only)')
                ->description('Who to ask when a client wants a room here. For a sublet add the main tenant who rents the room out, and the owner (aqari) too. Numbers are masked after saving.')
                ->components([
                    Repeater::make('contacts')
                        ->relationship()
                        ->columns(2)
                        ->defaultItems(1)
                        ->addActionLabel('Add contact')
                        ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                        ->components([
                            Select::make('role')
                                ->options([
                                    'owner' => 'Owner',
                                    'main_tenant' => 'Main tenant',
                                    'broker' => 'Broker',
                                    'caretaker' => 'Caretaker',
                                ])
                                ->default('owner')
                                ->required(),
                            TextInput::make('name')->required()->maxLength(120),
                            TextInput::make('phone')
                                ->tel()
                                ->placeholder(fn (?FlatContact $record): string => $record
                                    ? Phone::mask($record->phone).' (leave empty to keep)'
                                    : '0501234567 or +966501234567')
                                ->required(fn (?FlatContact $record): bool => ! $record)
                                // Existing numbers are never put back into the form.
                                ->formatStateUsing(fn () => null)
                                ->dehydrated(fn ($state): bool => filled($state))
                                ->dehydrateStateUsing(fn ($state) => Phone::normalize((string) $state))
                                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                    if (filled($value) && Phone::normalize((string) $value) === null) {
                                        $fail('Enter a valid phone number, for example 0501234567.');
                                    }
                                }),
                            TextInput::make('notes')->maxLength(255),
                        ]),
                ]),

            Section::make('Rooms in this flat')
                ->description('Add all rooms of the flat, or none (for example when only the whole flat is rented out). Use the grid icon next to "Total rooms" to create them in one click.')
                ->components([
                    Repeater::make('rooms')
                        ->relationship()
                        ->columns(3)
                        ->defaultItems(0)
                        ->addActionLabel('Add room')
                        ->maxItems(fn (Get $get): ?int => ((int) $get('total_rooms')) ?: null)
                        ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                        ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            $added = count((array) $value);
                            $total = (int) $get('total_rooms');

                            if ($added > 0 && $added !== $total) {
                                $fail("Add all {$total} rooms or none (you added {$added}).");
                            }
                        })
                        ->components([
                            TextInput::make('label')->required()->maxLength(60)->distinct()->placeholder('Room 1'),
                            TextInput::make('beds_total')->numeric()->minValue(1)->default(1)->required(),
                            Toggle::make('is_occupied')->label('Occupied'),
                        ]),
                ]),

            Section::make('Private (admin only)')->columns(2)->components([
                TextInput::make('location_url')
                    ->label('Location link (Google Maps)')
                    ->url()
                    ->maxLength(500)
                    ->live(onBlur: true)
                    ->suffixAction(
                        Action::make('openInMaps')
                            ->icon(Heroicon::OutlinedMapPin)
                            ->url(fn (?string $state) => $state, shouldOpenInNewTab: true)
                            ->visible(fn (?string $state) => filled($state))
                    ),
                Textarea::make('address_note')->rows(2),
                Textarea::make('internal_notes')->rows(2)->columnSpanFull(),
            ]),

            Section::make('Shared photos and video')
                ->description('Shown on every listing of this flat.')
                ->components([
                    MediaFields::upload('kitchen', 'Kitchen photos'),
                    MediaFields::upload('bathroom', 'Bathroom photos'),
                    MediaFields::upload('building', 'Building photos'),
                    MediaFields::video(),
                ]),
        ]);
    }
}