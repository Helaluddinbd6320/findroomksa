<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum BathroomType: string implements HasLabel
{
    case Attached = 'attached';
    case Shared = 'shared';

    public function getLabel(): string
    {
        return Str::headline($this->name);
    }
}