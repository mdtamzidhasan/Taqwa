<?php

use App\Enums\MemberApplicationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_number')->unique();
            $table->string('full_name_bn')->nullable();
            $table->string('full_name_en');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('password');
            $table->date('date_of_birth');
            $table->string('gender')->nullable();
            $table->string('occupation');
            $table->text('present_address');
            $table->text('permanent_address');
            $table->text('reason_for_joining');
            $table->decimal('preferred_contribution_amount', 12, 2)->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            $table->string('identity_document_type')->nullable();
            $table->string('identity_document_number')->nullable();
            $table->string('status')->default(MemberApplicationStatus::Pending->value);
            $table->timestamp('submitted_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('approval_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('created_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('phone');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_applications');
    }
};
