<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum NeighborLevel: string implements HasLabel, HasColor
{
    case Adjacent = 'adjacent';
    case Nearby = 'nearby';

    public function getLabel(): string
    {
        return match ($this) {
            self::Adjacent => 'Adjacent',
            self::Nearby => 'Nearby',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Adjacent => 'success',
            self::Nearby => 'warning',
        };
    }
}