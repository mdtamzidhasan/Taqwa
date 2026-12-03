<?php

namespace App\Support;

class BangladeshiPhoneNumber
{
    /**
     * Normalize a Bangladeshi mobile number into the consistent 01XXXXXXXXX format.
     *
     * Accepts 01XXXXXXXXX, 8801XXXXXXXXX, and +8801XXXXXXXXX. Returns null if the
     * input cannot be normalized into a valid Bangladeshi mobile number.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $value);

        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = '0'.substr($digits, 3);
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '01')) {
            return self::isValid($digits) ? $digits : null;
        }

        return null;
    }

    public static function isValid(string $value): bool
    {
        return (bool) preg_match('/^01[3-9][0-9]{8}$/', $value);
    }
}
