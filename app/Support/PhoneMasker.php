<?php

namespace App\Support;

class PhoneMasker
{
    /**
     * Mask all but the first 3 and last 3 digits, for safe log output.
     * "01712345678" -> "017*****678"
     */
    public static function mask(?string $phone): ?string
    {
        if ($phone === null || strlen($phone) < 7) {
            return $phone === null ? null : str_repeat('*', strlen($phone));
        }

        $first = substr($phone, 0, 3);
        $last = substr($phone, -3);
        $middle = str_repeat('*', strlen($phone) - 6);

        return $first.$middle.$last;
    }
}
