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
        $this->merge([
            'phone' => BangladeshiPhoneNumber::normalize($this->string('phone')) ?? $this->input('phone'),
        ]);
    }

    public function rules(): array
    {
        return [
            'application_number' => ['required', 'string'],
            'phone' => ['required', 'string'],
        ];
    }
}
