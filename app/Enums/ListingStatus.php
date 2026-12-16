<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum ListingStatus: string implements HasLabel, HasColor
{
    case Draft = 'draft';
    case Available = 'available';
    case Reserved = 'reserved';
    case Rented = 'rented';
    case Hidden = 'hidden';

    public function getLabel(): string
    {
        return Str::headline($this->name);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Available => 'success',
            self::Reserved => 'warning',
            self::Rented => 'info',
            self::Hidden => 'danger',
        };
    }
}