<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class LocalizedDate
{
    /**
     * Format a date using locale-appropriate month names and numerals.
     */
    public static function format(CarbonInterface|string $date, ?string $locale = null, string $pattern = 'j F, Y'): string
    {
        $locale ??= app()->getLocale();

        $carbon = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        $formatted = $carbon->locale($locale)->translatedFormat($pattern);

        return $locale === 'bn' ? BanglaNumerals::convert($formatted) : $formatted;
    }
}
