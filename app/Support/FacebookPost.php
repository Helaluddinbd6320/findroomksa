<?php

namespace App\Support;

use App\Models\Listing;
use App\Models\Setting;
use BackedEnum;

class FacebookPost
{
    public const DEFAULT_TEMPLATE = <<<'TXT'
🏠 Room available in {area} · {code}
{offer_type} · {price} · {term}
Suitable for: {suitable_for}
Photos and details: {link}
Message us on WhatsApp with code {code}.
TXT;

    public static function template(): string
    {
        return Setting::get('facebook_post_template', self::DEFAULT_TEMPLATE);
    }

    public static function render(Listing $listing, string $template, string $src = 'fbgroup1'): string
    {
        $offer = self::value($listing->offer_type);

        return strtr($template, [
            '{code}' => $listing->code,
            '{area}' => $listing->area->name,
            '{offer_type}' => ['bed_space' => 'Bed space', 'private_room' => 'Private room', 'whole_unit' => 'Whole flat'][$offer] ?? $offer,
            '{price}' => number_format((int) $listing->price) . ' SAR ' . ['bed_space' => 'per bed', 'private_room' => 'per room', 'whole_unit' => 'for the whole flat'][$offer] ?? '',
            '{term}' => ['monthly' => 'Monthly', 'six_months' => '6 months', 'yearly' => 'Yearly'][self::value($listing->term)] ?? self::value($listing->term),
            '{suitable_for}' => ['male' => 'Male', 'female' => 'Female', 'family' => 'Family', 'any' => 'Anyone'][self::value($listing->gender_policy)] ?? '',
            '{link}' => url('/r/' . $listing->code) . '?src=' . $src,
        ]);
    }

    private static function value(mixed $value): string
    {
        return $value instanceof BackedEnum ? (string) $value->value : (string) $value;
    }
}