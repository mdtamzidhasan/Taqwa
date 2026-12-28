<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesMemberProfile;
use App\Models\User;
use App\Rules\ValidBangladeshiPhone;
use App\Support\BangladeshiPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    use ValidatesMemberProfile;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone') && is_string($this->input('phone'))) {
            $this->merge(['phone' => BangladeshiPhoneNumber::normalize($this->input('phone')) ?? $this->input('phone')]);
        }

        if ($this->has('email') && is_string($this->input('email'))) {
            $this->merge(['email' => strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                Rule::requiredIf(fn () => ($this->has('phone') && $this->input('phone') !== $this->user()->phone)
                    || ($this->has('email') && $this->input('email') !== $this->user()->email)),
                'nullable', 'string', 'current_password',
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['sometimes', 'required', 'string', new ValidBangladeshiPhone, Rule::unique(User::class)->ignore($this->user()->id)],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)],
            'preferred_locale' => ['sometimes', 'required', Rule::in(['bn', 'en'])],
            ...$this->memberProfileRules(),
        ];
    }
}
