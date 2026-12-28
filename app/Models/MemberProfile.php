<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\IdentityDocumentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'full_name_bn',
        'date_of_birth',
        'gender',
        'occupation',
        'position',
        'company',
        'website',
        'bio',
        'city',
        'district',
        'postal_code',
        'country',
        'present_address',
        'permanent_address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'identity_document_type',
        'identity_document_number',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'gender' => Gender::class,
            'identity_document_type' => IdentityDocumentType::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
