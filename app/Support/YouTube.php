<?php

namespace App\Support;

final class YouTube
{
    public static function id(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $pattern = '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~';

        return preg_match($pattern, $url, $m) ? $m[1] : null;
    }
}