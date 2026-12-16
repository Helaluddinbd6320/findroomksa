<?php

namespace App\Support;

use App\Models\ListingMatch;

final class WhatsappLink
{
    public static function message(ListingMatch $match): string
    {
        $listing = $match->listing;

        return strtr(config('matching.whatsapp_message'), [
            '{area}' => $listing->area->name,
            '{price}' => number_format((int) $listing->price),
            '{term_label}' => config('matching.term_labels.' . Val::of($listing->term), (string) Val::of($listing->term)),
            '{site_url}' => rtrim(config('app.url'), '/'),
            '{code}' => $listing->code,
        ]);
    }

    public static function url(ListingMatch $match): string
    {
        $number = ltrim((string) $match->request->whatsapp, '+');

        return 'https://wa.me/' . $number . '?text=' . rawurlencode(self::message($match));
    }
}