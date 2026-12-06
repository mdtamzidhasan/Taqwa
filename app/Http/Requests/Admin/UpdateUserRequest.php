<?php

namespace App\Http\Requests\Admin;

use App\Enums\Gender;
use App\Enums\IdentityDocumentType;
use App\Enums\UserStatus;
use App\Models\User;
use App\Rules\ValidBangladeshiPhone;
use App\Support\BangladeshiPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    public const PROFILE_FIELDS = [
        'full_name_bn',
        'date_of_birth',
        'gender',
        'occupation',
        'present_address',
        'permanent_address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'identity_document_type',
        'identity_document_number',
    ];

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('user'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => BangladeshiPhoneNumber::normalize($this->string('phone')) ?? $this->input('phone'),
            'email' => $this->filled('email') ? strtolower(trim($this->input('email'))) : null,
        ]);
    }

    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', new ValidBangladeshiPhone, Rule::unique(User::class)->ignore($target->id)],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($target->id)],
            'status' => ['required', new Enum(UserStatus::class)],
            'preferred_locale' => ['required', Rule::in(['bn', 'en'])],

            'full_name_bn' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', new Enum(Gender::class)],
            'occupation' => ['nullable', 'string', 'max:255'],
            'present_address' => ['nullable', 'string', 'max:1000'],
            'permanent_address' => ['nullable', 'string', 'max:1000'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'identity_document_type' => ['nullable', new Enum(IdentityDocumentType::class)],
            'identity_document_number' => ['nullable', 'string', 'required_with:identity_document_type', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // An admin must not lock themselves out by deactivating their own account.
            if ($this->route('user')->is($this->user()) && $this->input('status') !== UserStatus::Active->value) {
                $validator->errors()->add('status', __('You cannot deactivate or suspend your own account.'));
            }
        });
    }
}
