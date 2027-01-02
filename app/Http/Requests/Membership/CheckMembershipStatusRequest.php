<?php

namespace App\Http\Requests\Membership;

use App\Support\BangladeshiPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class CheckMembershipStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => BangladeshiPhoneNumber::normalize($this->input('phone')) ?? $this->input('phone')]);
        }
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
