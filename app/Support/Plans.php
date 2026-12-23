<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * ARTHIXPAY subscription plans. Defaults live in config/arthixpay.php; anything an
 * admin edits in /admin/plans is stored in platform_settings and wins.
 * Plan ids never change, because businesses store them.
 */
class Plans
{
    private const KEY = 'plans';

    /** Cache key + lifetime for the admin's saved plan overrides (public pages read this on every hit). */
    private const CACHE_KEY = 'arthixpay.plans.overrides';
    private const CACHE_TTL = 300;

    /** @var array<string, array<string, mixed>>|null per-request copy of the saved overrides */
    private static ?array $saved = null;

    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        $defaults = config('arthixpay.plans', []);
        $saved = self::$saved ??= self::savedOverrides();

        return array_values(array_map(fn ($plan) => self::describe(array_merge($plan, $saved[$plan['id']] ?? [])), $defaults));
    }

    /**
     * Admin plan overrides from platform_settings, cached locally so public
     * pages (home, FAQ, docs) never wait on the remote database.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function savedOverrides(): array
    {
        try {
            $cached = Cache::get(self::CACHE_KEY);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (Throwable) {
            // treat a cache outage as a miss
        }

        try {
            // No Schema::hasTable() here: it adds an information_schema query
            // and is very slow on remote databases. The table ships in migrations.
            $row = DB::table('platform_settings')->where('key', self::KEY)->value('value');
            $saved = $row ? (json_decode($row, true) ?: []) : [];
        } catch (Throwable) {
            return []; // do not cache DB failures, so the next request retries
        }

        try {
            Cache::put(self::CACHE_KEY, $saved, self::CACHE_TTL);
        } catch (Throwable) {
            // caching is an optimisation only
        }

        return $saved;
    }

    /**
     * Writes the price and the line under it from the plan's real numbers, so the
     * pricing page, dashboards and FAQ always match what is actually charged.
     *
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    public static function describe(array $plan): array
    {
        $fee = round((float) ($plan['fee_percent'] ?? 0), 2);
        $monthly = (int) ($plan['monthly'] ?? 0);
        $limit = isset($plan['limit']) && $plan['limit'] !== null ? (int) $plan['limit'] : null;
        $feeText = self::percent($fee).'%';

        if ($monthly === 0 && $fee > 0) {
            $plan['price'] = $feeText;
            $plan['unit'] = 'for each successful payment';
        } elseif ($monthly === 0) {
            $plan['price'] = 'Free';
            $plan['unit'] = 'no monthly fee and no % fee';
        } else {
            $plan['price'] = 'Rs '.number_format($monthly);
            $plan['unit'] = 'per month, '.($fee > 0 ? 'plus '.$feeText.' of each payment' : 'no % fee')
                .($limit ? ', up to '.self::rupeesShort($limit) : ', no limit');
        }
        $plan['fee_percent'] = $fee;

        return $plan;
    }

    /** "0.6", "1", "1.25" */
    public static function percent(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /** Rupees in the way people in Nepal say them: Rs 5 lakh, Rs 1.5 crore, Rs 80,000. */
    public static function rupeesShort(int $rupees): string
    {
        if ($rupees >= 10000000) {
            return 'Rs '.self::percent($rupees / 10000000).' crore';
        }
        if ($rupees >= 100000) {
            return 'Rs '.self::percent($rupees / 100000).' lakh';
        }

        return 'Rs '.number_format($rupees);
    }

    /** One sentence on what ARTHIXPAY costs, from the current plans. */
    public static function costSentence(): string
    {
        $plans = self::all();
        $payg = collect($plans)->first(fn ($p) => (int) $p['monthly'] === 0 && $p['fee_percent'] > 0);
        $monthly = collect($plans)->filter(fn ($p) => (int) $p['monthly'] > 0)->sortBy('monthly')->first();

        $parts = ['Testing is free.'];
        if ($payg) {
            $parts[] = 'For live payments, pay '.self::percent($payg['fee_percent']).'% of each successful payment with no monthly fee'
                .($monthly ? ', or choose a monthly plan from Rs '.number_format($monthly['monthly']).($monthly['fee_percent'] > 0 ? '.' : ' with no percentage fee.') : '.');
        } elseif ($monthly) {
            $parts[] = 'Monthly plans start from Rs '.number_format($monthly['monthly']).'.';
        }
        if ($monthly && $monthly['limit']) {
            $parts[] = 'Each monthly plan has a limit on how much you can collect.';
        }
        $parts[] = 'Fees are taken from your ARTHIXPAY wallet. Payment providers and banks may have their own charges.';

        return implode(' ', $parts);
    }

    /** @return array<string, mixed>|null */
    public static function find(?string $id): ?array
    {
        return collect(self::all())->firstWhere('id', $id);
    }

    /** @return array<int, string> */
    public static function ids(): array
    {
        return array_column(config('arthixpay.plans', []), 'id');
    }

    /** @param array<string, array<string, mixed>> $overrides keyed by plan id */
    public static function save(array $overrides): void
    {
        DB::table('platform_settings')->updateOrInsert(
            ['key' => self::KEY],
            ['value' => json_encode($overrides, JSON_UNESCAPED_UNICODE), 'updated_at' => now(), 'created_at' => now()],
        );
        self::$saved = null;
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // cache will refresh after its TTL
        }
    }
}
