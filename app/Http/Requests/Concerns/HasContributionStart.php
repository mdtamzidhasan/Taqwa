<?php

namespace App\Http\Requests\Concerns;

use App\Enums\MemberType;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

/** Member type, with month and year selects for the first month a monthly donor pays for. */
trait HasContributionStart
{
    protected function contributionStartRules(): array
    {
        return [
            'member_type' => ['nullable', Rule::enum(MemberType::class)],
            'contribution_start_month' => ['nullable', 'required_with:contribution_start_year', 'integer', 'between:1,12'],
            'contribution_start_year' => ['nullable', 'required_with:contribution_start_month', 'integer', 'between:'.(now()->year - 5).','.(now()->year + 1)],
        ];
    }

    public function memberType(): ?MemberType
    {
        return MemberType::tryFrom((string) $this->validated('member_type'));
    }

    public function contributionStart(): ?CarbonImmutable
    {
        return filled($this->validated('contribution_start_month'))
            ? CarbonImmutable::create((int) $this->validated('contribution_start_year'), (int) $this->validated('contribution_start_month'), 1)
            : null;
    }
}
