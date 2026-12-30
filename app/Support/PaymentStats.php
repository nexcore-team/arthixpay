<?php

namespace App\Support;

use DateTimeInterface;

/**
 * Dashboard totals for one selected date range and API-key mode.
 * All money values are paisa. The query supplies the selected and previous
 * comparison ranges only, so yearly views do not scan the entire transaction table.
 */
class PaymentStats
{
    public int $today = 0;
    public int $month = 0;
    public int $total = 0;
    public int $gross = 0;
    public int $attempted = 0;
    public int $fees = 0;
    public int $before = 0;
    public int $paid = 0;
    public int $finished = 0;
    public int $review = 0;

    /**
     * @var array<string, array{label:string,total:int,count:int,failed:int,failures:int,gross:int,attempts:int}>
     */
    public array $days = [];

    /** @var array<string, int> */
    public array $channels = [];

    /**
     * @param iterable<object{amount:int,status:string,channel:string,created_at:DateTimeInterface,fee?:int|null,fee_charged_at?:DateTimeInterface|null}> $payments
     */
    public function __construct(
        iterable $payments,
        DateTimeInterface $rangeStart,
        DateTimeInterface $rangeEnd,
        DateTimeInterface $previousStart,
        DateTimeInterface $previousEnd,
        string $bucket = 'day',
    ) {
        $start = Format::local($rangeStart);
        $end = Format::local($rangeEnd);
        $previousFrom = Format::local($previousStart);
        $previousTo = Format::local($previousEnd);
        $now = Format::local(now());

        $this->initialiseBuckets($start, $end, $bucket);

        foreach ($payments as $payment) {
            $time = Format::local($payment->created_at);
            $amount = (int) $payment->amount;

            if ($time >= $start && $time < $end) {
                $key = $this->bucketKey($time, $bucket);
                if (isset($this->days[$key])) {
                    $this->days[$key]['gross'] += $amount;
                    $this->days[$key]['attempts']++;
                }

                $this->gross += $amount;
                $this->attempted++;

                if ($payment->status === 'review') {
                    $this->review++;
                }
                if (in_array($payment->status, ['paid', 'failed', 'expired'], true)) {
                    $this->finished++;
                }
                if ($payment->status === 'failed' && isset($this->days[$key])) {
                    $this->days[$key]['failed'] += $amount;
                    $this->days[$key]['failures']++;
                }

                if ($payment->status === 'paid') {
                    $this->total += $amount;
                    $this->paid++;
                    if (isset($this->days[$key])) {
                        $this->days[$key]['total'] += $amount;
                        $this->days[$key]['count']++;
                    }
                    $this->channels[$payment->channel] = ($this->channels[$payment->channel] ?? 0) + $amount;
                }

                // fee is ARTHIXPAY's real plan fee charged from the merchant wallet,
                // not an estimate of a bank/provider's separate fee.
                if (($payment->fee_charged_at ?? null) !== null) {
                    $this->fees += (int) ($payment->fee ?? 0);
                }
            } elseif ($time >= $previousFrom && $time < $previousTo && $payment->status === 'paid') {
                $this->before += $amount;
            }

            if ($payment->status === 'paid') {
                if ($time->format('Y-m-d') === $now->format('Y-m-d')) {
                    $this->today += $amount;
                }
                if ($time->format('Y-m') === $now->format('Y-m')) {
                    $this->month += $amount;
                }
            }
        }

        arsort($this->channels);
    }

    private function initialiseBuckets(\DateTimeImmutable $start, \DateTimeImmutable $end, string $bucket): void
    {
        if ($bucket === 'hour') {
            $cursor = $start->setTime((int) $start->format('G'), 0);
            while ($cursor < $end) {
                $key = $cursor->format('Y-m-d H');
                $this->days[$key] = $this->emptyBucket($cursor->format('g A'));
                $cursor = $cursor->modify('+1 hour');
            }
            return;
        }

        if ($bucket === 'month') {
            $cursor = $start->modify('first day of this month')->setTime(0, 0);
            while ($cursor < $end) {
                $key = $cursor->format('Y-m');
                $this->days[$key] = $this->emptyBucket($cursor->format('M Y'));
                $cursor = $cursor->modify('+1 month');
            }
            return;
        }

        $cursor = $start->setTime(0, 0);
        while ($cursor < $end) {
            $key = $cursor->format('Y-m-d');
            $this->days[$key] = $this->emptyBucket($cursor->format('j M'));
            $cursor = $cursor->modify('+1 day');
        }
    }

    /** @return array{label:string,total:int,count:int,failed:int,failures:int,gross:int,attempts:int} */
    private function emptyBucket(string $label): array
    {
        return ['label' => $label, 'total' => 0, 'count' => 0, 'failed' => 0, 'failures' => 0, 'gross' => 0, 'attempts' => 0];
    }

    private function bucketKey(\DateTimeImmutable $time, string $bucket): string
    {
        return match ($bucket) {
            'hour' => $time->format('Y-m-d H'),
            'month' => $time->format('Y-m'),
            default => $time->format('Y-m-d'),
        };
    }

    /** Change in succeeded volume against the immediately preceding equal-length period. */
    public function change(): ?float
    {
        return $this->before === 0 ? null : round(($this->total - $this->before) / $this->before * 100, 1);
    }

    public function successRate(): ?float
    {
        return $this->finished === 0 ? null : round($this->paid / $this->finished * 100, 1);
    }

    /** Chart ceiling for paid + failed volume. */
    public function ceiling(): int
    {
        $best = max(1, ...array_values(array_map(
            fn (array $bucket) => $bucket['total'] + $bucket['failed'],
            $this->days
        )));
        $step = 10 ** (strlen((string) $best) - 1);

        foreach ([1, 1.5, 2, 3, 4, 5, 6, 8, 10] as $times) {
            if ($step * $times >= $best) {
                return (int) ($step * $times);
            }
        }

        return $best;
    }
}
