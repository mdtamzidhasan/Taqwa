<?php

namespace App\Http\Requests\Public;

use App\Http\Requests\Public\Concerns\ValidatesDonationSubmission;
use App\Models\DonationCategory;
use App\Rules\DonationAmount;
use App\Support\BangladeshiPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreQuickDonationRequest extends FormRequest
{
    use ValidatesDonationSubmission;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('contact'))) {
            $this->merge(['contact' => trim($this->input('contact'))]);
        }
    }

    public function rules(): array
    {
        return [
            'donation_category_id' => [
                'bail', 'required', 'integer',
                Rule::exists(DonationCategory::class, 'id')->where('is_active', true)->where('accepts_public_donations', true),
            ],
            'amount' => ['bail', 'required', new DonationAmount],
            'contact' => ['required', 'string', 'max:255'],
            'website' => ['prohibited'],
            'form_rendered_at' => ['required', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $contact = $this->input('contact');

            if (filled($contact) && ! $this->contactIsEmail() && $this->contactAsPhone() === null) {
                $validator->errors()->add('contact', __('public.home.quick_donate_contact_invalid'));
            }

            $this->addDonationSubmissionErrors($validator);
        });
    }

    public function contactIsEmail(): bool
    {
        return filter_var($this->input('contact'), FILTER_VALIDATE_EMAIL) !== false;
    }

    public function contactAsPhone(): ?string
    {
        return is_string($this->input('contact')) ? BangladeshiPhoneNumber::normalize($this->input('contact')) : null;
    }
}
