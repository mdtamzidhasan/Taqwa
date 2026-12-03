<?php

use App\Enums\DonationCategoryType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name_bn');
            $table->string('name_en');
            $table->string('slug')->unique();
            $table->string('short_description_bn')->nullable();
            $table->string('short_description_en')->nullable();
            $table->text('description_bn')->nullable();
            $table->text('description_en')->nullable();
            $table->string('featured_image')->nullable();
            $table->string('category_type')->default(DonationCategoryType::General->value);
            $table->json('suggested_amounts')->nullable();
            $table->decimal('minimum_amount', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('accepts_zakat')->default(false);
            $table->boolean('accepts_public_donations')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('category_type');
            $table->index(['is_active', 'is_featured']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_categories');
    }
};
