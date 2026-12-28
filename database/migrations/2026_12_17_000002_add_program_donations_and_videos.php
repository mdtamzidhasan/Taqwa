<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->string('youtube_url', 500)->nullable();
            $table->index(['status', 'published_at']);
        });
        Schema::table('donations', function (Blueprint $table) {
            $table->foreignId('program_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('program_title_bn')->nullable();
            $table->string('program_title_en')->nullable();
        });
        if (DB::table('programs')->whereNull('donation_category_id')->exists()) {
            DB::table('donation_categories')->insertOrIgnore([
                'slug' => 'program-support', 'name_en' => 'Program Support', 'name_bn' => 'কর্মসূচিতে সহায়তা',
                'category_type' => 'program', 'minimum_amount' => 1, 'is_active' => true,
                'is_featured' => false, 'accepts_public_donations' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('programs')->whereNull('donation_category_id')->update([
                'donation_category_id' => DB::table('donation_categories')->where('slug', 'program-support')->value('id'),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_id');
            $table->dropColumn(['program_title_bn', 'program_title_en']);
        });
        Schema::table('programs', function (Blueprint $table) {
            $table->dropIndex(['status', 'published_at']);
            $table->dropColumn('youtube_url');
        });
    }
};
