<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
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
        return $this->test($reference);
    }

    /** Hosted checkout with the mobile bank-app chooser and QR fallback. */
    public function test(string $reference): View
    {
        $tx = $this->find($reference);
        $minutes = (int) config('arthixpay.fonepay.qr_timeout_minutes', 10);

        return view('pages.checkout-banks', [
            'tx' => $tx,
            'walletError' => $this->walletError($tx),
            'business' => $tx->business,
            'amount' => number_format($tx->amount / 100, 2),
            'expiresAt' => optional($tx->created_at)->addMinutes($minutes),
            'apps' => config('arthixpay.bank_apps', []),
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
            'apps' => $tx->status === 'pending' && ! $walletError ? $this->apps() : [],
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

    /** @return array<int, array<string, string>> */
    private function apps(): array
    {
        return array_map(function (array $app): array {
            $logo = (string) ($app['logo'] ?? '');
            $logoExists = $logo !== '' && is_file(public_path('img/providers/'.$logo.'.webp'));

            return [
                'id' => (string) $app['id'],
                'name' => (string) $app['name'],
                'scheme' => (string) ($app['scheme'] ?? ''),
                'applink' => (string) ($app['applink'] ?? ''),
                'android' => (string) ($app['android'] ?? ''),
                'ios' => (string) ($app['ios'] ?? ''),
                'kind' => (string) $app['kind'],
                'logo' => $logoExists ? asset('img/providers/'.$logo.'.webp') : '',
            ];
        }, config('arthixpay.bank_apps', []));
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
