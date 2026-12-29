<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\PaymentLink;
use App\Support\Fonepay\FonepayPayments;
use App\Support\WalletGuard;
use App\Support\Webhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The hosted payment page a customer is sent to (checkout_url). It shows the
 * Fonepay QR, checks the payment, and on success returns the customer to the
 * merchant's return_url.
 */
class CheckoutController extends Controller
{
    public function show(string $reference): View
    {
        if (str_starts_with($reference, 'lnk_')) {
            $link = PaymentLink::query()->with('business')->where('code', $reference)->firstOrFail();

            return view('pages.payment-link', ['link' => $link, 'available' => $link->isAvailable()]);
        }

        $tx = $this->find($reference);

        return view('pages.checkout', [
            'tx' => $tx,
            'walletError' => $this->walletError($tx),
            'business' => $tx->business,
            'paymentLink' => $tx->payment_link_id ? PaymentLink::query()->find($tx->payment_link_id) : null,
            'amount' => number_format($tx->amount / 100, 2),
        ]);
    }

    /**
     * GET /pay/{reference}/info — everything the embedded checkout needs to draw
     * itself, by reference alone. Public and cross-origin (no secret key).
     */
    public function info(string $reference): JsonResponse
    {
        $tx = $this->find($reference);
        $walletError = $this->walletError($tx);

        return response()->json([
            'id' => $tx->reference,
            'status' => $tx->status,
            'mode' => $tx->mode,
            'amount' => round($tx->amount / 100, 2),
            'currency' => 'NPR',
            'order_id' => $tx->order_id,
            'remarks' => $tx->remarks,
            'business_name' => $tx->business->name,
            'qr_text' => $tx->status === 'pending' && ! $walletError ? $tx->qr_text : null,
            'return_url' => $tx->status === 'paid' ? $tx->return_url : null,
            'error' => $walletError ? ['code' => $this->errorCode($walletError), 'message' => $walletError] : null,
        ]);
    }

    /** GET /pay/{reference}/status — polled by the checkout page and the SDK. */
    public function status(string $reference): JsonResponse
    {
        $tx = $this->find($reference);

        if ($tx->status === 'pending') {
            $pay = FonepayPayments::for($tx->business);
            if ($pay) {
                try {
                    $pay->check($reference);
                    $tx->refresh();
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return response()->json([
            'status' => $tx->status,
            'return_url' => $tx->status === 'paid' ? $tx->return_url : null,
        ]);
    }

    /**
     * POST /pay/{reference}/simulate — test mode only: mark the payment paid
     * without a real transfer. Returns JSON to the SDK (XHR) or redirects back
     * to the hosted page for a normal form submit.
     */
    public function simulate(Request $request, string $reference): RedirectResponse|JsonResponse
    {
        $tx = $this->find($reference);

        if ($tx->mode === 'test' && $tx->status === 'pending') {
            $tx->forceFill([
                'status' => 'paid',
                'fonepay_txn_id' => 'TEST-'.$tx->reference,
                'paid_at' => now(),
            ])->save();
            Webhook::send($tx->refresh());
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => $tx->status]);
        }

        return redirect()->route('checkout', $tx->reference);
    }

    /** The wallet message when an open QR may no longer be shown, otherwise null. Checked on the server. */
    private function walletError(Transaction $tx): ?string
    {
        if ($tx->status !== 'pending') {
            return null;
        }

        return WalletGuard::blocked($tx->business, (int) $tx->amount, (string) ($tx->mode ?? 'live'), $tx->id)?->getMessage();
    }

    private function errorCode(string $message): string
    {
        return match (true) {
            $message === WalletGuard::MESSAGE => 'wallet_insufficient',
            str_contains($message, 'plan limit') => 'plan_limit_reached',
            default => 'account_suspended',
        };
    }

    private function find(string $reference): Transaction
    {
        return Transaction::query()->where('reference', $reference)->firstOrFail();
    }
}
