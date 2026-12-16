<?php

namespace App\Filament\Support;

use App\Models\Flat;
use App\Support\FlatDuplicates;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Validation\Rules\Unique;

/** Shared flat fields, used by the flat form and the "create flat" modal on the listing form. */
final class FlatFields
{
    public static function label(): TextInput
    {
        return TextInput::make('label')
            ->required()
            ->maxLength(120)
            ->live(onBlur: true)
            ->helperText('Internal name. Must be unique inside the area.')
            ->unique(
                table: 'flats',
                column: 'label',
                ignoreRecord: true,
                modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('area_id', $get('area_id')),
            );
    }

    /** Yellow warning shown when another flat has the same name in the area or the same location link. */
    public static function duplicateNotice(): Text
    {
        $similar = fn (Get $get) => FlatDuplicates::similar(
            $get('area_id'),
            $get('label'),
            $get('location_url'),
            $get('id'),
        );

        return Text::make(function (Get $get) use ($similar): string {
            $names = $similar($get)
                ->map(fn (Flat $flat) => "{$flat->area?->name} · {$flat->label}")
                ->implode(', ');

            return "Possible duplicate: {$names}. Check before saving.";
        })
            ->color('warning')
            ->visible(fn (Get $get): bool => $similar($get)->isNotEmpty())
            ->columnSpanFull();
    }
}