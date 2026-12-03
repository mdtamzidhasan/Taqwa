<?php

namespace Tests\Feature\Models;

use App\Enums\ContentStatus;
use App\Enums\DonationSource;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\ContentReviewLog;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\DonationReceipt;
use App\Models\MediaFile;
use App\Models\MemberApplication;
use App\Models\MemberProfile;
use App\Models\MembershipReviewLog;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\PaymentTransaction;
use App\Models\Program;
use App\Models\ProgramCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_one_member_profile(): void
    {
        $user = User::factory()->create();
        $profile = MemberProfile::factory()->for($user)->create();

        $this->assertTrue($user->memberProfile->is($profile));
        $this->assertTrue($profile->user->is($user));
    }

    public function test_user_has_many_donations(): void
    {
        $user = User::factory()->create();
        $donations = Donation::factory()->count(3)->for($user)->create();

        $this->assertCount(3, $user->donations);
        $this->assertTrue($donations->first()->user->is($user));
    }

    public function test_donation_supports_guest_and_member_sources(): void
    {
        $guestDonation = Donation::factory()->create(['user_id' => null, 'source' => DonationSource::Public]);
        $member = User::factory()->create();
        $memberDonation = Donation::factory()->member()->for($member)->create();

        $this->assertNull($guestDonation->user);
        $this->assertSame(DonationSource::Public, $guestDonation->source);
        $this->assertTrue($memberDonation->user->is($member));
        $this->assertSame(DonationSource::Member, $memberDonation->source);
    }

    public function test_member_application_belongs_to_reviewer_and_created_user(): void
    {
        $reviewer = User::factory()->create();
        $createdUser = User::factory()->create();

        $application = MemberApplication::factory()->create([
            'reviewed_by' => $reviewer->id,
            'created_user_id' => $createdUser->id,
        ]);

        $this->assertTrue($application->reviewedBy->is($reviewer));
        $this->assertTrue($application->createdUser->is($createdUser));
    }

    public function test_member_application_has_many_review_logs(): void
    {
        $application = MemberApplication::factory()->create();
        MembershipReviewLog::factory()->count(2)->for($application, 'memberApplication')->create();

        $this->assertCount(2, $application->reviewLogs);
    }

    public function test_donation_category_has_many_donations_and_programs(): void
    {
        $category = DonationCategory::factory()->create();
        Donation::factory()->count(2)->for($category, 'donationCategory')->create();
        Program::factory()->count(2)->create(['donation_category_id' => $category->id]);

        $this->assertCount(2, $category->donations);
        $this->assertCount(2, $category->programs);
    }

    public function test_donation_has_many_payment_transactions_and_one_receipt(): void
    {
        $donation = Donation::factory()->create();
        PaymentTransaction::factory()->count(2)->for($donation)->create();
        $receipt = DonationReceipt::factory()->for($donation)->create();

        $this->assertCount(2, $donation->paymentTransactions);
        $this->assertTrue($donation->receipt->is($receipt));
        $this->assertTrue($receipt->donation->is($donation));
    }

    public function test_program_belongs_to_category_and_authors_and_has_review_logs(): void
    {
        $category = ProgramCategory::factory()->create();
        $creator = User::factory()->create();
        $publisher = User::factory()->create();

        $program = Program::factory()->published()->create([
            'program_category_id' => $category->id,
            'created_by' => $creator->id,
            'published_by' => $publisher->id,
        ]);

        ContentReviewLog::factory()->create([
            'reviewable_type' => Program::class,
            'reviewable_id' => $program->id,
        ]);

        $this->assertTrue($program->programCategory->is($category));
        $this->assertTrue($program->createdBy->is($creator));
        $this->assertTrue($program->publishedBy->is($publisher));
        $this->assertSame(ContentStatus::Published, $program->status);
        $this->assertCount(1, $program->reviewLogs);
        $this->assertTrue($program->reviewLogs->first()->reviewable->is($program));
    }

    public function test_news_post_belongs_to_category_and_has_review_logs(): void
    {
        $category = NewsCategory::factory()->create();
        $post = NewsPost::factory()->create(['news_category_id' => $category->id]);

        ContentReviewLog::factory()->create([
            'reviewable_type' => NewsPost::class,
            'reviewable_id' => $post->id,
        ]);

        $this->assertTrue($post->newsCategory->is($category));
        $this->assertCount(1, $post->reviewLogs);
    }

    public function test_contact_message_belongs_to_handler(): void
    {
        $handler = User::factory()->create();
        $message = ContactMessage::factory()->create(['handled_by' => $handler->id]);

        $this->assertTrue($message->handledBy->is($handler));
    }

    public function test_media_file_morphs_to_owning_model_and_uploader(): void
    {
        $uploader = User::factory()->create();
        $program = Program::factory()->create();

        $media = MediaFile::factory()->create([
            'mediable_type' => Program::class,
            'mediable_id' => $program->id,
            'uploaded_by' => $uploader->id,
        ]);

        $this->assertTrue($media->mediable->is($program));
        $this->assertTrue($media->uploadedBy->is($uploader));
    }

    public function test_audit_log_belongs_to_user_and_morphs_to_auditable(): void
    {
        $user = User::factory()->create();
        $program = Program::factory()->create();

        $log = AuditLog::factory()->create([
            'user_id' => $user->id,
            'auditable_type' => Program::class,
            'auditable_id' => $program->id,
        ]);

        $this->assertTrue($log->user->is($user));
        $this->assertTrue($log->auditable->is($program));
    }

    public function test_money_fields_are_decimal_not_float(): void
    {
        $donation = Donation::factory()->create(['amount' => '1234.56']);

        $this->assertSame('1234.56', $donation->amount);
    }
}
