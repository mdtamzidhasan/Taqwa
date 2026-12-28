<?php

namespace App\Http\Requests;

use App\Models\DonationCategory;
use App\Models\User;
use App\Rules\DonationAmount;
use Carbon\Carbon;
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
            'donation_month' => ['required', 'date_format:Y-m', Rule::in(self::selectableMonths($this->user())->keys()->all())],
            'amount' => ['bail', 'required', new DonationAmount],
            'donor_message' => ['nullable', 'string', 'max:1000'],
            'is_anonymous' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Months a donation can be assigned to: the current month and the five
     * before it (for catching up on a missed month). Keyed 'Y-m'.
     */
    public static function selectableMonths(?User $user = null): Collection
    {
        $start = Carbon::parse(config('launch.contributions_start_at'))->startOfMonth();
        if ($user && ($joined = $user->approved_at ?? $user->created_at) && $joined->greaterThan($start)) {
            $start = $joined->copy()->startOfMonth();
        }

        return collect(range(0, 5))
            ->map(fn ($i) => now()->startOfMonth()->subMonths($i))
            ->filter(fn ($month) => $month->greaterThanOrEqualTo($start))
            ->mapWithKeys(fn ($m) => [$m->format('Y-m') => $m]);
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
