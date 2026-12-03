<?php

namespace App\Support;

class BanglaNumerals
{
    private const MAP = ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'];

    /**
     * Convert every ASCII digit in the given string to its Bangla numeral.
     */
    public static function convert(string $value): string
    {
        return strtr($value, self::MAP);
    }
}
