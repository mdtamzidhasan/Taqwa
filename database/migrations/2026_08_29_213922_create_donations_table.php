<?php

use App\Enums\DonationSource;
use App\Enums\DonationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->string('donation_number')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('donation_category_id')->constrained()->restrictOnDelete();
            $table->string('donor_name');
            $table->string('donor_phone');
            $table->string('donor_email')->nullable();
            $table->text('donor_address')->nullable();
            $table->text('donor_message')->nullable();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('BDT');
            $table->string('source')->default(DonationSource::Public->value);
            $table->unsignedTinyInteger('donation_month')->nullable();
            $table->unsignedSmallInteger('donation_year')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->string('status')->default(DonationStatus::Pending->value);
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('donor_phone');
            $table->index('status');
            $table->index('source');
            $table->index(['donation_year', 'donation_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
