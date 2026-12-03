<?php

namespace App\Concerns;

trait HasLocalizedFields
{
    /**
     * Read a bilingual field (e.g. "title" for title_bn/title_en) in the current
     * locale, falling back to English when the localized value is missing.
     */
    public function trans(string $field): ?string
    {
        $locale = app()->getLocale();

        $localized = $this->{"{$field}_{$locale}"} ?? null;

        if (filled($localized)) {
            return $localized;
        }

        return $this->{"{$field}_en"} ?? null;
    }
}
