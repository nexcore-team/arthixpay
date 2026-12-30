<?php

namespace App\Http\Controllers\Dashboard;

use App\Support\Format;
use App\Support\PaymentStats;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OverviewController extends DashboardController
{
    public function index(Request $request): View
    {
        $business = $this->business($request);
        $timezone = new DateTimeZone('Asia/Kathmandu');
        $today = Format::local(now())->setTime(0, 0);
        $range = (string) $request->query('range', '30d');
        $mode = (string) $request->query('mode', 'live');

        if (! in_array($mode, ['live', 'test'], true)) {
            $mode = 'live';
        }

        $parseDay = static function (?string $value) use ($timezone): ?DateTimeImmutable {
            if (! $value) {
                return null;
            }

            $day = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone);

            return $day !== false && $day->format('Y-m-d') === $value ? $day : null;
        };

        $from = null;
        $to = null;
        if ($range === 'custom') {
            $from = $parseDay((string) $request->query('from', ''));
            $to = $parseDay((string) $request->query('to', ''));
            if ($from === null || $to === null) {
                $range = '30d';
            } else {
                if ($from > $to) {
                    [$from, $to] = [$to, $from];
                }
                if ($to > $today) {
                    $to = $today;
                }
                // A future-only date range becomes the latest valid day.
                if ($from > $to) {
                    $from = $to;
                }
                // Keep custom dashboard queries bounded to one year.
                if ($from < $to->modify('-365 days')) {
                    $from = $to->modify('-365 days');
                }
            }
        }

        if ($range !== 'custom') {
            $from = match ($range) {
                'today' => $today,
                '7d' => $today->modify('-6 days'),
                '1y' => $today->modify('-364 days'),
                default => $today->modify('-29 days'),
            };
            $to = $today;
            $range = in_array($range, ['today', '7d', '30d', '1y'], true) ? $range : '30d';
        }

        $toExclusive = $to->modify('+1 day');
        $periodDays = max(1, (int) $from->diff($toExclusive)->days);
        $previousFrom = $from->modify('-'.$periodDays.' days');
        $bucket = $range === 'today' ? 'hour' : (($range === '1y' || $periodDays > 60) ? 'month' : 'day');
        $storageTime = static fn (DateTimeImmutable $time): string => $time
            ->setTimezone(new DateTimeZone(config('app.timezone')))
            ->format('Y-m-d H:i:s');

        $stats = new PaymentStats(
            $business->transactions()
                ->where('mode', $mode)
                ->where('created_at', '>=', $storageTime($previousFrom))
                ->where('created_at', '<', $storageTime($toExclusive))
                ->select(['id', 'amount', 'status', 'channel', 'mode', 'created_at', 'fee', 'fee_charged_at'])
                ->lazyById(),
            $from,
            $toExclusive,
            $previousFrom,
            $from,
            $bucket,
        );

        $filters = [
            'range' => $range,
            'mode' => $mode,
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
        ];

        return view('app.dashboard', [
            'stats' => $stats,
            'recent' => $business->transactions()
                ->where('mode', $mode)
                ->latest('created_at')->latest('id')->limit(6)->get(),
            'balance' => $business->balance(), // Business::balance() reads the latest real ledger balance_after.
            'apiKeyCount' => $business->apiKeys()->count(),
            'notificationCount' => $business->transactions()->where('status', 'review')->count(),
            'mode' => $mode,
            'bucket' => $bucket,
            'filters' => $filters,
            'periodLabel' => $range === 'today'
                ? 'Today'
                : ($range === 'custom'
                    ? $from->format('j M Y').' – '.$to->format('j M Y')
                    : match ($range) {
                        '7d' => 'Last 7 days',
                        '1y' => 'Last 1 year',
                        default => 'Last 30 days',
                    }),
            'setup' => [
                ['Verify your business', 'Needed before you can take live payments', 'app.verification', $business->verification === 'approved'],
                ['Connect a payment gateway', 'Choose how your customers pay', 'app.gateways', $business->gateways()->where('enabled', true)->exists()],
                ['Create an API key', 'Your server uses it to create payments', 'app.keys', $business->apiKeys()->exists()],
                ['Add your webhook address', 'We send payment results to it', 'app.keys', $business->webhook_url !== null],
            ],
        ]);
    }

    public function docs(): View
    {
        return view('app.docs');
    }

    public function services(): View
    {
        return view('app.services', [
            'channels' => config('arthixpay.channels'),
            'tools' => config('arthixpay.tools'),
        ]);
    }
}
