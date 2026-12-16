<?php

namespace App\Support;

use App\Models\Flat;
use App\Models\FlatContact;
use App\Models\Listing;

/** Builds the WhatsApp link used to ask a flat's contact whether a room is still available. */
final class OwnerMessage
{
    /** Who to ask first, by how the flat is supplied. */
    private const ORDER_DIRECT = ['owner', 'caretaker', 'broker', 'main_tenant'];
    private const ORDER_SUBLET = ['main_tenant', 'owner', 'caretaker', 'broker'];

    /** The contact who can say whether the room is free. Null when the flat has no phone number. */
    public static function contactFor(Flat $flat): ?FlatContact
    {
        $order = Raw::of($flat->supply_type) === 'sublet_from_tenant' ? self::ORDER_SUBLET : self::ORDER_DIRECT;
        $contacts = $flat->contacts->filter(fn (FlatContact $c) => filled($c->phone));

        foreach ($order as $role) {
            $match = $contacts->first(fn (FlatContact $c) => Raw::of($c->role) === $role);

            if ($match) {
                return $match;
            }
        }

        return $contacts->first();
    }

    /** "Ali · ****123" (number masked). */
    public static function describe(?Flat $flat): ?string
    {
        $contact = $flat ? self::contactFor($flat) : null;

        if (! $contact) {
            return null;
        }

        return implode(' · ', array_filter([$contact->name, Phone::mask($contact->phone)]));
    }

    public static function forFlat(Flat $flat): ?string
    {
        $text = 'Hi! Is a room still available in your flat "'.$flat->label.'"'
            .($flat->area?->name ? ' ('.$flat->area->name.')' : '').'?';

        return self::url($flat, $text);
    }

    public static function forListing(Listing $listing): ?string
    {
        $flat = $listing->flat;

        if (! $flat) {
            return null;
        }

        $text = 'Hi! Is the '.$listing->offerLabel()
            .($listing->area?->name ? ' in '.$listing->area->name : '')
            .' (code '.$listing->code.') still available?';

        return self::url($flat, $text);
    }

    private static function url(Flat $flat, string $text): ?string
    {
        $contact = self::contactFor($flat);
        $number = $contact ? preg_replace('/\D+/', '', (string) $contact->phone) : '';

        if ($number === '') {
            return null;
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode($text);
    }
}