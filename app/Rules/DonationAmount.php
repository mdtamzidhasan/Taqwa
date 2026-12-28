<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class DonationAmount implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ((! is_string($value) && ! is_int($value) && ! is_float($value))
            || ! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string) $value)
            || bccomp((string) $value, '1', 2) < 0
            || bccomp((string) $value, (string) config('payments.max_amount'), 2) > 0) {
            $fail(__('Enter an amount between 1 and :max BDT with no more than two decimal places.', ['max' => config('payments.max_amount')]));
        }
    }
}
