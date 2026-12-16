<?php

namespace App\Filament\Resources\Brokers\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BrokerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('phone')->password()->revealable()->autocomplete('off')->maxLength(20)
                ->helperText('Private. Saved in international format, e.g. +966...'),
            TextInput::make('license_no')->label('License no.')->maxLength(60),
            Textarea::make('notes')->label('Notes (private)')->rows(3),
            Toggle::make('is_active')->default(true),
        ]);
    }
}