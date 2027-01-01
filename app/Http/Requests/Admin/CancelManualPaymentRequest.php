<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CancelManualPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('payment.record');
    }

    public function rules(): array
    {
        return [
            'cancellation_reason' => ['required', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['cancellation_reason' => __('Reason')];
    }
}
