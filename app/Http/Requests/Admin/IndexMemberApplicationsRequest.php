<?php

namespace App\Http\Requests\Admin;

use App\Enums\MemberApplicationStatus;
use App\Models\MemberApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class IndexMemberApplicationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', MemberApplication::class);
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', new Enum(MemberApplicationStatus::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}
