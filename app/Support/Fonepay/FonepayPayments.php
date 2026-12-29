<?php

namespace App\Support\Fonepay;

use App\Models\Business;
use App\Models\GatewayConnection;
use App\Models\Transaction;
use App\Support\WalletGuard;
use App\Support\Webhook;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Creates Fonepay dynamic QRs for a business's orders and settles them into the
 * transactions table once the portal confirms the payment. Amounts are held in
 * paisa in the database and sent to Fonepay in rupees.
 */
class FonepayPayments
{
    private int $timeoutMin;

    public function __construct(private Business $business, private FonepayPortal $portal, private ?GatewayConnection $gateway = null)
    {
        $this->timeoutMin = (int) config('arthixpay.fonepay.qr_timeout_minutes', 10);
    }

    /** Build the service from a business's connected, verified Fonepay gateway, or null. */
    public static function for(Business $business): ?self
    {
        $gateway = $business->gateways()
            ->whereIn('channel', ['fonepay', 'dynamic_qr'])
            ->where('enabled', true)
            ->where('status', 'verified')
            ->orderByRaw("channel = 'dynamic_qr' desc")
            ->first();

        if (! $gateway instanceof GatewayConnection) {
            return null;
        }

        $credentials = $gateway->credentials ?? [];
        FonepayState::restore($gateway, FonepayConnector::storageDir($business->id, $gateway->channel));
        $portal = new FonepayPortal(
            (string) ($credentials['fonebiz_username'] ?? ''),
            (string) ($credentials['fonebiz_password'] ?? ''),
            (string) ($credentials['merchant_id'] ?? ''),
            FonepayConnector::storageDir($business->id, $gateway->channel),
        );

        return new self($business, $portal, $gateway);
    }

    /**
     * Create a QR for an order. Reuses a still-valid pending QR for the same
     * order and amount so a refresh does not make a second QR.
     *
     * @return array{reference:string,qr:string,amount:int}
     */
    /**
     * @param  array<string,mixed>  $attributes  extra columns to store (mode, return_url, idempotency_key, remarks)
     * @return array{reference:string,qr:string,amount:int}
     */
    public function start(string $orderId, int $amountPaisa, ?string $customer = null, array $attributes = []): array
    {
        try {
            return $this->startQr($orderId, $amountPaisa, $customer, $attributes);
        } finally {
            $this->saveState();
        }
    }

    /** Save the Fonepay sign-in to the database if it changed during this request. */
    private function saveState(): void
    {
        if ($this->gateway) {
            FonepayState::persist($this->gateway, FonepayConnector::storageDir($this->business->id, $this->gateway->channel));
        }
    }

    /** @return array{reference:string,qr:string,amount:int} */
    private function startQr(string $orderId, int $amountPaisa, ?string $customer, array $attributes): array
    {
        if ($amountPaisa < 100) {
            throw new InvalidArgumentException('Amount must be at least Rs 1.');
        }

        // Server-side wallet rule: no QR unless the ARTHIXPAY wallet covers it. Throws WalletBlocked.
        WalletGuard::assertCanGenerate($this->business, $amountPaisa, (string) ($attributes['mode'] ?? 'live'));

        $remarks = isset($attributes['remarks']) && $attributes['remarks'] !== '' ? (string) $attributes['remarks'] : null;

        $existing = $this->business->transactions()
            ->where('channel', 'fonepay')
            ->where('order_id', $orderId)
            ->where('amount', $amountPaisa)
            ->where(fn ($q) => $remarks === null ? $q->whereNull('remarks') : $q->where('remarks', $remarks))
            ->where('status', 'pending')
            ->where('created_at', '>', now()->subMinutes($this->timeoutMin))
            ->latest('id')
            ->first();

        if ($existing && $existing->qr_text) {
            return ['reference' => $existing->reference, 'qr' => $existing->qr_text, 'amount' => $amountPaisa];
        }

        $reference = 'ORD'.now()->format('ymdHis').strtoupper(bin2hex(random_bytes(2)));
        $qr = $this->portal->createDynamicQr(round($amountPaisa / 100, 2), $reference, $remarks);

        // Keep the merchant name Fonepay puts in the QR, so admins see who the gateway belongs to.
        if ($this->gateway) {
            $who = FonepayPortal::emvMerchant((string) $qr['qr']);
            $this->gateway->rememberMerchant($who['name'], $who['city']);
            if ($this->gateway->isDirty()) {
                $this->gateway->save();
            }
        }

        $this->business->transactions()->create(array_merge([
            'reference' => $reference,
            'order_id' => $orderId,
            'customer' => $customer,
            'channel' => 'fonepay',
            'amount' => $amountPaisa,
            'status' => 'pending',
            'qr_text' => $qr['qr'],
        ], array_filter($attributes, fn ($v) => $v !== null)));

        return ['reference' => $reference, 'qr' => $qr['qr'], 'amount' => $amountPaisa];
    }

    /**
     * Check one payment. Safe to call repeatedly; it asks Fonepay at most once
     * every 4 seconds per order.
     *
     * @return array{status:string,order_id?:string,fonepay_txn_id?:string,warning?:string}
     */
    public function check(string $reference): array
    {
        try {
            return $this->checkPayment($reference);
        } finally {
            $this->saveState();
        }
    }

    /** @return array{status:string,order_id?:string,fonepay_txn_id?:string,warning?:string} */
    private function checkPayment(string $reference): array
    {
        $tx = $this->business->transactions()->where('reference', $reference)->first();
        if (! $tx) {
            return ['status' => 'not_found'];
        }
        if ($tx->status !== 'pending') {
            return ['status' => $tx->status, 'order_id' => $tx->order_id, 'fonepay_txn_id' => (string) $tx->fonepay_txn_id];
        }

        $expired = $tx->created_at->lt(now()->subMinutes($this->timeoutMin));

        if (! $expired && $tx->last_check_at && $tx->last_check_at->gt(now()->subSeconds(4))) {
            return ['status' => 'pending', 'order_id' => $tx->order_id];
        }
        $tx->forceFill(['last_check_at' => now()])->save();

        $used = $tx->remarks
            ? $this->business->transactions()->whereNotNull('fonepay_txn_id')->where('created_at', '>', now()->subDays(3))->pluck('fonepay_txn_id')->all()
            : [];
        $match = $this->portal->verifyPayment($reference, round($tx->amount / 100, 2), $tx->created_at->format('Y-m-d'), $tx->remarks, $used);

        if ($match) {
            // Mark paid only if this Fonepay transaction has not already settled another order.
            try {
                $updated = DB::transaction(function () use ($tx, $match) {
                    return $this->business->transactions()
                        ->where('id', $tx->id)
                        ->where('status', 'pending')
                        ->update([
                            'status' => 'paid',
                            'fonepay_txn_id' => (string) $match['transactionId'],
                            'fonepay_ref' => $match['referenceNumber'] ?? null,
                            'paid_at' => now(),
                        ]);
                });
            } catch (\Illuminate\Database\QueryException $e) {
                // Duplicate fonepay_txn_id: this payment already settled another order.
                return ['status' => 'pending', 'order_id' => $tx->order_id, 'warning' => 'transaction already used'];
            }

            if ($updated) {
                $tx->refresh();
                try {
                    WalletGuard::chargeFee($tx);
                } catch (\Throwable $e) {
                    report($e);
                }
                Webhook::send($tx);

                return ['status' => 'paid', 'order_id' => $tx->order_id, 'fonepay_txn_id' => (string) $match['transactionId']];
            }
        }

        if ($expired) {
            $this->business->transactions()->where('id', $tx->id)->where('status', 'pending')->update(['status' => 'expired']);

            return ['status' => 'expired', 'order_id' => $tx->order_id];
        }

        return ['status' => 'pending', 'order_id' => $tx->order_id];
    }

    /** Keep the Fonepay sign-in and merchant ids ready, so the next QR is instant. */
    public function warm(): void
    {
        try {
            $this->portal->warm();
        } finally {
            $this->saveState();
        }
    }

    /**
     * Safety net for a cron job: re-check pending payments from the last day,
     * so an order still settles if the customer closed the page after paying.
     *
     * @return array<int,string> references that became paid
     */
    public function sweep(): array
    {
        $refs = $this->business->transactions()
            ->where('channel', 'fonepay')
            ->where('status', 'pending')
            ->where('created_at', '>', now()->subDay())
            ->pluck('reference');

        $paid = [];
        foreach ($refs as $ref) {
            if (($this->check($ref)['status'] ?? null) === 'paid') {
                $paid[] = $ref;
            }
        }

        return $paid;
    }
}
