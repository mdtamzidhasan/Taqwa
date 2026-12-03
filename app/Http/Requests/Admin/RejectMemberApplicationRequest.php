<?php

namespace App\Http\Requests\Admin;

use App\Models\MemberApplication;
use Illuminate\Foundation\Http\FormRequest;

class RejectMemberApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var MemberApplication $application */
        $application = $this->route('memberApplication');

        return $this->user()->can('reject', $application);
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
