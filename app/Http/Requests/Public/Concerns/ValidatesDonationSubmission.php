<?php

namespace App\Http\Requests\Public\Concerns;

use App\Contracts\BotProtector;
use App\Models\DonationCategory;
use Illuminate\Validation\Validator;

trait ValidatesDonationSubmission
{
    /**
     * Shared by every public donation form: the amount must clear the
     * selected fund's minimum, and the submission must pass bot protection.
     */
    protected function addDonationSubmissionErrors(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $categoryId = $this->input('donation_category_id');
        $amount = $this->input('amount');

        if ($categoryId && is_numeric($amount)) {
            $category = DonationCategory::find($categoryId);

            if ($category && (float) $amount < (float) $category->minimum_amount) {
                $validator->errors()->add('amount', __('public.donations.minimum_amount', ['amount' => $category->minimum_amount]));
            }
        }

        if (! app(BotProtector::class)->passes($this)) {
            $validator->errors()->add('form_rendered_at', __('public.shared.bot_check_failed'));
        }
    }
}
