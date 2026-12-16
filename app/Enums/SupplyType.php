<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum SupplyType: string implements HasLabel
{
    case DirectFromOwner = 'direct_from_owner';
    case SubletFromTenant = 'sublet_from_tenant';

    public function getLabel(): string
    {
        return match ($this) {
            self::DirectFromOwner => 'Direct from owner',
            self::SubletFromTenant => 'Sublet from tenant',
        };
    }
}