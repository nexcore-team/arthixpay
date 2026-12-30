<?php

namespace App\Support;

use DateTimeInterface;

/** Totals for the dashboard, worked out from the last 60 days of payments. Amounts are in paisa. */
class PaymentStats
{
    public const DAYS = 30;

    public int $today = 0;

    public int $month = 0;

    public int $total = 0;

    public int $gross = 0;

    public int $attempted = 0;

    public int $before = 0;

    public int $paid = 0;

    public int $finished = 0;

    public int $review = 0;

    /** @var array<string, array{label: string, total: int, count: int, failed: int, failures: int}> */
    public array $days = [];

    /** @var array<string, int> */
    public array $channels = [];

    /** @param iterable<object{amount: int, status: string, channel: string, created_at: DateTimeInterface}> $payments */
    public function __construct(iterable $payments, DateTimeInterface $now)
    {
        $now = Format::local($now);

        for ($i = self::DAYS - 1; $i >= 0; $i--) {
            $day = $now->modify("-{$i} days");
            $this->days[$day->format('Y-m-d')] = ['label' => $day->format('j M'), 'total' => 0, 'count' => 0, 'failed' => 0, 'failures' => 0];
        }

        $previous = $now->modify('-'.(self::DAYS * 2 - 1).' days')->format('Y-m-d');

        foreach ($payments as $payment) {
            $time = Format::local($payment->created_at);
            $day = $time->format('Y-m-d');
            $recent = isset($this->days[$day]);

            if ($recent) {
                $this->gross += $payment->amount;
                $this->attempted++;
            }

            if ($payment->status === 'review') {
                $this->review++;
            }

            if ($recent && in_array($payment->status, ['paid', 'failed', 'expired'], true)) {
                $this->finished++;
            }

            if ($recent && $payment->status === 'failed') {
                $this->days[$day]['failed'] += $payment->amount;
                $this->days[$day]['failures']++;
            }

            if ($payment->status !== 'paid') {
                continue;
            }

            if ($time->format('Y-m') === $now->format('Y-m')) {
                $this->month += $payment->amount;
            }

            if ($recent) {
                $this->days[$day]['total'] += $payment->amount;
                $this->days[$day]['count']++;
                $this->channels[$payment->channel] = ($this->channels[$payment->channel] ?? 0) + $payment->amount;
                $this->total += $payment->amount;
                $this->paid++;
            } elseif ($day >= $previous) {
                $this->before += $payment->amount;
            }
        }

        $this->today = $this->days[$now->format('Y-m-d')]['total'];
        arsort($this->channels);
    }

    /** Change against the 30 days before, in percent. Null when there is nothing to compare with. */
    public function change(): ?float
    {
        return $this->before === 0 ? null : round(($this->total - $this->before) / $this->before * 100, 1);
    }

    public function successRate(): ?float
    {
        return $this->finished === 0 ? null : round($this->paid / $this->finished * 100, 1);
    }

    /** A round number at or above the tallest bar (paid and failed together), for the top of the chart. */
    public function ceiling(): int
    {
        $best = max(1, ...array_values(array_map(fn (array $day) => $day['total'] + $day['failed'], $this->days)));
        $step = 10 ** (strlen((string) $best) - 1);

        foreach ([1, 1.5, 2, 3, 4, 5, 6, 8, 10] as $times) {
            if ($step * $times >= $best) {
                return (int) ($step * $times);
            }
        }

        return $best;
    }
}
