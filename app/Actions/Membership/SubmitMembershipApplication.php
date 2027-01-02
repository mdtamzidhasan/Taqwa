<?php

namespace App\Actions\Membership;

use App\Enums\MemberApplicationStatus;
use App\Models\MemberApplication;
use App\Support\SequentialCodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SubmitMembershipApplication
{
    /**
     * Create a new membership application from validated form input.
     */
    public function handle(array $data): MemberApplication
    {
        return DB::transaction(function () use ($data) {
            return MemberApplication::create([
                'application_number' => $this->generateApplicationNumber(),
                'full_name_bn' => $data['full_name'],
                'full_name_en' => $data['full_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'password' => Hash::make($data['password']),
                'date_of_birth' => $data['date_of_birth'],
                'gender' => $data['gender'] ?? null,
                'preferred_locale' => app()->getLocale(),
                'preferred_contribution_amount' => $data['preferred_contribution_amount'] ?? null,
                'status' => MemberApplicationStatus::Pending,
                'submitted_at' => now(),
            ]);
        });
    }

    protected function generateApplicationNumber(): string
    {
        return SequentialCodeGenerator::generate(
            MemberApplication::class,
            'APP',
            'application_number',
            fn ($query) => $query->whereYear('created_at', now()->year),
        );
    }
}
