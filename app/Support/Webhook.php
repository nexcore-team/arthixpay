<?php

namespace App\Support;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tells a merchant's website that a payment finished, by POSTing a signed JSON
 * event to the webhook address they set under API Credentials.
 *
 * The body is signed with the business's webhook secret using HMAC-SHA256 and
 * sent in the `X-ARTHIXPAY-Signature` header as `sha256=<hex>`, so the receiver
 * can confirm the request really came from ARTHIXPAY.
 */
class Webhook
{
    public static function send(Transaction $tx): void
    {
        $business = $tx->business;
        if (! $business || ! $business->webhook_url || $tx->webhook_sent_at) {
            return;
        }

        $event = [
            'id' => 'evt_'.bin2hex(random_bytes(8)),
            'type' => 'payment.'.$tx->status,
            'created' => now()->toIso8601String(),
            'data' => [
                'id' => $tx->reference,
                'object' => 'payment',
                'mode' => $tx->mode,
                'status' => $tx->status,
                'amount' => round($tx->amount / 100, 2),
                'currency' => 'NPR',
                'order_id' => $tx->order_id,
                'remarks' => $tx->remarks,
                'fonepay_txn_id' => $tx->fonepay_txn_id,
                'paid_at' => optional($tx->paid_at)->toIso8601String(),
            ],
        ];

        $body = json_encode($event, JSON_UNESCAPED_SLASHES);
        $signature = 'sha256='.hash_hmac('sha256', $body, (string) $business->webhook_secret);

        try {
            Http::withHeaders([
                'Content-Type' => 'application/json',
                'X-ARTHIXPAY-Signature' => $signature,
                'User-Agent' => 'ARTHIXPAY-Webhook/1',
            ])->timeout(10)->withBody($body, 'application/json')->post($business->webhook_url);
        } catch (Throwable $e) {
            report($e); // Delivery is best-effort; the merchant can also poll the payment.
        }

        $tx->forceFill(['webhook_sent_at' => now()])->save();
    }
}
