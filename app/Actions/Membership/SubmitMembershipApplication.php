<?php

namespace App\Actions\Membership;

use App\Enums\MediaType;
use App\Enums\MemberApplicationStatus;
use App\Models\MediaFile;
use App\Models\MemberApplication;
use App\Support\SequentialCodeGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SubmitMembershipApplication
{
    /**
     * Create a new membership application from validated form input.
     */
    public function handle(array $data, ?UploadedFile $identityDocument = null): MemberApplication
    {
        return DB::transaction(function () use ($data, $identityDocument) {
            $application = MemberApplication::create([
                'application_number' => $this->generateApplicationNumber(),
                'full_name_bn' => $data['full_name'],
                'full_name_en' => $data['full_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'password' => Hash::make($data['password']),
                'date_of_birth' => $data['date_of_birth'],
                'gender' => $data['gender'] ?? null,
                'occupation' => $data['occupation'],
                'present_address' => $data['present_address'],
                'permanent_address' => $data['permanent_address'],
                'reason_for_joining' => $data['reason_for_joining'],
                'preferred_locale' => $data['preferred_locale'],
                'preferred_contribution_amount' => $data['preferred_contribution_amount'] ?? null,
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                'identity_document_type' => $data['identity_document_type'] ?? null,
                'identity_document_number' => $data['identity_document_number'] ?? null,
                'status' => MemberApplicationStatus::Pending,
                'submitted_at' => now(),
            ]);

            if ($identityDocument && config('membership.identity_document_uploads_enabled')) {
                $this->storeIdentityDocument($application, $identityDocument);
            }

            return $application;
        });
    }

    protected function storeIdentityDocument(MemberApplication $application, UploadedFile $file): void
    {
        $path = $file->store('membership-documents', 'local');

        MediaFile::create([
            'mediable_type' => MemberApplication::class,
            'mediable_id' => $application->id,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'type' => str_starts_with((string) $file->getMimeType(), 'image/') ? MediaType::Image : MediaType::Document,
        ]);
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
