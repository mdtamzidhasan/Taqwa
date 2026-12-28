<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Models\PaymentTransaction;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ProductionCheck extends Command
{
    protected $signature = 'production:check';

    protected $description = 'Check deployment configuration without printing credentials or changing data';

    public function handle(): int
    {
        $checks = [
            'Production environment' => app()->isProduction(),
            'Debug disabled' => ! config('app.debug'),
            'Canonical public HTTPS URL' => $this->validPublicUrl(config('app.url')),
            'Application encryption key valid' => $this->validApplicationKey(),
            'Configuration cached' => app()->configurationIsCached(),
            'Routes cached' => app()->routesAreCached(),
            'Vite development server disabled' => ! file_exists(public_path('hot')),
            'Only explicit proxy addresses trusted' => array_intersect(['*', '**', 'REMOTE_ADDR', '0.0.0.0/0', '::/0'], config('trustedproxy.proxies', [])) === [],
            'Secure session cookie' => config('session.secure') === true,
            'Session cookies HTTP-only' => config('session.http_only') === true,
            'Session SameSite protection' => in_array(config('session.same_site'), ['lax', 'strict'], true),
            'Server-side persistent sessions' => in_array(config('session.driver'), ['database', 'redis', 'file'], true),
            'Persistent rate-limit cache' => ! in_array(config('cache.default'), ['array', 'null'], true),
            'Stored sessions encrypted' => config('session.encrypt') === true,
            'Real mail transport configured' => ! in_array(config('mail.default'), ['log', 'array']),
            'Durable queue configured' => in_array(config('queue.default'), ['database', 'redis', 'sqs', 'beanstalkd'], true),
            'Texon payment driver' => config('payments.driver') === 'texon',
            'Texon live credentials configured' => config('payments.texon.mode') === 'live' && str_starts_with(config('payments.texon.api_key') ?? '', 'tx_live_'),
            'Texon webhook secret configured' => strlen(config('payments.texon.webhook_secret') ?? '') >= 16,
            'Supported deployment PHP version (8.4 or 8.5)' => PHP_VERSION_ID >= 80400 && PHP_VERSION_ID < 80600,
            'Required PHP extensions installed' => collect(['bcmath', 'pdo', 'pdo_mysql', 'curl', 'dom', 'fileinfo', 'mbstring', 'openssl', 'xml'])->every(fn ($extension) => extension_loaded($extension)),
            'Storage writable' => is_writable(storage_path('framework')) && is_writable(storage_path('logs')),
        ];
        try {
            DB::select('SELECT 1');
            $checks['Database accessible'] = true;
            $migrator = app('migrator');
            $checks['All migrations applied'] = $migrator->repositoryExists()
                && array_diff(array_keys($migrator->getMigrationFiles([database_path('migrations')])), $migrator->getRepository()->getRan()) === [];
            $checks['Member profile migration applied'] = Schema::hasColumn('member_profiles', 'company');
            $checks['Payment hardening migration applied'] = Schema::hasTable('code_sequences') && Schema::hasColumn('payment_transactions', 'checkout_url');
            $contact = SiteSetting::whereIn('key', ['contact_email', 'contact_phone', 'contact_address'])->pluck('value', 'key');
            $checks['Public contact details complete'] = $contact->count() === 3 && $contact->every(fn ($v) => filled($v));
            $checks['Public information published'] = Page::whereIn('slug', ['about', 'privacy', 'terms', 'refunds'])->where('status', 'published')->count() === 4;
            $checks['Public content approved by owner'] = SiteSetting::where('key', 'content_approved_at')->whereNotNull('value')->where('value', '<>', '')->exists();
            $administrators = User::whereHas('roles', fn ($query) => $query->whereIn('name', ['Administrator', 'Super Admin']))->get();
            $checks['Eligible administrator configured'] = $administrators->contains(fn ($user) => $user->isEligibleToLogin());
            $checks['No known-default administrator passwords'] = ! $administrators->contains(fn ($u) => Hash::check('Password@123', $u->password));
            $checks['No sandbox Texon records'] = ! PaymentTransaction::where('gateway', 'texon')->where(function ($query) {
                $query->where('response_payload->mode', 'sandbox')->orWhere('verification_payload->mode', 'sandbox');
            })->exists();
            $checks['No simulated payment records'] = ! PaymentTransaction::where('gateway', 'bkash')->where('gateway_payment_id', 'like', 'FAKE%')->exists();
        } catch (Throwable $exception) {
            $checks['Database and deployed content checks'] = false;
        }
        foreach ($checks as $label => $passed) {
            $this->line(($passed ? 'PASS ' : 'FAIL ').$label);
        }
        $this->line('Also verify HTTPS/proxy handling, mail delivery, workers, backups/restore, monitoring and real payments on the actual host.');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }

    private function validPublicUrl(?string $url): bool
    {
        $parts = parse_url($url ?? '');
        $host = strtolower($parts['host'] ?? '');

        return ($parts['scheme'] ?? '') === 'https' && ! isset($parts['user']) && ! isset($parts['pass'])
            && ! isset($parts['query']) && ! isset($parts['fragment'])
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && str_contains($host, '.') && ! filter_var($host, FILTER_VALIDATE_IP)
            && ! preg_match('/(?:^|\.)(?:localhost|test|local|example|invalid)$/D', $host)
            && ! str_contains($host, 'your_domain');
    }

    private function validApplicationKey(): bool
    {
        $key = config('app.key');
        if (! is_string($key)) {
            return false;
        }
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true);
        }

        return is_string($key) && Encrypter::supported($key, config('app.cipher'));
    }
}
