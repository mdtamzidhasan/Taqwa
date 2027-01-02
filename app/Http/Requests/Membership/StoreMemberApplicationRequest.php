<?php

namespace App\Http\Requests\Membership;

use App\Contracts\BotProtector;
use App\Enums\Gender;
use App\Models\MemberApplication;
use App\Models\User;
use App\Rules\ValidBangladeshiPhone;
use App\Support\BangladeshiPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class StoreMemberApplicationRequest extends FormRequest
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
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', new ValidBangladeshiPhone],
            'email' => ['nullable', 'email', 'max:255'],
            'password' => ['required', 'string', Password::defaults()],
            'date_of_birth' => ['required', 'date', 'before:-18 years'],
            'gender' => ['nullable', new Enum(Gender::class)],
            'preferred_contribution_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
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

            $phone = $this->input('phone');

            if (is_string($phone) && BangladeshiPhoneNumber::isValid($phone)) {
                if (User::withTrashed()->where('phone', $phone)->exists()) {
                    $validator->errors()->add('phone', __('An account already exists with this phone number.'));
                } elseif (MemberApplication::where('phone', $phone)->reviewable()->exists()) {
                    $validator->errors()->add('phone', __('A pending application already exists with this phone number.'));
                }
            }

            $email = $this->input('email');

            if (filled($email) && User::withTrashed()->where('email', $email)->exists()) {
                $validator->errors()->add('email', __('An account already exists with this email address.'));
            }

            if (! app(BotProtector::class)->passes($this)) {
                $validator->errors()->add('form_rendered_at', __('Unable to process your submission. Please try again.'));
            }
        });
    }
}
