<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum OfferType: string implements HasLabel
{
    case WholeUnit = 'whole_unit';
    case PrivateRoom = 'private_room';
    case BedSpace = 'bed_space';

    public function getLabel(): string
    {
        return match ($this) {
            self::WholeUnit => 'Whole flat',
            self::PrivateRoom => 'Private room',
            self::BedSpace => 'Bed space',
        };
    }
}