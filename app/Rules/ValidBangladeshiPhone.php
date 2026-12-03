<?php

namespace App\Rules;

use App\Support\BangladeshiPhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidBangladeshiPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || BangladeshiPhoneNumber::normalize($value) === null) {
            $fail('The :attribute must be a valid Bangladeshi mobile number.');
        }
    }
}
