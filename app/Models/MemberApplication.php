<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\IdentityDocumentType;
use App\Enums\MemberApplicationStatus;
use App\Enums\MemberType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MemberApplication extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'application_number',
        'full_name_bn',
        'full_name_en',
        'phone',
        'email',
        'password',
        'date_of_birth',
        'gender',
        'occupation',
        'present_address',
        'permanent_address',
        'reason_for_joining',
        'preferred_locale',
        'preferred_contribution_amount',
        'emergency_contact_name',
        'emergency_contact_phone',
        'identity_document_type',
        'identity_document_number',
        'status',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'approval_note',
        'rejection_reason',
        'created_user_id',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'gender' => Gender::class,
            'identity_document_type' => IdentityDocumentType::class,
            'status' => MemberApplicationStatus::class,
            'preferred_contribution_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function createdUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_user_id');
    }

    public function reviewLogs(): HasMany
    {
        return $this->hasMany(MembershipReviewLog::class);
    }

    /** Applicants who named a monthly amount most likely want to give monthly. */
    public function suggestedMemberType(): MemberType
    {
        return (float) $this->preferred_contribution_amount > 0 ? MemberType::Monthly : MemberType::General;
    }

    /**
     * Applications still awaiting a final decision.
     */
    public function scopeReviewable(Builder $query): Builder
    {
        return $query->whereIn('status', [
            MemberApplicationStatus::Pending,
            MemberApplicationStatus::UnderReview,
        ]);
    }
}
