<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\BotProtection\HoneypotBotProtector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InfrastructureSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);
        Request::setTrustedProxies([], 0);
        parent::tearDown();
    }

    public function test_production_rejects_unrecognized_host_headers(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.url' => 'https://taqwa.example.org']);
        $this->get('https://taqwa.example.org/login')->assertOk();
        $this->get('https://attacker.example/login')->assertBadRequest();
    }

    public function test_forwarding_headers_are_only_honored_from_explicit_proxy_addresses(): void
    {
        Route::get('/security-request-test', fn (Request $request) => response()->json([
            'secure' => $request->isSecure(), 'ip' => $request->ip(), 'host' => $request->getHost(),
        ]));
        $headers = ['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'attacker.example'];
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10']);
        config(['trustedproxy.proxies' => []]);
        $this->get('/security-request-test', $headers)->assertJson(['secure' => false, 'ip' => '10.0.0.10', 'host' => 'localhost']);
        config(['trustedproxy.proxies' => ['10.0.0.10']]);
        $this->get('/security-request-test', $headers)->assertJson(['secure' => true, 'ip' => '203.0.113.9', 'host' => 'localhost']);
    }

    public function test_private_authentication_pages_disable_caching_and_referrers(): void
    {
        foreach (['/login', '/forgot-password', '/reset-password/example-token?email=member@example.com'] as $url) {
            $response = $this->get($url)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
    }

    public function test_queued_password_reset_tokens_are_encrypted(): void
    {
        $user = User::factory()->create();
        $job = new SendQueuedNotifications($user, new ResetPasswordNotification('private-reset-token-for-test'), ['mail']);
        $job->beforeCommit();
        app('queue')->connection('database')->push($job);
        $payload = DB::table('jobs')->value('payload');
        $this->assertStringNotContainsString('private-reset-token-for-test', $payload);
        $this->assertStringContainsString('private-reset-token-for-test', Crypt::decryptString(json_decode($payload, true)['data']['command']));
    }

    public function test_production_check_rejects_placeholder_domains_without_printing_credentials(): void
    {
        config(['payments.texon.api_key' => 'tx_live_private-test-key', 'payments.texon.webhook_secret' => 'private-test-webhook-secret']);
        foreach (['https://YOUR_DOMAIN', 'https://taqwa.test', 'https://user@taqwa.example.org'] as $url) {
            config(['app.url' => $url]);
            Artisan::call('production:check');
            $output = Artisan::output();
            $this->assertStringContainsString('FAIL Canonical public HTTPS URL', $output);
            $this->assertStringNotContainsString('private-test', $output);
        }
    }

    public function test_honeypot_timestamps_reject_stale_future_and_oversized_values(): void
    {
        $protector = new HoneypotBotProtector;
        foreach ([now()->subHours(3)->timestamp, now()->addMinute()->timestamp] as $timestamp) {
            $request = Request::create('/', 'POST', ['form_rendered_at' => Crypt::encryptString((string) $timestamp)]);
            $this->assertFalse($protector->passes($request));
        }
        $this->assertFalse($protector->passes(Request::create('/', 'POST', ['form_rendered_at' => str_repeat('a', 2049)])));
        $this->assertTrue($protector->passes(Request::create('/', 'POST', ['form_rendered_at' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp)])));
    }

    public function test_malformed_public_form_values_return_validation_errors_instead_of_server_errors(): void
    {
        foreach (['/donate', '/donate/quick'] as $path) {
            $this->postJson($path, ['donation_category_id' => [1], 'amount' => '500', 'contact' => ['invalid'], 'donor_phone' => ['invalid']])->assertUnprocessable();
        }
        $this->postJson('/become-a-member', ['phone' => ['invalid'], 'email' => ['invalid']])->assertUnprocessable();
        $this->postJson('/membership-status', ['phone' => ['invalid'], 'application_number' => ['invalid']])->assertUnprocessable();
    }

    public function test_csrf_is_required_for_regular_posts_when_test_bypass_is_disabled(): void
    {
        $this->app->detectEnvironment(fn () => 'staging');
        $this->post('/login', ['login' => 'member@example.com', 'password' => 'password'])->assertStatus(419);
    }
}
