<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum VideoProvider: string implements HasLabel
{
    case Youtube = 'youtube';
    case Bunny = 'bunny';
    case Facebook = 'facebook';

    public function getLabel(): string
    {
        return Str::headline($this->name);
    }
}