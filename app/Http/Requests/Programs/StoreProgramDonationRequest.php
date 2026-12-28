<?php

namespace App\Http\Requests\Programs;

use App\Contracts\BotProtector;
use App\Models\Program;
use App\Rules\DonationAmount;
use App\Rules\ValidBangladeshiPhone;
use App\Support\BangladeshiPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProgramDonationRequest extends FormRequest
{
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
        $rules = [
            'program_id' => ['bail', 'required', 'integer', Rule::exists('programs', 'id')->where('status', 'published')->where(fn ($query) => $query->where('published_at', '<=', now()))->whereNull('deleted_at')],
            'amount' => ['bail', 'required', new DonationAmount],
        ];
        if (! $this->user()) {
            $rules += [
                'donor_name' => ['required', 'string', 'max:255'],
                'donor_phone' => ['required', 'string', new ValidBangladeshiPhone],
                'website' => ['prohibited'], 'form_rendered_at' => ['required', 'string'],
            ];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $validator->errors()->has('program_id')) {
                $program = Program::published()->with('donationCategory')->find($this->input('program_id'));
                if (! $program?->donationCategory?->is_active) {
                    $validator->errors()->add('program_id', __('programs.donations_closed'));
                } elseif (! $validator->errors()->has('amount') && bccomp((string) $this->input('amount'), (string) ($program->donationCategory->minimum_amount ?? 1), 2) < 0) {
                    $validator->errors()->add('amount', __('public.donations.minimum_amount', ['amount' => $program->donationCategory->minimum_amount]));
                }
            }
            if (! $this->user() && ! app(BotProtector::class)->passes($this)) {
                $validator->errors()->add('form_rendered_at', __('public.shared.bot_check_failed'));
            }
        });
    }
}
