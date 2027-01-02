<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** No longer asked for on the membership form. */
    private const OPTIONAL = ['occupation' => 'string', 'present_address' => 'text', 'permanent_address' => 'text', 'reason_for_joining' => 'text'];

    public function up(): void
    {
        Schema::table('member_applications', function (Blueprint $table) {
            foreach (self::OPTIONAL as $column => $type) {
                $table->{$type}($column)->nullable()->change();
            }
        });

        // First day of the first month a member pays for. Null = the month they joined.
        Schema::table('users', function (Blueprint $table) {
            $table->date('contribution_starts_on')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('contribution_starts_on');
        });

        foreach (array_keys(self::OPTIONAL) as $column) {
            DB::table('member_applications')->whereNull($column)->update([$column => '']);
        }
        Schema::table('member_applications', function (Blueprint $table) {
            foreach (self::OPTIONAL as $column => $type) {
                $table->{$type}($column)->nullable(false)->change();
            }
        });
    }
};
