<?php

namespace App\Http\Controllers;

use App\Actions\Donations\ProcessPaymentCallback;
use App\Contracts\PaymentGatewayContract;
use App\Models\PaymentTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class PaymentCallbackController extends Controller
{
    /** Browser return: requires the original private checkout state, then queries the provider. */
    public function handle(
        PaymentTransaction $transaction,
        Request $request,
        PaymentGatewayContract $gateway,
        ProcessPaymentCallback $action
    ): RedirectResponse {
        $state = $request->query('state');
        abort_unless(is_string($state) && strlen($state) === 64 && $transaction->return_token_hash
            && hash_equals($transaction->return_token_hash, hash('sha256', $state)), 403);
        abort_if($request->has('payment_id') && $transaction->gateway_payment_id && $request->query('payment_id') !== $transaction->gateway_payment_id, 403);
        try {
            $result = $gateway->verify($transaction, []);
            $action->handle($transaction, $result);
        } catch (\Throwable $exception) {
            Log::warning('payment_return.verification_unavailable', ['transaction_id' => $transaction->id, 'exception_class' => $exception::class]);
        }

        return redirect()->to(URL::signedRoute('donations.outcome', $transaction->donation));
    }
}
