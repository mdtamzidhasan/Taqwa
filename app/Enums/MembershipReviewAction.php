<?php

namespace App\Enums;

enum MembershipReviewAction: string
{
    case Note = 'note';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
