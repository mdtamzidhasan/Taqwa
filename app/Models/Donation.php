<?php

namespace App\Models;

use App\Enums\DonationSource;
use App\Enums\DonationStatus;
use App\Enums\ManualPaymentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Donation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'donation_number',
        'user_id',
        'donation_category_id',
        'program_id',
        'program_title_bn',
        'program_title_en',
        'donor_name',
        'donor_phone',
        'donor_email',
        'donor_address',
        'donor_message',
        'amount',
        'currency',
        'source',
        'donation_month',
        'donation_year',
        'is_anonymous',
        'status',
        'paid_at',
        'payment_method',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'source' => DonationSource::class,
            'is_anonymous' => 'boolean',
            'status' => DonationStatus::class,
            'paid_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function donationCategory(): BelongsTo
    {
        return $this->belongsTo(DonationCategory::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class)->withTrashed();
    }

    public function getProgramTitleAttribute(): ?string
    {
        return $this->{'program_title_'.app()->getLocale()} ?: $this->program_title_en;
    }

    /** Recorded by an administrator instead of paid through the gateway. */
    public function isManualPayment(): bool
    {
        return $this->source === DonationSource::Admin;
    }

    public function getPaymentMethodLabelAttribute(): ?string
    {
        if (! $this->payment_method) {
            return null;
        }

        return ($this->isManualPayment() ? ManualPaymentMethod::tryFrom($this->payment_method)?->label() : null)
            ?? ucfirst($this->payment_method);
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(DonationReceipt::class);
    }
}
