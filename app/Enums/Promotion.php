<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum Promotion: string implements HasLabel
{
    case None = 'none';
    case Featured = 'featured';
    case Sponsored = 'sponsored';

    public function getLabel(): string
    {
        return Str::headline($this->name);
    }
}