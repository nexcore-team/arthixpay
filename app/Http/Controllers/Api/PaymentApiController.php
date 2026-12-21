<?php

namespace App\Http\Controllers\Api;

use App\Models\Business;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class PaymentApiController
{
    public function store(Request $request): JsonResponse
    {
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
            ]);
        } catch (ValidationException $e) {
            return response()->json(['error' => ['type' => 'invalid_request', 'message' => $e->validator->errors()->first(), 'fields' => $e->errors()]], 422);
        }

        if ($mode !== 'test') {
            return response()->json(['error' => [
                'type' => 'provider_not_configured',
                'message' => 'Live payments are disabled in this preview. Official merchant API integration is required before live processing.',
            ]], 503);
        }

        $idem = $request->header('Idempotency-Key');
        if ($idem) {
            $existing = $business->transactions()->where('idempotency_key', $idem)->first();
            if ($existing) {
                return response()->json($this->payment($existing), 200);
            }
        }

        $tx = $business->transactions()->create([
            'reference' => 'test_'.Str::lower(Str::random(18)),
            'order_id' => $data['order_id'],
            'remarks' => isset($data['remarks']) ? trim($data['remarks']) : null,
            'customer' => $data['customer'] ?? null,
            'channel' => 'test',
            'mode' => 'test',
            'amount' => (int) round(((float) $data['amount']) * 100),
            'status' => 'pending',
            'return_url' => $data['return_url'] ?? null,
            'idempotency_key' => $idem,
        ]);

        return response()->json($this->payment($tx), 201);
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        /** @var Business $business */
        $business = $request->attributes->get('business');
        $tx = $business->transactions()->where('reference', $reference)->first();
        if (! $tx) {
            return response()->json(['error' => ['type' => 'not_found', 'message' => 'No payment with that id.']], 404);
        }

        return response()->json($this->payment($tx));
    }

    private function payment(Transaction $tx): array
    {
        return [
            'id' => $tx->reference, 'object' => 'payment', 'mode' => $tx->mode, 'status' => $tx->status,
            'amount' => round($tx->amount / 100, 2), 'currency' => 'NPR', 'order_id' => $tx->order_id,
            'remarks' => $tx->remarks, 'customer' => $tx->customer, 'qr_text' => null,
            'checkout_url' => url('/pay/'.$tx->reference), 'return_url' => $tx->return_url,
            'paid_at' => optional($tx->paid_at)->toIso8601String(),
            'expires_at' => optional($tx->created_at)->addMinutes((int) config('nexpay.payment_expiry_minutes', 10))->toIso8601String(),
            'created_at' => optional($tx->created_at)->toIso8601String(),
        ];
    }
}
