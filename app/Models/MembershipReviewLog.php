<?php

namespace App\Models;

use App\Enums\MembershipReviewAction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipReviewLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_application_id',
        'reviewed_by',
        'action',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'action' => MembershipReviewAction::class,
        ];
    }

    public function memberApplication(): BelongsTo
    {
        return $this->belongsTo(MemberApplication::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
