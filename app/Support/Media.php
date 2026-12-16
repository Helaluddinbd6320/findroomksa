<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class Media
{
    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    public static function absolute(?string $path): ?string
    {
        $url = self::url($path);

        return $url && ! preg_match('#^https?://#', $url) ? url($url) : $url;
    }
}