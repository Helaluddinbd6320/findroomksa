<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum GenderPolicy: string implements HasLabel
{
    case Male = 'male';
    case Female = 'female';
    case Family = 'family';
    case Any = 'any';

    public function getLabel(): string
    {
        return Str::headline($this->name);
    }
}