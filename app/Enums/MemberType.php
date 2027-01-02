<?php

namespace App\Enums;

/** What a member has committed to. Add a case (and its admin.member_types labels) for a new type. */
enum MemberType: string
{
    /** Donates whenever they like; nothing is ever due. */
    case General = 'general';

    /** Gives every month from their contribution start month. */
    case Monthly = 'monthly';

    public function label(): string
    {
        return __('admin.member_types.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('admin.member_types.'.$this->value.'.description');
    }
}
