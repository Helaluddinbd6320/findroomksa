<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BillingType: string implements HasLabel
{
    case Included = 'included';
    case SeparateEqual = 'separate_equal';
    case SeparateMeter = 'separate_meter';
    case Fixed = 'fixed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Included => 'Included in rent',
            self::SeparateEqual => 'Separate (split equally)',
            self::SeparateMeter => 'Separate (by meter)',
            self::Fixed => 'Fixed amount',
        };
    }
}