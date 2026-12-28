<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Models\PaymentTransaction;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Console\Command;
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
            'Canonical HTTPS URL' => str_starts_with(config('app.url'), 'https://') && ! str_contains(config('app.url'), 'localhost'),
            'Application encryption key configured' => filled(config('app.key')),
            'Secure session cookie' => config('session.secure') === true,
            'Stored sessions encrypted' => config('session.encrypt') === true,
            'Real mail transport configured' => ! in_array(config('mail.default'), ['log', 'array']),
            'Real queue configured' => ! in_array(config('queue.default'), ['sync', 'null']),
            'Texon payment driver' => config('payments.driver') === 'texon',
            'Texon live credentials configured' => config('payments.texon.mode') === 'live' && str_starts_with(config('payments.texon.api_key') ?? '', 'tx_live_'),
            'Texon webhook secret configured' => strlen(config('payments.texon.webhook_secret') ?? '') >= 16,
            'BCMath installed' => extension_loaded('bcmath'),
            'Storage writable' => is_writable(storage_path('framework')) && is_writable(storage_path('logs')),
        ];
        try {
            DB::select('SELECT 1');
            $checks['Database accessible'] = true;
            $checks['Payment hardening migration applied'] = Schema::hasTable('code_sequences') && Schema::hasColumn('payment_transactions', 'checkout_url');
            $contact = SiteSetting::whereIn('key', ['contact_email', 'contact_phone', 'contact_address'])->pluck('value', 'key');
            $checks['Public contact details complete'] = $contact->count() === 3 && $contact->every(fn ($v) => filled($v));
            $checks['Public information published'] = Page::whereIn('slug', ['about', 'privacy', 'terms', 'refunds'])->where('status', 'published')->count() === 4;
            $checks['Public content approved by owner'] = SiteSetting::where('key', 'content_approved_at')->whereNotNull('value')->exists();
            $checks['No known-default administrator passwords'] = ! User::role(['Administrator', 'Super Admin'])->get()->contains(fn ($u) => Hash::check('Password@123', $u->password));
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
}
