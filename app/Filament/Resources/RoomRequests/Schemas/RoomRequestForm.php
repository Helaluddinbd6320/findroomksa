<?php

namespace App\Filament\Resources\RoomRequests\Schemas;

use App\Models\Area;
use App\Models\City;
use App\Models\Country;
use App\Models\RoomRequest;
use App\Support\Phone;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Operation;
use Illuminate\Support\Str;

class RoomRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Person')->columns(2)->components([
                TextInput::make('name')->maxLength(80),

                TextInput::make('whatsapp')
                    ->label('WhatsApp number')
                    ->tel()
                    ->required()
                    ->helperText('Saudi numbers may start with 05. Other countries need + and the country code.')
                    ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                        if (Phone::normalize($value) === null) {
                            $fail('Enter a valid WhatsApp number.');
                        }
                    })
                    ->visibleOn(Operation::Create),

                TextInput::make('whatsapp_masked')
                    ->label('WhatsApp number')
                    ->disabled()
                    ->dehydrated(false)
                    ->hiddenOn(Operation::Create),
            ]),

            Section::make('What they need')->columns(2)->components([
                Select::make('areas')
                    ->relationship('areas', 'name')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('name')->required()->maxLength(80),
                        Select::make('city_id')->label('City')->options(fn () => City::orderBy('name')->pluck('name', 'id'))->required(),
                    ])
                    ->createOptionUsing(fn (array $data) => Area::create([
                        'city_id' => $data['city_id'],
                        'name' => $data['name'],
                        'slug' => Str::slug($data['name']),
                        'is_active' => true,
                    ])->getKey()),

                Toggle::make('include_nearby')->label('Include nearby areas'),

                TextInput::make('max_budget')->label('Maximum budget')->numeric()->minValue(1)->required()->suffix('SAR'),

                Select::make('term')->options(RoomRequest::TERMS)->placeholder('Any'),

                Select::make('offer_type')->label('Looking for')->options(RoomRequest::OFFER_TYPES)->placeholder('Any'),

                Select::make('gender')->label('Suitable for')->options(RoomRequest::GENDERS)->required(),

                TextInput::make('people_count')->label('People')->numeric()->minValue(1)->maxValue(10)->default(1)->required(),

                Select::make('country_id')
                    ->label('Nationality')
                    ->relationship('country', 'name')
                    ->searchable()
                    ->preload()
                    ->createOptionForm([TextInput::make('name')->required()->maxLength(80)])
                    ->createOptionUsing(fn (array $data) => Country::create(['name' => $data['name'], 'is_active' => true])->getKey()),

                DatePicker::make('move_in_date'),
            ]),

            Section::make('Follow-up')->columns(2)->components([
                Select::make('status')
                    ->options(RoomRequest::STATUSES)
                    ->default('new')
                    ->required()
                    ->live(),

                DatePicker::make('follow_up_at')->label('Follow-up date'),

                Select::make('lost_reason')
                    ->options(RoomRequest::LOST_REASONS)
                    ->visible(fn ($get) => $get('status') === 'lost')
                    ->required(fn ($get) => $get('status') === 'lost'),

                Textarea::make('lost_note')
                    ->rows(2)
                    ->visible(fn ($get) => $get('status') === 'lost'),

                TextInput::make('source')->disabled()->dehydrated(false)->hiddenOn(Operation::Create),

                Textarea::make('internal_notes')->rows(3)->columnSpanFull(),
            ]),
        ]);
    }
}