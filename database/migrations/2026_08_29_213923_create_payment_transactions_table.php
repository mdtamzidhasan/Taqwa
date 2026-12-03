<?php

use App\Enums\PaymentGateway;
use App\Enums\PaymentIntent;
use App\Enums\PaymentTransactionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donation_id')->constrained()->cascadeOnDelete();
            $table->string('gateway')->default(PaymentGateway::Bkash->value);
            $table->string('merchant_invoice_number')->unique();
            $table->string('gateway_payment_id')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('payer_reference')->nullable();
            $table->string('customer_mobile')->nullable();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('BDT');
            $table->string('intent')->default(PaymentIntent::Payment->value);
            $table->string('status')->default(PaymentTransactionStatus::Initiated->value);
            $table->string('failure_code')->nullable();
            $table->string('failure_message')->nullable();
            $table->timestamp('initiated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->json('callback_payload')->nullable();
            $table->json('verification_payload')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('gateway_payment_id');
            $table->index('transaction_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
