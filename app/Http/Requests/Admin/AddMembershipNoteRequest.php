<?php

namespace App\Http\Requests\Admin;

use App\Models\MemberApplication;
use Illuminate\Foundation\Http\FormRequest;

class AddMembershipNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var MemberApplication $application */
        $application = $this->route('memberApplication');

        return $this->user()->can('review', $application);
    }

    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:1000'],
        ];
    }
}
