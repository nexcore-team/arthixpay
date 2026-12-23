<?php

namespace App\Support;

use App\Models\Business;
use App\Models\Transaction;
use App\Models\WebhookAttempt;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tells a merchant's website that a payment finished, by POSTing a signed JSON
 * event to the webhook address they set under API Credentials.
 *
 * The body is signed with the business's webhook secret using HMAC-SHA256 and
 * sent in the `X-ARTHIXPAY-Signature` header as `sha256=<hex>`, so the receiver
 * can confirm the request really came from ARTHIXPAY.
 *
 * Delivery is retried automatically with exponential backoff (1, 2, 4, 8, 16 … minutes)
 * up to five attempts. Every attempt is recorded in `webhook_attempts`, and a
 * merchant can view + resend them from the dashboard. This mirrors the webhook
 * retry behaviour found on platforms such as apinepal.com.
 */
class Webhook
{
    public static function send(Transaction $tx): void
    {
        $business = $tx->business;
        if (! $business || ! $business->webhook_url) {
            return;
        }

        // If a webhook was already successfully delivered, do not resend.
        if ($tx->webhook_sent_at) {
            return;
        }

        $event = self::event($tx);
        $body = json_encode($event, JSON_UNESCAPED_SLASHES);
        $signature = 'sha256='.hash_hmac('sha256', $body, (string) $business->webhook_secret);

        $attempt = WebhookAttempt::create([
            'transaction_id' => $tx->id,
            'business_id' => $business->id,
            'url' => $business->webhook_url,
            'event_id' => $event['id'],
            'status' => 'pending',
            'attempt' => 0, // counted after each delivery is made
            'max_attempts' => 5,
            'next_attempt_at' => now(),
        ]);

        $ok = self::deliverRaw($business, $body, $signature, $attempt);

        if ($ok) {
            $tx->forceFill(['webhook_sent_at' => now()])->save();
            // Piggyback due retries onto this request so retries happen even without
            // a background worker (important on ephemeral platforms such as Vercel).
            try {
                self::retryDue();
            } catch (Throwable $e) {
                report($e); // a retry must never break the payment response
            }
        }

        return;
    }

    /** Build the webhook event payload. */
    private static function event(Transaction $tx): array
    {
        return [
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
    }

    /**
     * Deliver every due, retriable webhook attempt. Returns the number of
     * attempts that were (re)tried. Safe to run on every webhook send.
     */
    public static function retryDue(int $limit = 3): int
    {
        $count = 0;

        WebhookAttempt::query()
            ->due()
            ->retriable()
            ->orderBy('next_attempt_at')
            ->limit($limit) // keep the payment flow fast; the command + resend handle the rest
            ->get()
            ->each(function (WebhookAttempt $attempt) use (&$count) {
                $business = $attempt->business;
                $tx = $attempt->transaction;

                // Skip if already delivered or the business has no webhook URL.
                if (! $business || ! $business->webhook_url || $tx?->webhook_sent_at) {
                    $attempt->status = 'failed';
                    $attempt->error = $attempt->error ?? 'cancelled';
                    $attempt->save();
                    return;
                }

                $event = self::eventForAttempt($attempt, $tx);
                $body = json_encode($event, JSON_UNESCAPED_SLASHES);
                $signature = 'sha256='.hash_hmac('sha256', $body, (string) $business->webhook_secret);

                $ok = self::deliverRaw($business, $body, $signature, $attempt);

                if ($ok) {
                    $tx?->forceFill(['webhook_sent_at' => now()])->save();
                }

                $count++;
            });

        return $count;
    }

    /** Rebuild the event payload for a stored attempt (uses its transaction). */
    private static function eventForAttempt(WebhookAttempt $attempt, ?Transaction $tx): array
    {
        if ($tx) {
            return self::event($tx);
        }

        return [
            'id' => $attempt->event_id,
            'type' => 'payment.retry',
            'created' => now()->toIso8601String(),
            'data' => [],
        ];
    }

    /** Low-level delivery used by retries. Returns true on 2xx. */
    private static function deliverRaw(Business $business, string $body, string $signature, WebhookAttempt $attempt): bool
    {
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'X-ARTHIXPAY-Signature' => $signature,
                'User-Agent' => 'ARTHIXPAY-Webhook/1',
            ])->timeout(10)->withBody($body, 'application/json')->post($business->webhook_url);

            $attempt->http_status = $response->status();
            $ok = $response->successful();
        } catch (Throwable $e) {
            report($e);
            $attempt->http_status = null;
            $attempt->error = $e->getMessage();
            $ok = false;
        }

        // `attempt` counts deliveries made so far (this one included).
        $attempt->attempt = (int) $attempt->attempt + 1;

        if ($ok) {
            $attempt->status = 'sent';
            $attempt->sent_at = now();
            $attempt->error = null;
            $attempt->next_attempt_at = null;
        } elseif ($attempt->attempt < (int) $attempt->max_attempts) {
            $attempt->error = $attempt->error ?? 'HTTP '.$attempt->http_status;
            $attempt->status = 'pending';
            // Wait before the *next* attempt number (2 → 60s, 3 → 120s, …).
            $attempt->next_attempt_at = now()->addSeconds(WebhookAttempt::backoffSeconds($attempt->attempt + 1));
        } else {
            $attempt->error = $attempt->error ?? 'HTTP '.$attempt->http_status;
            $attempt->status = 'failed';
            $attempt->next_attempt_at = null;
        }

        $attempt->save();

        return $ok;
    }

    /**
     * Manually resend a specific attempt (dashboard "resend webhook" button).
     * Returns true when the merchant acknowledged it.
     */
    public static function resend(WebhookAttempt $attempt): bool
    {
        $business = $attempt->business;
        $tx = $attempt->transaction;

        if (! $business || ! $business->webhook_url || $tx?->webhook_sent_at) {
            return false;
        }

        $event = self::eventForAttempt($attempt, $tx);
        $body = json_encode($event, JSON_UNESCAPED_SLASHES);
        $signature = 'sha256='.hash_hmac('sha256', $body, (string) $business->webhook_secret);

        $ok = self::deliverRaw($business, $body, $signature, $attempt);

        if ($ok) {
            $tx?->forceFill(['webhook_sent_at' => now()])->save();
        }

        return $ok;
    }
}
