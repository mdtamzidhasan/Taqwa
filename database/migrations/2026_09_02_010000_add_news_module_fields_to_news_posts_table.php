<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->string('author_name')->nullable()->after('news_category_id');
            $table->string('source')->nullable()->after('author_name');
            $table->date('event_date')->nullable()->after('source');
            $table->boolean('is_featured')->default(false)->after('status');

            $table->index('is_featured');
            $table->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->dropIndex(['is_featured']);
            $table->dropIndex(['published_at']);
            $table->dropColumn(['author_name', 'source', 'event_date', 'is_featured']);
        });
    }
};
