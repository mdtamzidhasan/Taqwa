<?php

namespace App\Models;

use App\Enums\PaymentGateway;
use App\Enums\PaymentIntent;
use App\Enums\PaymentTransactionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    use HasFactory;

    protected $hidden = ['return_token_hash', 'checkout_url', 'request_payload', 'response_payload', 'callback_payload', 'verification_payload'];

    protected $fillable = [
        'donation_id',
        'gateway',
        'merchant_invoice_number',
        'gateway_payment_id',
        'transaction_id',
        'payer_reference',
        'customer_mobile',
        'amount',
        'currency',
        'intent',
        'status',
        'failure_code',
        'failure_message',
        'initiated_at',
        'completed_at',
        'request_payload',
        'response_payload',
        'callback_payload',
        'verification_payload',
    ];

    protected function casts(): array
    {
        return [
            'gateway' => PaymentGateway::class,
            'amount' => 'decimal:2',
            'intent' => PaymentIntent::class,
            'status' => PaymentTransactionStatus::class,
            'initiated_at' => 'datetime',
            'completed_at' => 'datetime',
            'expires_at' => 'datetime',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'callback_payload' => 'array',
            'verification_payload' => 'array',
        ];
    }

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }
}
