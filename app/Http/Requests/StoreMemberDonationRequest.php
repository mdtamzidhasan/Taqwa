<?php

namespace App\Http\Requests;

use App\Models\DonationCategory;
use App\Models\User;
use App\Rules\DonationAmount;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Donation form for logged-in users. Only the donation itself is asked for;
 * the donor's name, phone, email and address come from their account.
 */
class StoreMemberDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'donation_category_id' => [
                'bail', 'required', 'integer',
                Rule::exists(DonationCategory::class, 'id')->where('is_active', true)->where('accepts_public_donations', true),
            ],
            'donation_month' => self::donationMonthRules($this->user()),
            'amount' => ['bail', 'required', new DonationAmount],
            'donor_message' => ['nullable', 'string', 'max:1000'],
            'is_anonymous' => ['nullable', 'boolean'],
        ];
    }

    /** Only monthly donors choose a month; for anyone else the field is ignored. */
    public static function donationMonthRules(?User $member): array
    {
        return $member && ! $member->isMonthlyDonor()
            ? ['exclude']
            : ['bail', 'required', 'date_format:Y-m', Rule::in(self::selectableMonths($member)->keys()->all())];
    }

    /**
     * Months a donation can be assigned to, newest first and keyed 'Y-m':
     * every month from the member's start month up to the current one. When
     * the start month is still ahead, only that month (paying early). Empty
     * for members who do not give monthly.
     */
    public static function selectableMonths(?User $user = null): Collection
    {
        if ($user && ! $user->isMonthlyDonor()) {
            return collect();
        }

        $start = $user?->contributionStartMonth() ?? User::defaultContributionStart(null);
        $months = collect();

        for ($month = max($start, CarbonImmutable::now()->startOfMonth()); $month->greaterThanOrEqualTo($start); $month = $month->subMonth()) {
            $months[$month->format('Y-m')] = $month;
        }

        return $months;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $category = DonationCategory::find($this->input('donation_category_id'));
            $amount = $this->input('amount');

            if ($category && is_numeric($amount) && (float) $amount < (float) $category->minimum_amount) {
                $validator->errors()->add('amount', __('public.donations.minimum_amount', ['amount' => $category->minimum_amount]));
            }
        });
    }
}
