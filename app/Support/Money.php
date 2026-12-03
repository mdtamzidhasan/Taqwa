<?php

namespace App\Support;

class Money
{
    /**
     * Format a decimal amount as Bangladeshi Taka, using Bangla numerals in the bn locale.
     */
    public static function format(string|int|float $amount, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $formatted = number_format((float) $amount, 0);

        if ($locale === 'bn') {
            return '৳'.BanglaNumerals::convert($formatted);
        }

        return '৳'.$formatted;
    }
}
