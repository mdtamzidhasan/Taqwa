<?php

namespace Tests\Feature\Auth;

use App\Models\MemberApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_login_form_is_available_without_a_light_toggle(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('data-lamp', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('name="login"', false)
            ->assertSee('name="password"', false);
    }

    public function test_login_screen_displays_validation_errors_and_keeps_the_login_value(): void
    {
        $this->from('/login')->post('/login', ['login' => 'nobody@example.com', 'password' => 'wrong-password']);

        $this->get('/login')
            ->assertOk()
            ->assertSee('id="login-error"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="nobody@example.com"', false)
            ->assertDontSee('data-lamp', false);
    }

    public function test_users_can_authenticate_using_email(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public static function phoneFormatProvider(): array
    {
        return [
            'local format' => ['01712345678'],
            'country code, no plus' => ['8801712345678'],
            'country code, with plus' => ['+8801712345678'],
        ];
    }

    #[DataProvider('phoneFormatProvider')]
    public function test_users_can_authenticate_using_phone_in_various_formats(string $inputFormat): void
    {
        User::factory()->create(['phone' => '01712345678']);

        $response = $this->post('/login', [
            'login' => $inputFormat,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'login' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_pending_applicant_cannot_log_in(): void
    {
        $application = MemberApplication::factory()->create([
            'phone' => '01799999999',
            'email' => 'applicant@example.com',
        ]);

        $response = $this->post('/login', [
            'login' => $application->email,
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('login');
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        $user = User::factory()->suspended()->create();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('login');
    }

    public function test_unapproved_user_cannot_log_in(): void
    {
        $user = User::factory()->unapproved()->create();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('login');
    }

    public function test_login_is_throttled_after_too_many_attempts(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'login' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('login');

        RateLimiter::clear(Str::transliterate(Str::lower($user->email)).'|127.0.0.1');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_there_is_no_public_registration_route(): void
    {
        $this->get('/register')->assertNotFound();
        $this->assertFalse(Route::has('register'));
    }

    public function test_administrator_is_redirected_to_admin_dashboard(): void
    {
        Permission::findOrCreate('dashboard.view', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::findOrCreate('Administrator', 'web')->syncPermissions(['dashboard.view']);

        $admin = User::factory()->create();
        $admin->assignRole('Administrator');

        $response = $this->post('/login', [
            'login' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_plain_member_is_redirected_to_member_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_user_with_forced_password_change_is_redirected_to_change_password_page(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('password.force-change', absolute: false));
    }

    public function test_user_required_to_change_password_cannot_access_other_pages_until_done(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect(route('password.force-change', absolute: false));
    }
}
