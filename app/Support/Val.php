<?php

namespace App\Support;

final class Val
{
    /** Returns the raw value whether the attribute is cast to a backed enum or not. */
    public static function of(mixed $value): mixed
    {
        return $value instanceof \BackedEnum ? $value->value : $value;
    }
}