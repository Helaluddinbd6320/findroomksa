<?php

namespace App\Support;

final class ListRoomLink
{
    /** WhatsApp link for room owners who want to list a room. Null when no number is configured. */
    public static function url(): ?string
    {
        $number = preg_replace('/\D+/', '', (string) config('site.whatsapp'));

        if ($number === '') {
            return null;
        }

        $text = 'Hi! I have a room to rent out and would like to list it on '.config('site.name').'.';

        return 'https://wa.me/'.$number.'?text='.rawurlencode($text);
    }
}