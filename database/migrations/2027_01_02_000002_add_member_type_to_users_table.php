<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('member_type', 20)->default('general')->after('status')->index();
        });

        // Until now every member was asked to pay monthly, so existing members
        // keep that. Accounts without a member code (administrators) do not.
        DB::table('users')->whereNotNull('member_code')->update(['member_type' => 'monthly']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['member_type']);
            $table->dropColumn('member_type');
        });
    }
};
