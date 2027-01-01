<?php

namespace App\Http\Requests\Admin;

use App\Enums\ManualPaymentMethod;
use App\Http\Requests\StoreMemberDonationRequest;
use App\Models\DonationCategory;
use App\Models\User;
use App\Rules\DonationAmount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('payment.record');
    }

    public function rules(): array
    {
        $member = is_scalar($this->input('user_id')) ? User::find($this->input('user_id')) : null;

        return [
            'submission_token' => ['required', 'uuid'],
            'user_id' => ['bail', 'required', 'integer', Rule::exists(User::class, 'id')->whereNull('deleted_at')],
            'donation_category_id' => [
                'bail', 'required', 'integer',
                Rule::exists(DonationCategory::class, 'id')->where('is_active', true)->where('accepts_public_donations', true)->whereNull('deleted_at'),
            ],
            'donation_month' => ['bail', 'required', 'date_format:Y-m', Rule::in(StoreMemberDonationRequest::selectableMonths($member)->keys()->all())],
            'amount' => ['bail', 'required', new DonationAmount],
            'payment_method' => ['required', Rule::enum(ManualPaymentMethod::class)],
            'paid_on' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.now()->subYear()->toDateString()],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'user_id' => __('Member'),
            'donation_category_id' => __('public.donations.fund'),
            'donation_month' => __('For month'),
            'amount' => __('public.donations.amount'),
            'payment_method' => __('Payment method'),
            'paid_on' => __('admin.manual_payment.paid_on'),
            'reference' => __('admin.manual_payment.reference'),
            'note' => __('Note'),
        ];
    }
}
