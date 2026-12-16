<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;

enum ContactRole: string implements HasLabel
{
    case Owner = 'owner';
    case MainTenant = 'main_tenant';
    case Broker = 'broker';
    case Caretaker = 'caretaker';

    public function getLabel(): string
    {
        return Str::headline($this->name);
    }
}