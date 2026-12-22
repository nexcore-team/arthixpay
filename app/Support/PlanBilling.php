<?php

namespace App\Support;

use App\Models\Business;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

/**
 * Monthly plans, always at the plan's CURRENT price and limit (as set in /admin/plans).
 *
 *  - A monthly plan is paid from the wallet once a month. When it is due, the next
 *    QR request renews it automatically if the wallet covers the price; otherwise
 *    QRs stop with the refill message.
 *  - A plan's monthly limit counts live payments this calendar month. A QR that
 *    would go past it is refused.
 */
class PlanBilling
{
    /** Charge a due monthly plan from the wallet. Throws WalletBlocked if it cannot be paid. */
    public static function renewIfDue(Business $business): void
    {
        $plan = Plans::find($business->plan);
        if (! $plan || (int) $plan['monthly'] <= 0) {
            return;
        }
        if ($business->plan_renews_at !== null && $business->plan_renews_at->isFuture()) {
            return;
        }

        DB::transaction(function () use ($business, $plan) {
            /** @var Business $fresh */
            $fresh = Business::query()->lockForUpdate()->findOrFail($business->id);
            if ($fresh->plan_renews_at !== null && $fresh->plan_renews_at->isFuture()) {
                return; // another request renewed it a moment ago
            }

            $price = (int) $plan['monthly'] * 100;
            if ($fresh->balance() < $price) {
                throw new WalletBlocked('plan_unpaid');
            }

            $fresh->ledger()->create([
                'type' => 'plan',
                'description' => $plan['name'].' plan, '.now()->format('j M Y').' to '.now()->addMonth()->format('j M Y'),
                'amount' => -$price,
                'balance_after' => $fresh->balance() - $price,
                'status' => 'completed',
                'method' => 'wallet',
            ]);
            $fresh->forceFill(['plan_renews_at' => now()->addMonth()])->save();
        });

        $business->refresh();
        $business->forgetBalance();
    }

    /** Refuse a live QR that would take this month's payments past the plan limit. */
    public static function assertWithinLimit(Business $business, int $amountPaisa, string $mode, ?int $existingId = null): void
    {
        if ($mode === 'test') {
            return;
        }
        $plan = Plans::find($business->plan);
        $limit = isset($plan['limit']) && $plan['limit'] !== null ? (int) $plan['limit'] * 100 : null;
        if (! $limit) {
            return;
        }

        $live = fn ($q) => $q->where('mode', 'live')->orWhereNull('mode');
        $paid = (int) Transaction::query()->where('business_id', $business->id)->where('status', 'paid')
            ->where($live)->where('created_at', '>=', now()->startOfMonth())->sum('amount');
        $open = (int) Transaction::query()->where('business_id', $business->id)->where('status', 'pending')
            ->where($live)->where('created_at', '>', now()->subMinutes((int) config('arthixpay.fonepay.qr_timeout_minutes', 10)))
            ->when($existingId, fn ($q) => $q->where('id', '!=', $existingId))->sum('amount');

        if ($paid + $open + $amountPaisa > $limit) {
            throw new WalletBlocked(
                'plan_limit',
                'This store has reached its '.$plan['name'].' plan limit of '.Plans::rupeesShort((int) $plan['limit']).' this month. Please upgrade the ARTHIXPAY plan to generate QR.',
                'plan_limit_reached',
            );
        }
    }

    /** Start (or restart) a plan. $charge takes the first month from the wallet now. */
    public static function start(Business $business, array $plan, bool $charge): bool
    {
        $monthly = (int) $plan['monthly'];
        $charged = false;
        if ($monthly > 0 && $charge) {
            $business->post('plan', $plan['name'].' plan, '.now()->format('j M Y').' to '.now()->addMonth()->format('j M Y'), -$monthly * 100);
            $charged = true;
        }
        $business->forceFill([
            'plan' => $plan['id'],
            'requested_plan' => null,
            'plan_renews_at' => $monthly > 0 ? now()->addMonth() : null,
        ])->save();

        return $charged;
    }
}
