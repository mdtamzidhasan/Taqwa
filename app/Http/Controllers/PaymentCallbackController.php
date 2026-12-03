<?php

namespace App\Http\Controllers;

use App\Actions\Donations\ProcessPaymentCallback;
use App\Contracts\PaymentGatewayContract;
use App\Models\PaymentTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class PaymentCallbackController extends Controller
{
    /**
     * The seam a real bKash redirect-back (or, later, a webhook) lands on.
     * Deliberately gateway-agnostic: it hands whatever the request carried
     * to the bound gateway's verify() and lets that derive the authoritative
     * outcome — this controller never trusts amounts or status out of the
     * request directly. Not linked from the UI yet since the current
     * (synchronous, stub) gateway never leaves a transaction pending long
     * enough to need it — it exists for direct testing and for the real
     * gateway to use once it's wired up.
     */
    public function handle(
        PaymentTransaction $transaction,
        Request $request,
        PaymentGatewayContract $gateway,
        ProcessPaymentCallback $action
    ): RedirectResponse {
        $result = $gateway->verify($transaction, $request->all());

        $action->handle($transaction, $result);

        return redirect()->to(URL::signedRoute('donations.outcome', $transaction->donation));
    }
}
