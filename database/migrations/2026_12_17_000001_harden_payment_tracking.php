<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->index(['status', 'paid_at']);
            $table->index(['user_id', 'status', 'paid_at']);
        });
        Schema::create('code_sequences', function (Blueprint $table) {
            $table->string('name')->primary();
            $table->unsignedBigInteger('value')->default(0);
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->string('return_token_hash', 64)->nullable();
            $table->text('checkout_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('settlement_reference')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropIndex(['status', 'paid_at']);
            $table->dropIndex(['user_id', 'status', 'paid_at']);
        });
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropUnique(['settlement_reference']);
            $table->dropColumn(['return_token_hash', 'checkout_url', 'expires_at', 'settlement_reference']);
        });
        Schema::dropIfExists('code_sequences');
    }
};
