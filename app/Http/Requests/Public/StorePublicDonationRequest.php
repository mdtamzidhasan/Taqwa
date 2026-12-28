<?php

namespace App\Http\Requests\Public;

use App\Http\Requests\Public\Concerns\ValidatesDonationSubmission;
use App\Models\DonationCategory;
use App\Rules\DonationAmount;
use App\Rules\ValidBangladeshiPhone;
use App\Support\BangladeshiPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePublicDonationRequest extends FormRequest
{
    use ValidatesDonationSubmission;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('donor_phone'))) {
            $this->merge(['donor_phone' => BangladeshiPhoneNumber::normalize($this->input('donor_phone')) ?? $this->input('donor_phone')]);
        }
    }

    public function rules(): array
    {
        return [
            'donation_category_id' => [
                'bail', 'required', 'integer',
                Rule::exists(DonationCategory::class, 'id')->where('is_active', true)->where('accepts_public_donations', true),
            ],
            'donor_name' => ['required', 'string', 'max:255'],
            'donor_phone' => ['required', 'string', new ValidBangladeshiPhone],
            'donor_email' => ['nullable', 'email', 'max:255'],
            'donor_address' => ['nullable', 'string', 'max:500'],
            'donor_message' => ['nullable', 'string', 'max:1000'],
            'amount' => ['bail', 'required', new DonationAmount],
            'is_anonymous' => ['nullable', 'boolean'],
            'website' => ['prohibited'],
            'form_rendered_at' => ['required', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(fn (Validator $validator) => $this->addDonationSubmissionErrors($validator));
    }
}
