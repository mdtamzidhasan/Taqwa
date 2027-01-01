<?php

namespace App\Http\Controllers;

use App\Actions\Donations\ProcessPaymentCallback;
use App\Contracts\PaymentGatewayContract;
use App\Enums\DonationStatus;
use App\Models\PaymentTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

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
        // Tolerate a provider that appends its own "?payment_id=…" to our query string.
        $state = is_string($state) ? Str::before($state, '?') : null;
        abort_unless(is_string($state) && strlen($state) === 64 && $transaction->return_token_hash
            && hash_equals($transaction->return_token_hash, hash('sha256', $state)), 403);
        abort_if($request->has('payment_id') && $transaction->gateway_payment_id && $request->query('payment_id') !== $transaction->gateway_payment_id, 403);
        try {
            $result = $gateway->verify($transaction, []);
            $action->handle($transaction, $result);
        } catch (\Throwable $exception) {
            Log::warning('payment_return.verification_unavailable', ['transaction_id' => $transaction->id, 'exception_class' => $exception::class]);
        }

        $donation = $transaction->donation()->firstOrFail();

        // Signed-in donors come back to their own portal; guests (or a browser
        // without the session) get the signed public result page.
        if ($donation->user_id && $donation->user_id === $request->user()?->id) {
            $redirect = redirect()->route('dashboard.donations.show', $donation);

            return $donation->status === DonationStatus::Paid
                ? $redirect->with('status', __('member-area.donations.payment_success', ['number' => $donation->donation_number]))
                : $redirect;
        }

        return redirect()->to(URL::signedRoute('donations.outcome', $donation));
    }
}
