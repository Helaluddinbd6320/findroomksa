<?php

namespace App\Services;

use App\Models\LinkClick;
use Illuminate\Http\Request;

final class ClickTracker
{
    public static function record(int $listingId, string $event, Request $request): void
    {
        if (self::isBot($request)) {
            return;
        }

        $key = "clicks.$event.$listingId";
        if ($event === 'view' && $request->hasSession() && $request->session()->has($key)) {
            return;
        }

        $src = $request->query('src');
        $src = is_string($src) && preg_match('/^[A-Za-z0-9_-]{1,50}$/', $src) ? $src : null;

        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST) ?: null;
        if ($host === parse_url((string) config('app.url'), PHP_URL_HOST)) {
            $host = null; // internal navigation says nothing about traffic sources
        }

        rescue(fn () => LinkClick::create([
            'listing_id' => $listingId,
            'event' => $event,
            'src' => $src,
            'referrer' => $host ? mb_substr($host, 0, 190) : null,
        ]), report: true);

        if ($event === 'view' && $request->hasSession()) {
            $request->session()->put($key, true);
        }
    }

    private static function isBot(Request $request): bool
    {
        $ua = strtolower((string) $request->userAgent());

        return $ua === '' || preg_match('/bot|crawl|spider|facebookexternalhit|whatsapp|preview|slurp/', $ua) === 1;
    }
}