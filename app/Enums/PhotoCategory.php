<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum PhotoCategory: string implements HasLabel
{
    case Room = 'room';
    case Kitchen = 'kitchen';
    case Bathroom = 'bathroom';
    case Building = 'building';
    case Other = 'other';

    public function getLabel(): string
    {
        return Str::headline($this->name);
    }
}