<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Term: string implements HasLabel
{
    case Monthly = 'monthly';
    case SixMonths = 'six_months';
    case Yearly = 'yearly';

    public function getLabel(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::SixMonths => '6 months',
            self::Yearly => 'Yearly',
        };
    }
}