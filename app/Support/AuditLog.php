<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/** Manual audit events. Automatic create/update/delete logging comes from the LogsAuditTrail trait. */
final class AuditLog
{
    private const PHONE_KEYS = ['whatsapp', 'phone', 'number', 'to'];

    /** Existing M4 entry point, kept as is. Phone-like values are masked automatically. */
    public static function record(string $event, Model $subject, array $properties = []): void
    {
        activity()
            ->causedBy(auth()->user())
            ->performedOn($subject)
            ->event($event)
            ->withProperties(self::maskPhones($properties))
            ->log($event);
    }

    public static function linkSent(Model $match, string $listingCode, string $number): void
    {
        self::record('link_sent', $match, ['listing' => $listingCode, 'to' => $number]);
    }

    public static function phoneUnmasked(Model $record, string $field): void
    {
        self::record('phone_unmasked', $record, ['field' => $field]);
    }

    private static function maskPhones(array $properties): array
    {
        foreach ($properties as $key => $value) {
            if (is_array($value)) {
                $properties[$key] = self::maskPhones($value);
            } elseif (is_string($value) && in_array($key, self::PHONE_KEYS, true) && ! str_contains($value, '•')) {
                $properties[$key] = Phone::mask($value);
            }
        }

        return $properties;
    }
}