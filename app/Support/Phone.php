<?php

namespace App\Support;

final class Phone
{
    /** Normalize to E.164. Local Saudi numbers (05xxxxxxxx / 5xxxxxxxx) get +966. Other countries must include + or 00. */
    public static function normalize(?string $raw, string $defaultCode = '966'): ?string
    {
        if ($raw === null) {
            return null;
        }

        $raw = trim($raw);
        $plus = str_starts_with($raw, '+');
        $digits = preg_replace('/\D+/', '', $raw);

        if ($digits === '') {
            return null;
        }

        if (! $plus && str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
            $plus = true;
        }

        if (! $plus) {
            if (str_starts_with($digits, '0')) {
                $digits = $defaultCode . ltrim($digits, '0');
            } elseif (strlen($digits) === 9 && str_starts_with($digits, '5')) {
                $digits = $defaultCode . $digits;
            }
        }

        return (strlen($digits) >= 8 && strlen($digits) <= 15) ? '+' . $digits : null;
    }

    /** +966501234567 -> +966 ••••••• 567 style mask (first 4 and last 3 characters visible). */
    public static function mask(?string $number): string
    {
        $number = (string) $number;

        if (strlen($number) <= 7) {
            return str_repeat('•', strlen($number));
        }

        return substr($number, 0, 4) . str_repeat('•', strlen($number) - 7) . substr($number, -3);
    }
}