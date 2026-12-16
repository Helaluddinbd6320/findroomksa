<?php

namespace App\Support;

final class Raw
{
    /** Backed enum -> its value; anything else unchanged. */
    public static function of(mixed $value): mixed
    {
        return $value instanceof \BackedEnum ? $value->value : $value;
    }
}