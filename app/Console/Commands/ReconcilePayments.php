<?php

namespace App\Console\Commands;

use App\Actions\Donations\ProcessPaymentCallback;
use App\Enums\PaymentGateway;
use App\Enums\PaymentTransactionStatus;
use App\Models\PaymentTransaction;
use App\Services\Payments\TexonGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile {--limit=100}';

    protected $description = 'Recover open Texon checkouts using authoritative API records, without creating charges';

    public function handle(TexonGateway $gateway, ProcessPaymentCallback $action): int
    {
        if (config('payments.driver') !== 'texon') {
            $this->error('Reconciliation requires the Texon driver.');

            return self::FAILURE;
        }
        $failed = 0;
        $transactions = PaymentTransaction::where('gateway', PaymentGateway::Texon)
            ->whereIn('status', [PaymentTransactionStatus::Initiated, PaymentTransactionStatus::Pending])
            ->where('created_at', '<=', now()->subMinutes(2))->orderBy('updated_at')->orderBy('id')
            ->limit(max(1, min(100, (int) $this->option('limit'))))->get();
        foreach ($transactions as $transaction) {
            try {
                $action->handle($transaction, $gateway->verify($transaction, []));
            } catch (Throwable $exception) {
                $failed++;
                // No credentials or HTTP request/response bodies enter logs.
                Log::error('payment_transaction.reconciliation_failed', ['transaction_id' => $transaction->id, 'exception_class' => $exception::class]);
                $this->error('Review transaction '.$transaction->id.'; verification unavailable. No new charge was created.');
                $transaction->touch();
            }
        }
        $this->info('Checked '.$transactions->count().' payment attempts; '.$failed.' require attention.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
