<?php

namespace App\Filament\Support;

use App\Models\City;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Selects
{
    /** Searchable area select with inline "create area". */
    public static function area(string $field = 'area_id', string $relationship = 'area'): Select
    {
        return Select::make($field)
            ->label('Area')
            ->relationship($relationship, 'name', modifyQueryUsing: fn (Builder $query) => $query->where('is_active', true)->orderBy('name'))
            ->searchable()
            ->preload()
            ->required()
            ->createOptionForm([
                Select::make('city_id')
                    ->label('City')
                    ->options(fn () => City::where('is_active', true)->pluck('name', 'id'))
                    ->default(fn () => City::where('slug', 'riyadh')->value('id'))
                    ->required(),
                TextInput::make('name')
                    ->required()
                    ->maxLength(120)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),
                TextInput::make('slug')->required()->unique('areas', 'slug'),
            ]);
    }

    /** "Open to" multi-select of countries with inline "create country". */
    public static function countries(): Select
    {
        return Select::make('countries')
            ->label('Open to')
            ->relationship('countries', 'name', modifyQueryUsing: fn (Builder $query) => $query->where('is_active', true)->orderBy('name'))
            ->multiple()
            ->searchable()
            ->preload()
            ->helperText('Leave empty for "Any country".')
            ->createOptionForm([
                TextInput::make('name')->required()->maxLength(120)->unique('countries', 'name'),
                TextInput::make('code')->maxLength(3),
            ]);
    }
}