<?php

namespace App\Support;

use App\Models\Business;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Server-side wallet rule. No QR is generated or shown unless the merchant's
 * ARTHIXPAY wallet can cover it under their plan. This runs on the server for
 * every request (API, hosted checkout, embedded checkout, dashboard), so it
 * cannot be skipped from a browser or by calling the API directly.
 *
 *  - Every plan: the wallet balance must be above zero.
 *  - Plans with a % fee (Pay as you go): the balance must also cover the fee on
 *    this payment plus the fees on the merchant's other live QRs still open.
 *  - If the balance cannot be read, the QR is refused (fails safe).
 */
class WalletGuard
{
    public const MESSAGE = 'Please Refill Your ARTHIXPAY Wallet To Generate QR';

    /** Fee on one successful live payment under the business's plan, in paisa. */
    public static function feeFor(Business $business, int $amountPaisa): int
    {
        $percent = (float) (Plans::find($business->plan)['fee_percent'] ?? 0);

        return $percent > 0 ? (int) ceil($amountPaisa * $percent / 100) : 0;
    }

    /**
     * @param  int|null  $existingId  an already-created payment being shown again (not counted twice)
     *
     * @throws WalletBlocked
     */
    public static function assertCanGenerate(Business $business, int $amountPaisa, string $mode = 'live', ?int $existingId = null): void
    {
        // A suspended account never gets a QR.
        if ($business->fresh()?->isSuspended() ?? true) {
            throw new WalletBlocked('suspended', 'This store cannot accept payments through ARTHIXPAY right now.', 'account_suspended');
        }

        // The active plan, at its current price: renew a due monthly plan from the wallet first.
        try {
            PlanBilling::renewIfDue($business);
        } catch (WalletBlocked $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            throw new WalletBlocked('unavailable');
        }

        try {
            // Read the balance straight from the database, never from anything the client sent.
            $balance = DB::table('ledger_entries')->where('business_id', $business->id)->orderByDesc('id')->value('balance_after');
        } catch (Throwable $e) {
            report($e);
            throw new WalletBlocked('unavailable');
        }

        if ($balance === null || ! is_numeric($balance) || (int) $balance <= 0) {
            throw new WalletBlocked($balance === null ? 'empty' : 'zero');
        }

        try {
            $required = $mode === 'test' ? 0 : self::feeFor($business, $amountPaisa);
            if ($required > 0) {
                $timeout = (int) config('arthixpay.fonepay.qr_timeout_minutes', 10);
                $open = Transaction::query()
                    ->where('business_id', $business->id)
                    ->where('status', 'pending')
                    ->where(fn ($q) => $q->where('mode', 'live')->orWhereNull('mode'))
                    ->where('created_at', '>', now()->subMinutes($timeout))
                    ->when($existingId, fn ($q) => $q->where('id', '!=', $existingId))
                    ->pluck('amount');
                foreach ($open as $amount) {
                    $required += self::feeFor($business, (int) $amount);
                }
            }
        } catch (Throwable $e) {
            report($e);
            throw new WalletBlocked('unavailable');
        }

        if ((int) $balance < $required) {
            throw new WalletBlocked('insufficient');
        }

        try {
            PlanBilling::assertWithinLimit($business, $amountPaisa, $mode, $existingId);
        } catch (WalletBlocked $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            throw new WalletBlocked('unavailable');
        }
    }

    /** Why a QR may not be shown right now, or null when it may. Never throws. */
    public static function blocked(Business $business, int $amountPaisa, string $mode = 'live', ?int $existingId = null): ?WalletBlocked
    {
        try {
            self::assertCanGenerate($business, $amountPaisa, $mode, $existingId);

            return null;
        } catch (WalletBlocked $e) {
            return $e;
        } catch (Throwable $e) {
            report($e);

            return new WalletBlocked('unavailable');
        }
    }

    /** True when the business may generate or show a QR for this amount. Never throws. */
    public static function allows(Business $business, int $amountPaisa, string $mode = 'live', ?int $existingId = null): bool
    {
        return self::blocked($business, $amountPaisa, $mode, $existingId) === null;
    }

    /** Takes the plan fee for a successful live payment from the wallet, once. */
    public static function chargeFee(Transaction $tx): void
    {
        if ($tx->status !== 'paid' || $tx->mode === 'test' || $tx->fee_charged_at !== null) {
            return;
        }
        $business = $tx->business;
        $fee = self::feeFor($business, (int) $tx->amount);

        // Claim the payment first so a fee is never charged twice.
        $claimed = Transaction::query()->where('id', $tx->id)->whereNull('fee_charged_at')
            ->update(['fee' => $fee, 'fee_charged_at' => now()]);
        if (! $claimed || $fee <= 0) {
            return;
        }

        $percent = rtrim(rtrim(number_format((float) (Plans::find($business->plan)['fee_percent'] ?? 0), 2), '0'), '.');
        $business->post('fee', "{$percent}% fee on payment {$tx->reference}", -$fee);
    }

    /** The JSON error every API client gets when the wallet rule blocks a QR. */
    public static function errorBody(?WalletBlocked $e = null): array
    {
        return [
            'error' => [
                'type' => $e?->errorCode ?? 'wallet_insufficient',
                'code' => $e?->errorCode ?? 'wallet_insufficient',
                'message' => $e?->getMessage() ?: self::MESSAGE,
                'reason' => $e?->reason ?? 'insufficient',
            ],
            'message' => $e?->getMessage() ?: self::MESSAGE,
        ];
    }
}
