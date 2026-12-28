<?php

namespace Tests\Feature\Production;

use App\Contracts\PaymentGatewayContract;
use App\Enums\UserStatus;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\StoreMemberDonationRequest;
use App\Models\ContactMessage;
use App\Models\User;
use App\Rules\DonationAmount;
use Carbon\Carbon;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\PublicInformationSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspension_ends_an_existing_session_and_rotates_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => 'old-token']);
        $this->actingAs($user);
        $user->update(['status' => UserStatus::Suspended]);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNotSame('old-token', $user->fresh()->remember_token);
    }

    public function test_login_throttle_uses_canonical_phone_and_email(): void
    {
        foreach ([['01712345678', '+8801712345678'], ['User@example.com', ' user@example.com ']] as [$a, $b]) {
            $this->assertSame(LoginRequest::create('/login', 'POST', ['login' => $a])->throttleKey(), LoginRequest::create('/login', 'POST', ['login' => $b])->throttleKey());
        }
    }

    public function test_amount_validation_rejects_overflow_scientific_notation_and_extra_precision(): void
    {
        foreach (['1e6', '10.001', '1000000.01', '-1', '0', '9999999999999', [], '1e9999999'] as $amount) {
            $this->assertTrue(Validator::make(['amount' => $amount], ['amount' => ['required', new DonationAmount]])->fails());
        }
        foreach (['1', '10.25', '1000000.00'] as $amount) {
            $this->assertFalse(Validator::make(['amount' => $amount], ['amount' => ['required', new DonationAmount]])->fails());
        }
    }

    public function test_launch_month_and_membership_start_limit_contributions(): void
    {
        config(['launch.contributions_start_at' => '2027-01-01']);
        $this->travelTo(now()->setDate(2027, 1, 1));
        $this->assertSame(['2027-01'], StoreMemberDonationRequest::selectableMonths()->keys()->all());
        $member = User::factory()->create(['approved_at' => now()->subYear()]);
        $this->actingAs($member)->get('/dashboard')->assertViewHas('monthlyStatus', fn ($months) => count($months) === 1 && $months[0]['key'] === '2027-01');
        $this->travelTo(now()->setDate(2027, 4, 1));
        $user = User::factory()->create(['approved_at' => now()->setDate(2027, 3, 10)]);
        $this->assertSame(['2027-04', '2027-03'], StoreMemberDonationRequest::selectableMonths($user)->keys()->all());
    }

    public function test_launch_gate_opens_at_midnight_dhaka_and_keeps_login_available(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['launch.gate_enabled' => true, 'app.timezone' => 'Asia/Dhaka']);
        $this->travelTo(Carbon::parse('2026-12-31 23:59:59', 'Asia/Dhaka'));
        $this->get('/')->assertStatus(503)->assertHeader('Retry-After');
        $this->get('/login')->assertOk();
        $this->travelTo(Carbon::parse('2027-01-01 00:00:00', 'Asia/Dhaka'));
        $this->get('/')->assertOk();
    }

    public function test_production_disallows_fake_payments_and_unsafe_admin_defaults(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['payments.driver' => 'fake']);
        try {
            app(PaymentGatewayContract::class);
            $this->fail('Fake gateway accepted.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('forbidden', $exception->getMessage());
        }
        config(['administrator.email' => null, 'administrator.phone' => null, 'administrator.password' => null]);
        $this->expectException(\RuntimeException::class);
        (new AdminUserSeeder)->run();
    }

    public function test_seeded_administrator_must_change_a_secure_password(): void
    {
        config(['administrator.email' => 'owner@example.org', 'administrator.phone' => '01712345678', 'administrator.password' => 'Unique-Password-For-Tests-123!']);
        $this->seed(RolePermissionSeeder::class);
        $this->seed(AdminUserSeeder::class);
        $user = User::where('email', 'owner@example.org')->sole();
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(Hash::check('Unique-Password-For-Tests-123!', $user->password));
    }

    private function operator(array $permissions): User
    {
        $user = User::factory()->create();
        foreach (array_merge(['dashboard.view'], $permissions) as $name) {
            Permission::findOrCreate($name, 'web');
            $user->givePermissionTo($name);
        }

        return $user;
    }

    public function test_contact_inbox_enforces_permissions_and_escapes_message_content(): void
    {
        $message = ContactMessage::factory()->create(['message' => '<script>alert(1)</script>']);
        $this->actingAs($this->operator([]))->get('/admin/contact-messages')->assertForbidden();
        $user = $this->operator(['contact-message.view', 'contact-message.update']);
        $this->actingAs($user)->get('/admin/contact-messages')->assertOk();
        $this->get('/admin/contact-messages/'.$message->id)->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->patch('/admin/contact-messages/'.$message->id, ['status' => 'replied'])->assertRedirect();
        $this->assertDatabaseHas('contact_messages', ['id' => $message->id, 'status' => 'replied', 'handled_by' => $user->id]);
    }

    public function test_public_information_and_settings_require_owner_review(): void
    {
        $this->seed([PageSeeder::class, PublicInformationSeeder::class]);
        foreach (['privacy', 'terms', 'refunds'] as $slug) {
            $this->get('/information/'.$slug)->assertOk();
        }
        $user = $this->operator(['settings.manage', 'audit-log.view']);
        $this->actingAs($user)->get('/admin/settings')->assertOk();
        $this->get('/admin/audit-logs')->assertOk();
        $data = ['contact_email' => 'contact@example.org', 'contact_phone' => '01712345678', 'contact_address' => 'Dhaka', 'pages' => []];
        foreach (['about', 'privacy', 'terms', 'refunds'] as $slug) {
            $data['pages'][$slug] = ['body_bn' => 'বাংলা তথ্য', 'body_en' => 'Approved public information'];
        }
        $this->put('/admin/settings', $data)->assertSessionHasErrors('content_approved');
        $data['content_approved'] = '1';
        $this->put('/admin/settings', $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('site_settings', ['key' => 'contact_email', 'value' => 'contact@example.org']);
        $this->assertDatabaseHas('pages', ['slug' => 'privacy', 'body_en' => 'Approved public information']);
    }
}
