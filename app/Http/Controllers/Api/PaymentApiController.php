<?php

namespace App\Http\Controllers\Api;

use App\Models\Business;
use App\Models\Transaction;
use App\Support\Fonepay\FonepayPayments;
use App\Support\WalletBlocked;
use App\Support\WalletGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Public payments API. Another website creates a payment with its ARTHIXPAY API
 * key, sends the customer to the returned checkout_url (or shows the QR on its
 * own page), and is told the result by webhook and by polling this endpoint.
 */
class PaymentApiController
{
    /** POST /api/v1/payments */
    public function store(Request $request): JsonResponse
    {
        $started = hrtime(true);
        /** @var Business $business */
        $business = $request->attributes->get('business');
        $mode = (string) $request->attributes->get('api_mode', 'live');

        try {
            $data = $request->validate([
                'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
                'currency' => ['nullable', Rule::in(['NPR'])],
                'order_id' => ['required', 'string', 'max:64'],
                'remarks' => Transaction::REMARKS_RULE,
                'customer' => ['nullable', 'string', 'max:120'],
                'return_url' => ['nullable', 'url:https', 'max:255'],
            ], [
                'remarks.regex' => 'remarks can contain only letters and numbers, with no spaces or symbols.',
                'remarks.max' => 'remarks can be at most 25 characters.',
            ]);
        } catch (ValidationException $e) {
            return $this->invalid($e);
        }

        // Wallet rule, checked on the server before anything else. Applies to every request, replays included.
        try {
            WalletGuard::assertCanGenerate($business, (int) round($data['amount'] * 100), $mode);
        } catch (WalletBlocked $e) {
            return response()->json(WalletGuard::errorBody($e), 402);
        }

        // Idempotency: the same key returns the same payment instead of a new one.
        $idem = $request->header('Idempotency-Key');
        if ($idem) {
            $existing = $business->transactions()->where('idempotency_key', $idem)->first();
            if ($existing) {
                return response()->json($this->payment($existing), 200);
            }
        }

        $pay = FonepayPayments::for($business);
        if (! $pay) {
            return response()->json(['error' => [
                'type' => 'gateway_not_connected',
                'message' => 'This account has not connected Fonepay yet.',
            ]], 422);
        }

        try {
            $result = $pay->start($data['order_id'], (int) round($data['amount'] * 100), $data['customer'] ?? null, [
                'mode' => $mode,
                'return_url' => $data['return_url'] ?? null,
                'idempotency_key' => $idem,
                'remarks' => isset($data['remarks']) ? trim($data['remarks']) : null,
            ]);
        } catch (WalletBlocked $e) {
            return response()->json(WalletGuard::errorBody($e), 402);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['error' => [
                'type' => 'gateway_error',
                // Do not expose upstream response bodies, internal URLs, or provider details.
                'message' => 'Could not start the payment. Please retry shortly or contact support.',
            ]], 422);
        }

        $tx = $business->transactions()->where('reference', $result['reference'])->first();

        $ms = (int) round((hrtime(true) - $started) / 1e6);

        return response()->json($this->payment($tx), 201)
            ->header('Server-Timing', "qr;dur={$ms}")
            ->header('X-ARTHIXPAY-Time-Ms', (string) $ms);
    }

    /** GET /api/v1/payments/{reference} */
    public function show(Request $request, string $reference): JsonResponse
    {
        /** @var Business $business */
        $business = $request->attributes->get('business');

        $tx = $business->transactions()->where('reference', $reference)->first();
        if (! $tx) {
            return response()->json(['error' => ['type' => 'not_found', 'message' => 'No payment with that id.']], 404);
        }

        // Refresh a pending payment against Fonepay before answering.
        if ($tx->status === 'pending') {
            $pay = FonepayPayments::for($business);
            if ($pay) {
                try {
                    $pay->check($reference);
                    $tx->refresh();
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }

        return response()->json($this->payment($tx));
    }

    /** @return array<string, mixed> */
    private function payment(Transaction $tx): array
    {
        $minutes = (int) config('arthixpay.fonepay.qr_timeout_minutes', 10);

        return [
            'id' => $tx->reference,
            'object' => 'payment',
            'mode' => $tx->mode,
            'status' => $tx->status,
            'amount' => round($tx->amount / 100, 2),
            'currency' => 'NPR',
            'order_id' => $tx->order_id,
            'remarks' => $tx->remarks,
            'customer' => $tx->customer,
            'qr_text' => $tx->qr_text,
            'checkout_url' => url('/pay/'.$tx->reference),
            'return_url' => $tx->return_url,
            'fonepay_txn_id' => $tx->fonepay_txn_id,
            'paid_at' => optional($tx->paid_at)->toIso8601String(),
            'expires_at' => optional($tx->created_at)->addMinutes($minutes)->toIso8601String(),
            'created_at' => optional($tx->created_at)->toIso8601String(),
        ];
    }

    private function invalid(ValidationException $e): JsonResponse
    {
        return response()->json([
            'error' => [
                'type' => 'invalid_request',
                'message' => $e->validator->errors()->first(),
                'fields' => $e->errors(),
            ],
        ], 422);
    }
}
