<?php

namespace App\Http\Controllers;

use App\Actions\Donations\ProcessPaymentCallback;
use App\Enums\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Services\Payments\TexonGateway;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TexonWebhookController extends Controller
{
    public function __invoke(Request $request, TexonGateway $gateway, ProcessPaymentCallback $action): Response
    {
        abort_unless(config('payments.driver') === 'texon', 503);
        $secret = config('payments.texon.webhook_secret');
        abort_unless(is_string($secret) && strlen($secret) >= 16, 503);
        abort_if(strlen($request->getContent()) > 65536, 413);
        $header = $request->header('X-Texon-Signature', '');
        abort_unless(preg_match('/^t=(\d{10}),v1=([a-f0-9]{64})$/D', $header, $parts), 400);
        abort_unless(abs(now()->timestamp - (int) $parts[1]) <= 300
            && hash_equals(hash_hmac('sha256', $parts[1].'.'.$request->getContent(), $secret), $parts[2]), 400);
        $event = json_decode($request->getContent(), true, 32);
        abort_unless(is_array($event) && is_string($event['event'] ?? null), 400);
        if ($event['event'] === 'test.ping') {
            return response()->noContent();
        }
        if (! str_starts_with($event['event'], 'payment.') && ! str_starts_with($event['event'], 'refund.')) {
            return response()->noContent();
        }
        $id = str_starts_with($event['event'], 'refund.') ? ($event['data']['payment_id'] ?? null) : ($event['data']['id'] ?? null);
        abort_unless(is_string($id) && $id !== '', 400);
        $transaction = PaymentTransaction::where('gateway', PaymentGateway::Texon)->where('gateway_payment_id', $id)->first();
        if (! $transaction && str_starts_with($event['event'], 'payment.') && is_string($event['data']['order_id'] ?? null)) {
            $transaction = PaymentTransaction::where('gateway', PaymentGateway::Texon)
                ->where('merchant_invoice_number', $event['data']['order_id'])->first();
        }
        // Return a failure for a delivery racing local persistence, so Texon retries.
        abort_unless($transaction, 404);
        $action->handle($transaction, $gateway->verify($transaction, []));

        return response()->noContent();
    }
}
