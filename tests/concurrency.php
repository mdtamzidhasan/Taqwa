<?php

// Standalone multi-process test. SQLite always uses a disposable temporary file.
// A MySQL run is allowed only for the explicit taqwa_test database in CI.
use App\Actions\Donations\RetryDonationPayment;
use App\Actions\Donations\SubmitPublicDonation;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\PaymentTransaction;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';

$worker = ($argv[1] ?? '') === 'worker';
$mysql = getenv('DB_CONNECTION') === 'mysql';
if ($mysql && (getenv('APP_ENV') !== 'testing' || getenv('DB_DATABASE') !== 'taqwa_test')) {
    throw new RuntimeException('Concurrent MySQL checks require APP_ENV=testing and DB_DATABASE=taqwa_test.');
}
$temp = null;
if (! $mysql && ! $worker) {
    $temp = tempnam(sys_get_temp_dir(), 'taqwa-concurrency-');
    putenv('DB_DATABASE='.$temp);
}
$settings = [
    'APP_ENV' => 'testing', 'DB_CONNECTION' => $mysql ? 'mysql' : 'sqlite',
    'DB_DATABASE' => getenv('DB_DATABASE'), 'DB_URL' => '', 'PAYMENT_DRIVER' => 'fake',
    'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync', 'SESSION_DRIVER' => 'array', 'MAIL_MAILER' => 'array',
    'APP_CONFIG_CACHE' => sys_get_temp_dir().'/taqwa-unused-concurrency-config.php',
];
foreach ($settings as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if ($worker) {
    if ($argv[2] === 'number') {
        for ($i = 0; $i < 8; $i++) {
            app(SubmitPublicDonation::class)->handle(['donation_category_id' => (int) $argv[3], 'donor_name' => 'Concurrent donor', 'amount' => 100]);
        }
    } else {
        app(RetryDonationPayment::class)->handle(Donation::findOrFail((int) $argv[3]));
    }
    echo "WORKER_OK\n";
    exit(0);
}

try {
    Artisan::call('migrate', ['--force' => true]);
    $category = DonationCategory::factory()->create();
    $before = Donation::count();
    $run = function (string $mode, int $id) use ($settings): void {
        $processes = [];
        for ($i = 0; $i < 6; $i++) {
            $process = new Process([PHP_BINARY, __FILE__, 'worker', $mode, (string) $id], dirname(__DIR__), $settings);
            $process->setTimeout(60);
            $process->start();
            $processes[] = $process;
        }
        foreach ($processes as $process) {
            if ($process->wait() !== 0 || trim($process->getOutput()) !== 'WORKER_OK') {
                throw new RuntimeException($process->getErrorOutput().$process->getOutput());
            }
        }
    };
    $run('number', $category->id);
    if (Donation::count() !== $before + 48 || Donation::distinct()->count('donation_number') !== Donation::count()) {
        throw new RuntimeException('Concurrent numbering count='.Donation::count().', expected='.($before + 48).', distinct='.Donation::distinct()->count('donation_number'));
    }
    $donation = app(SubmitPublicDonation::class)->handle(['donation_category_id' => $category->id, 'donor_name' => 'Retry donor', 'amount' => 500]);
    $run('retry', $donation->id);
    if (PaymentTransaction::where('donation_id', $donation->id)->count() !== 1 || $donation->fresh()->status !== DonationStatus::Paid || $donation->receipt()->count() !== 1) {
        throw new RuntimeException('Concurrent retries created duplicate attempts or lost settlement.');
    }
    echo "PASS: 48 concurrent donations received distinct numbers; 6 concurrent retries created one payment and receipt.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage()."\n");
    $exitCode = 1;
} finally {
    if ($temp && is_file($temp)) {
        unlink($temp);
    }
}
exit($exitCode ?? 0);
