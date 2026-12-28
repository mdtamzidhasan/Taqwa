<?php

namespace App\Http\Requests\Concerns;

use App\Enums\Gender;
use App\Enums\IdentityDocumentType;
use Illuminate\Validation\Rule;

trait ValidatesMemberProfile
{
    protected function memberProfileRules(): array
    {
        return [
            'full_name_bn' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'occupation' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:500'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'present_address' => ['nullable', 'string', 'max:1000'],
            'permanent_address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:100'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'identity_document_type' => ['nullable', Rule::enum(IdentityDocumentType::class), 'required_with:identity_document_number'],
            'identity_document_number' => ['nullable', 'string', 'required_with:identity_document_type', 'max:100'],
        ];
    }
}
