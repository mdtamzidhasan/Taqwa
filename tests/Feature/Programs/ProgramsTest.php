<?php

namespace Tests\Feature\Programs;

use App\Enums\ContentStatus;
use App\Enums\DonationSource;
use App\Enums\DonationStatus;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\PaymentTransaction;
use App\Models\Program;
use App\Models\ProgramCategory;
use App\Models\User;
use App\Services\ProgramSupportFund;
use App\Support\YouTubeVideo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProgramsTest extends TestCase
{
    use RefreshDatabase;

    public function test_program_image_upload_is_stored_and_visible_on_cards_and_details(): void
    {
        Storage::fake('public');
        $this->actingAs($this->administrator());
        $this->post('/admin/programs', $this->programData([
            'featured_image' => UploadedFile::fake()->image('program-cover.png', 960, 540),
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $program = Program::sole();
        $this->assertStringStartsWith('programs/featured/', $program->featured_image);
        Storage::disk('public')->assertExists($program->featured_image);
        $imageUrl = asset('storage/'.$program->featured_image);
        $this->get('/programs')->assertOk()->assertSee($imageUrl, false);
        $this->get(route('programs.show', $program))->assertOk()->assertSee($imageUrl, false);
        $this->get('/dashboard')->assertOk()->assertSee($imageUrl, false);
        $this->get(route('admin.programs.edit', $program))->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)->assertSee('name="featured_image"', false)->assertSee($imageUrl, false);
    }

    public function test_program_image_can_be_replaced_and_is_kept_when_no_new_image_is_uploaded(): void
    {
        Storage::fake('public');
        $this->actingAs($this->administrator());
        $original = UploadedFile::fake()->image('original.jpg')->store('programs/featured', 'public');
        $program = $this->program(['featured_image' => $original]);
        $data = $this->programData();

        $this->put(route('admin.programs.update', $program), $data)->assertSessionHasNoErrors();
        $this->assertSame($original, $program->fresh()->featured_image);

        $this->put(route('admin.programs.update', $program), $data + [
            'featured_image' => UploadedFile::fake()->image('replacement.png'),
        ])->assertSessionHasNoErrors();
        $this->assertNotSame($original, $program->fresh()->featured_image);
        Storage::disk('public')->assertExists($program->fresh()->featured_image);
    }

    public function test_program_upload_rejects_non_images_and_files_over_four_megabytes(): void
    {
        Storage::fake('public');
        $this->actingAs($this->administrator());
        $spoofedImage = UploadedFile::fake()->createWithContent('fake.jpg', 'not an image');
        foreach ([
            new UploadedFile($spoofedImage->getPathname(), 'fake.jpg', 'image/jpeg', null, true),
            UploadedFile::fake()->image('oversized.png')->size(4097),
            UploadedFile::fake()->createWithContent('unsafe.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ] as $file) {
            $this->post('/admin/programs', $this->programData(['featured_image' => $file]))->assertSessionHasErrors('featured_image');
        }
        $this->assertDatabaseCount('programs', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Http::preventStrayRequests();
    }

    private function administrator(array $permissions = ['program.view', 'program.create', 'program.update', 'program.publish', 'program.archive', 'category.manage']): User
    {
        $user = User::factory()->create();
        foreach (array_merge(['dashboard.view'], $permissions) as $name) {
            Permission::findOrCreate($name, 'web');
            $user->givePermissionTo($name);
        }

        return $user;
    }

    private function program(array $attributes = []): Program
    {
        return Program::factory()->published()->create($attributes + [
            'program_category_id' => ProgramCategory::factory()->create()->id,
            'donation_category_id' => ProgramSupportFund::get()->id,
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ]);
    }

    private function programData(array $overrides = []): array
    {
        return $overrides + [
            'program_category_id' => ProgramCategory::factory()->create()->id,
            'title_en' => 'Winter Support', 'title_bn' => 'শীতকালীন সহায়তা',
            'body_en' => 'Help families with warm clothing.', 'body_bn' => 'পরিবারগুলোকে শীতবস্ত্র দিয়ে সহায়তা করুন।',
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ', 'status' => 'published',
        ];
    }

    private function guestData(Program $program, array $overrides = []): array
    {
        return $overrides + [
            'program_id' => $program->id, 'donor_name' => 'Guest Supporter', 'donor_phone' => '+8801712345678',
            'amount' => '500.50', 'website' => '', 'form_rendered_at' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp),
        ];
    }

    public function test_admin_can_create_publish_edit_and_archive_a_bilingual_program(): void
    {
        $this->actingAs($this->administrator());
        $this->get('/admin/programs')->assertOk();
        $this->get('/admin/programs/create')->assertOk();
        $data = $this->programData();
        $this->post('/admin/programs', $data)->assertSessionHasNoErrors()->assertRedirect();
        $program = Program::sole();
        $this->assertSame('Winter Support', $program->title_en);
        $this->assertSame('শীতকালীন সহায়তা', $program->title_bn);
        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $program->youtube_url);
        $this->assertSame(ContentStatus::Published, $program->status);
        $this->assertSame(ProgramSupportFund::get()->id, $program->donation_category_id);
        $slug = $program->slug;
        $this->get(route('admin.programs.edit', $program))->assertOk();
        $this->put(route('admin.programs.update', $program), array_replace($data, ['title_en' => 'Updated Winter Program']))->assertSessionHasNoErrors();
        $this->assertSame($slug, $program->fresh()->slug);
        $this->assertSame('Updated Winter Program', $program->fresh()->title_en);
        $this->post(route('admin.programs.archive', $program))->assertRedirect('/admin/programs');
        $this->get(route('programs.show', $program))->assertNotFound();
        $this->assertDatabaseHas('audit_logs', ['action' => 'program.archived', 'auditable_id' => $program->id]);
    }

    public function test_category_management_supports_both_languages_and_protects_used_categories(): void
    {
        $this->actingAs($this->administrator());
        $this->get('/admin/program-categories')->assertOk();
        $this->post('/admin/program-categories', ['name_en' => 'Education', 'name_bn' => 'শিক্ষা', 'sort_order' => 1])->assertSessionHasNoErrors();
        $category = ProgramCategory::sole();
        $this->put(route('admin.program-categories.update', $category), ['name_en' => 'Learning', 'name_bn' => 'শিক্ষা সহায়তা', 'sort_order' => 2])->assertSessionHasNoErrors();
        $this->assertSame('Learning', $category->fresh()->name_en);
        $program = $this->program(['program_category_id' => $category->id]);
        $this->delete(route('admin.program-categories.destroy', $category))->assertSessionHasErrors('category');
        $this->assertDatabaseHas('program_categories', ['id' => $category->id]);
        $unused = ProgramCategory::factory()->create();
        $this->delete(route('admin.program-categories.destroy', $unused))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('program_categories', ['id' => $unused->id]);
    }

    public function test_program_administration_enforces_permissions(): void
    {
        $program = $this->program();
        $this->get('/admin/programs')->assertRedirect('/login');
        $this->actingAs($this->administrator([]));
        $this->get('/admin/programs')->assertForbidden();
        $this->post('/admin/programs', $this->programData())->assertForbidden();
        $this->put(route('admin.programs.update', $program), $this->programData())->assertForbidden();
        $this->post(route('admin.programs.archive', $program))->assertForbidden();
        $this->post('/admin/program-categories', [])->assertForbidden();
    }

    public function test_draft_creator_cannot_publish_or_change_live_content(): void
    {
        $this->actingAs($this->administrator(['program.view', 'program.create', 'program.update']));
        $this->post('/admin/programs', $this->programData())->assertForbidden();
        $this->post('/admin/programs', $this->programData(['status' => 'draft']))->assertSessionHasNoErrors();
        $this->assertSame(ContentStatus::Draft, Program::sole()->status);
        $live = $this->program();
        $this->put(route('admin.programs.update', $live), $this->programData(['status' => 'draft']))->assertForbidden();
        $this->assertSame(ContentStatus::Published, $live->fresh()->status);
    }

    public function test_required_bilingual_fields_category_and_video_are_validated(): void
    {
        $this->actingAs($this->administrator());
        $this->post('/admin/programs', $this->programData(['title_bn' => '', 'body_en' => '', 'program_category_id' => 99999, 'youtube_url' => 'https://evil.test/embed/dQw4w9WgXcQ']))
            ->assertSessionHasErrors(['title_bn', 'body_en', 'program_category_id', 'youtube_url']);
        $this->assertDatabaseCount('programs', 0);
    }

    public function test_youtube_urls_are_allowlisted_and_canonical_video_ids_are_extracted(): void
    {
        foreach (['https://youtu.be/dQw4w9WgXcQ?si=test', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://m.youtube.com/shorts/dQw4w9WgXcQ', 'https://youtube.com/live/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'] as $url) {
            $this->assertSame('dQw4w9WgXcQ', YouTubeVideo::id($url));
        }
        foreach (['javascript:alert(1)', 'https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', 'https://evil.test/watch?v=dQw4w9WgXcQ', 'https://evil@youtube.com/watch?v=dQw4w9WgXcQ', 'https://youtube.com/watch?v[]=dQw4w9WgXcQ', 'https://youtu.be/invalid', 'http://youtube.com/watch?v=dQw4w9WgXcQ'] as $url) {
            $this->assertNull(YouTubeVideo::id($url));
        }
    }

    public function test_public_program_cards_details_video_and_category_filters_are_dynamic(): void
    {
        $program = $this->program(['title_en' => 'Selected Program', 'body_en' => '<script>alert(1)</script>']);
        $other = $this->program(['title_en' => 'Different Program']);
        $this->withSession(['locale' => 'en'])->get('/programs?category='.$program->programCategory->slug)->assertOk()->assertSee('Selected Program')->assertDontSee('Different Program');
        $this->get(route('programs.show', $program))->assertOk()->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertSee('name="donor_name"', false)->assertSee('name="donor_phone"', false)->assertSee('name="program_id"', false);
        $this->get('/')->assertSee('Selected Program')->assertSee('Different Program');
        $this->withSession(['locale' => 'bn'])->get(route('programs.show', $program))->assertSee($program->title_bn);
    }

    public function test_member_programs_menu_cards_and_payment_form_use_dashboard_routes(): void
    {
        $program = $this->program();
        $other = $this->program();
        $this->get('/dashboard/programs')->assertRedirect('/login');
        $this->actingAs(User::factory()->create());
        $this->get('/dashboard')->assertOk()->assertSee(route('dashboard.programs.index'), false)->assertSee(route('dashboard.programs.show', $program), false)->assertSee(route('dashboard.programs.show', $other), false);
        $this->get('/dashboard/programs')->assertOk()->assertSee('name="program_id"', false)->assertSee('name="amount"', false)->assertDontSee('name="donor_name"', false)->assertDontSee('name="donor_phone"', false);
        $this->get(route('dashboard.programs.show', $program))->assertOk()->assertSee('name="amount"', false)->assertDontSee('name="donor_phone"', false);
    }

    public function test_admin_dashboard_also_shows_program_cards(): void
    {
        $program = $this->program();
        $this->actingAs($this->administrator())->get('/admin')->assertOk()->assertSee(route('dashboard.programs.show', $program), false);
    }

    public function test_guest_can_donate_to_a_program_with_name_phone_and_amount(): void
    {
        $program = $this->program();
        $this->post('/program-donations', $this->guestData($program))->assertSessionHasNoErrors()->assertRedirect();
        $donation = Donation::sole();
        $this->assertSame($program->id, $donation->program_id);
        $this->assertSame($program->donation_category_id, $donation->donation_category_id);
        $this->assertSame($program->title_en, $donation->program_title_en);
        $this->assertSame('01712345678', $donation->donor_phone);
        $this->assertNull($donation->user_id);
        $this->assertSame(DonationSource::Public, $donation->source);
        $this->assertSame(DonationStatus::Paid, $donation->status);
        $this->assertNull($donation->donation_month);
        $this->assertDatabaseCount('donation_receipts', 1);
    }

    public function test_member_donation_uses_only_program_and_amount_and_ignores_forged_identity(): void
    {
        $program = $this->program();
        $user = User::factory()->create(['name' => 'Actual Member', 'phone' => '01812345678']);
        $this->actingAs($user)->post('/program-donations', ['program_id' => $program->id, 'amount' => 700, 'donor_name' => 'Forged', 'donor_phone' => '01799999999', 'donation_category_id' => 999999])->assertSessionHasNoErrors()->assertRedirect();
        $donation = Donation::sole();
        $this->assertSame($user->id, $donation->user_id);
        $this->assertSame('Actual Member', $donation->donor_name);
        $this->assertSame('01812345678', $donation->donor_phone);
        $this->assertSame($user->email, $donation->donor_email);
        $this->assertSame(DonationSource::Member, $donation->source);
        $this->assertSame([], $user->paidDonationMonths());
        $this->assertNull($donation->donation_year);
        $title = $program->title_en;
        $program->update(['title_en' => 'Renamed after donation', 'status' => ContentStatus::Archived]);
        $this->withSession(['locale' => 'en'])->get(route('dashboard.donations.show', $donation))->assertOk()->assertSee($title)->assertDontSee('Renamed after donation');
    }

    public function test_guest_identity_honeypot_and_amount_validation_block_invalid_payments(): void
    {
        $program = $this->program();
        foreach ([['donor_name' => ''], ['donor_phone' => '123'], ['website' => 'spam'], ['form_rendered_at' => 'invalid'], ['amount' => '1e10'], ['amount' => '10.001'], ['amount' => '0']] as $bad) {
            $this->post('/program-donations', $this->guestData($program, $bad))->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('donations', 0);
        Http::assertNothingSent();
    }

    public function test_drafts_future_archived_deleted_and_inactive_fund_programs_cannot_collect_money(): void
    {
        $program = $this->program();
        foreach ([['status' => ContentStatus::Draft], ['status' => ContentStatus::Archived], ['status' => ContentStatus::Published, 'published_at' => now()->addDay()]] as $attributes) {
            $program->update($attributes);
            $this->get(route('programs.show', $program))->assertNotFound();
            $this->post('/program-donations', $this->guestData($program))->assertSessionHasErrors('program_id');
        }
        $program->update(['status' => ContentStatus::Published, 'published_at' => now()]);
        $program->donationCategory->update(['is_active' => false]);
        $this->post('/program-donations', $this->guestData($program))->assertSessionHasErrors('program_id');
        $program->delete();
        $this->post('/program-donations', $this->guestData($program))->assertSessionHasErrors('program_id');
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_program_fund_minimum_is_enforced(): void
    {
        $program = $this->program();
        $program->donationCategory->update(['minimum_amount' => 1000]);
        $this->post('/program-donations', $this->guestData($program))->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_failed_program_payment_cannot_be_restarted_after_archival(): void
    {
        $program = $this->program();
        $user = User::factory()->create();
        $donation = Donation::factory()->create(['user_id' => $user->id, 'program_id' => $program->id, 'donation_category_id' => $program->donation_category_id, 'status' => DonationStatus::Failed]);
        PaymentTransaction::factory()->create(['donation_id' => $donation->id, 'status' => PaymentTransactionStatus::Failed]);
        $program->update(['status' => ContentStatus::Archived]);
        $this->actingAs($user)->post(route('dashboard.donations.retry', $donation))->assertSessionHasErrors('program_id');
        $this->assertDatabaseCount('payment_transactions', 1);
    }

    public function test_program_support_fund_is_not_a_general_donation_option(): void
    {
        $fund = ProgramSupportFund::get();
        $this->get('/donate')->assertViewHas('categories', fn ($categories) => ! $categories->contains('id', $fund->id));
    }

    public function test_guest_program_checkout_redirects_to_texon_and_receipt_follows_verification(): void
    {
        config(['payments.driver' => 'texon', 'payments.texon.api_key' => 'tx_test_programs', 'payments.texon.mode' => 'sandbox']);
        $program = $this->program();
        Http::fake(function ($request) {
            if ($request->method() === 'POST') {
                return Http::response(['id' => 'pay-program-1', 'order_id' => $request['order_id'], 'amount' => $request['amount'], 'currency' => 'BDT', 'mode' => 'sandbox', 'status' => 'pending', 'payment_url' => 'https://pay.texonltd.com/pay/pay-program-1'], 201);
            }
            $tx = PaymentTransaction::sole();

            return Http::response(['id' => 'pay-program-1', 'order_id' => $tx->merchant_invoice_number, 'amount' => (float) $tx->amount, 'currency' => 'BDT', 'mode' => 'sandbox', 'status' => 'success', 'eps_transaction_id' => 'EPS-PROGRAM-1']);
        });
        $this->post('/program-donations', $this->guestData($program))->assertStatus(303)->assertRedirect('https://pay.texonltd.com/pay/pay-program-1');
        $donation = Donation::sole();
        $this->assertSame(DonationStatus::Pending, $donation->status);
        $this->assertDatabaseCount('donation_receipts', 0);
        Http::assertSent(fn ($request) => $request->method() === 'POST' && $request['metadata']['program_id'] === (string) $program->id && str_contains($request['product_name'], $program->title_en));
        $returnUrl = Http::recorded(fn ($request) => $request->method() === 'POST')->first()[0]['success_url'];
        $response = $this->get($returnUrl)->assertRedirect();
        $this->assertSame(DonationStatus::Paid, $donation->fresh()->status);
        $this->withSession(['locale' => 'en'])->get($response->headers->get('Location'))->assertOk()->assertSee($program->title_en);
    }

    public function test_signed_in_program_checkout_redirects_to_texon_without_identity_fields(): void
    {
        config(['payments.driver' => 'texon', 'payments.texon.api_key' => 'tx_test_programs', 'payments.texon.mode' => 'sandbox']);
        $program = $this->program();
        $user = User::factory()->create();
        Http::fake(fn ($request) => Http::response(['id' => 'pay-member-program', 'order_id' => $request['order_id'], 'amount' => $request['amount'], 'currency' => 'BDT', 'mode' => 'sandbox', 'status' => 'pending', 'payment_url' => 'https://pay.texonltd.com/pay/pay-member-program'], 201));
        $this->actingAs($user)->post('/program-donations', ['program_id' => $program->id, 'amount' => 300])->assertStatus(303)->assertRedirect('https://pay.texonltd.com/pay/pay-member-program');
        Http::assertSent(fn ($request) => $request['customer']['name'] === $user->name && $request['customer']['phone'] === $user->phone);
        $this->assertSame($user->id, Donation::sole()->user_id);
    }
}
