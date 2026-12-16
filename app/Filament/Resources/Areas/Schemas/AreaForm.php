<?php

namespace App\Filament\Resources\Areas\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class AreaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('city_id')
                ->relationship('city', 'name')
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('name')
                ->required()
                ->maxLength(100)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Set $set, ?string $state, string $operation): void {
                    if ($operation === 'create') {
                        $set('slug', Str::slug($state ?? ''));
                    }
                }),
            TextInput::make('slug')
                ->required()
                ->maxLength(120)
                ->unique(ignoreRecord: true),
            TagsInput::make('aliases')
                ->helperText('Other English spellings, e.g. Jardiyah, Al Jaradiyah.')
                ->columnSpanFull(),
            TextInput::make('lat')
                ->numeric()
                ->minValue(-90)
                ->maxValue(90)
                ->label('Latitude'),
            TextInput::make('lng')
                ->numeric()
                ->minValue(-180)
                ->maxValue(180)
                ->label('Longitude'),
            Toggle::make('is_active')
                ->default(true),
        ]);
    }
}