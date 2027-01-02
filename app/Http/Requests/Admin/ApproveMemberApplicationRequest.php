<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\HasContributionStart;
use App\Models\MemberApplication;
use Illuminate\Foundation\Http\FormRequest;

class ApproveMemberApplicationRequest extends FormRequest
{
    use HasContributionStart;

    public function authorize(): bool
    {
        /** @var MemberApplication $application */
        $application = $this->route('memberApplication');

        return $this->user()->can('approve', $application);
    }

    public function rules(): array
    {
        return $this->contributionStartRules();
    }
}
