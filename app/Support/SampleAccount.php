<?php

namespace App\Support;

use DateTimeImmutable;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Invented records that fill one account, for presentations and screenshots.
 * Added only by "php artisan dashboard:sample". Real accounts start empty.
 */
class SampleAccount
{
    /** @var array<string, mixed> */
    public array $business;

    /** @var list<array<string, mixed>> */
    public array $transactions = [];

    /** @var list<array<string, mixed>> */
    public array $ledger = [];

    /** @var list<array<string, mixed>> */
    public array $keys;

    /** @var list<array<string, mixed>> */
    public array $gateways;

    /** @var list<array<string, mixed>> */
    public array $members;

    /** @var list<array<string, mixed>> */
    public array $invitations;

    private Randomizer $random;

    public function __construct(DateTimeImmutable $now)
    {
        $this->random = new Randomizer(new Mt19937(1042));
        $now = Format::local($now);
        $monthStart = $now->modify('first day of this month')->setTime(0, 5);

        $this->business = [
            'name' => 'Himal Threads',
            'description' => 'Handmade wool shawls, sweaters and caps from Lalitpur, sold online and in our shop in Jawalakhel.',
            'plan' => 'growth',
            'webhook_url' => 'https://himalthreads.example/arthixpay/webhook',
            'verification' => 'approved',
            'legal_name' => 'Himal Threads Pvt. Ltd.',
            'business_type' => 'Private limited company',
            'registration_number' => '214586/79/080',
            'pan_number' => '609812347',
            'address' => 'Jawalakhel, Lalitpur',
            'phone' => '01-5550142',
            'submitted_at' => $now->modify('-52 days'),
        ];

        $paidByDay = $this->addTransactions($now);
        $this->addLedger($now, $monthStart, $paidByDay);

        $this->keys = [
            ['name' => 'Online store', 'mode' => 'live', 'last_four' => 'q7Xd', 'last_used_at' => $now->modify('-4 minutes'), 'created_at' => $now->modify('-44 days')],
            ['name' => 'Mobile app', 'mode' => 'live', 'last_four' => '2mRb', 'last_used_at' => $now->modify('-2 hours'), 'created_at' => $now->modify('-19 days')],
            ['name' => 'Staging server', 'mode' => 'test', 'last_four' => 'Lk90', 'last_used_at' => $now->modify('-1 day'), 'created_at' => $now->modify('-51 days')],
        ];
        $this->gateways = []; // Preview data must not imply a real provider connection.
        $this->members = [
            ['name' => 'Prakash Gurung', 'email' => 'prakash@himalthreads.example', 'role' => 'admin', 'created_at' => $now->modify('-40 days')],
            ['name' => 'Nisha Maharjan', 'email' => 'nisha@himalthreads.example', 'role' => 'developer', 'created_at' => $now->modify('-38 days')],
            ['name' => 'Rabin Shakya', 'email' => 'rabin@himalthreads.example', 'role' => 'viewer', 'created_at' => $now->modify('-12 days')],
        ];
        $this->invitations = [
            ['email' => 'accounts@himalthreads.example', 'role' => 'viewer', 'expires_at' => $now->modify('+5 days')],
        ];
    }

    /** @return array<string, int> Paid total for each day, in paisa. */
    private function addTransactions(DateTimeImmutable $now): array
    {
        $people = ['Aarati Shrestha', 'Bikash Tamang', 'Sunita Karki', 'Dipesh Adhikari', 'Manisha Rai', 'Rohan Basnet', 'Kabita Thapa', 'Suman Lama', 'Pooja Poudel', 'Anil Bhandari', 'Srijana Limbu', 'Nabin Khadka', 'Rekha Joshi', 'Sagar Magar', 'Asmita Dahal', 'Kiran Neupane'];
        $prices = [850, 1250, 1499, 1800, 2499, 2950, 3200, 4499, 5600, 7800, 12500];
        $weights = [2, 4, 4, 4, 5, 4, 4, 4, 3, 2, 1];
        $pool = [];
        foreach ($prices as $i => $price) {
            array_push($pool, ...array_fill(0, $weights[$i], $price));
        }

        $order = 4120;
        $paidByDay = [];

        for ($back = 59; $back >= 0; $back--) {
            $day = $now->modify("-{$back} days");
            $count = $this->random->getInt(4, 7) + (int) ((59 - $back) / 18) + (in_array($day->format('N'), ['5', '6'], true) ? 2 : 0);
            $times = [];

            for ($i = 0; $i < $count; $i++) {
                $times[] = $day->setTime($this->random->getInt(8, 21), $this->random->getInt(0, 59), $this->random->getInt(0, 59));
            }

            if ($back === 0) {
                array_push($times, $now->modify('-27 minutes'), $now->modify('-4 minutes'));
            }

            sort($times);

            foreach ($times as $time) {
                if ($time >= $now) {
                    continue;
                }

                $order++;
                $roll = $this->random->getInt(1, 100);
                $fresh = $now->getTimestamp() - $time->getTimestamp() < 900;
                $status = match (true) {
                    $fresh => 'pending',
                    $back === 1 && $time === $times[2] => 'review',
                    $roll <= 91 => 'paid',
                    $roll <= 95 => 'failed',
                    $roll <= 98 => 'expired',
                    default => $back < 9 ? 'review' : 'paid',
                };
                $channelRoll = $this->random->getInt(1, 100);
                $amount = $pool[$this->random->getInt(0, count($pool) - 1)] * 100;

                $this->transactions[] = [
                    'reference' => 'pay_'.$this->random->getBytesFromString('abcdefghjkmnpqrstuvwxyz23456789', 14),
                    'order_id' => 'HT-'.$order,
                    'customer' => $people[$this->random->getInt(0, count($people) - 1)],
                    'channel' => $channelRoll <= 54 ? 'fonepay' : ($channelRoll <= 82 ? 'dynamic_qr' : 'bank'),
                    'amount' => $amount,
                    'status' => $status,
                    'created_at' => $time,
                ];

                if ($status === 'paid') {
                    $paidByDay[$day->format('Y-m-d')] = ($paidByDay[$day->format('Y-m-d')] ?? 0) + $amount;
                }
            }
        }

        return $paidByDay;
    }

    /**
     * Pay as you go (0.6% a day) until the start of this month, then the Growth plan.
     *
     * @param  array<string, int>  $paidByDay
     */
    private function addLedger(DateTimeImmutable $now, DateTimeImmutable $monthStart, array $paidByDay): void
    {
        $lines = [[$now->modify('-59 days')->setTime(7, 40), 'top_up', 'Added to your wallet', 1000000, 'completed', 'bank']];

        foreach ($paidByDay as $day => $paid) {
            $close = (new DateTimeImmutable($day, $now->getTimezone()))->setTime(23, 55);
            if ($close < $monthStart) {
                $lines[] = [$close, 'fee', '0.6% of payments on '.$close->format('j M'), -(int) round($paid * 0.006)];
            }
        }

        $lines[] = [$monthStart->modify('-2 days')->setTime(10, 45), 'top_up', 'The transfer did not arrive', 500000, 'failed', 'bank'];
        $lines[] = [$monthStart->modify('-2 days')->setTime(11, 20), 'top_up', 'Added to your wallet', 500000, 'completed', 'fonepay'];
        $lines[] = [$now->modify('-50 minutes'), 'top_up', 'Waiting for your transfer', 300000, 'pending', 'bank'];
        $lines[] = [$monthStart, 'plan', 'Growth plan for '.$monthStart->format('F Y'), -299900];
        usort($lines, fn (array $a, array $b) => $a[0] <=> $b[0]);
        $balance = 0;

        foreach ($lines as $line) {
            [$time, $type, $description, $amount] = $line;
            $status = $line[4] ?? 'completed';
            $balance += $status === 'completed' ? $amount : 0;
            $this->ledger[] = ['type' => $type, 'description' => $description, 'amount' => $amount, 'balance_after' => $balance, 'status' => $status, 'method' => $line[5] ?? 'wallet', 'created_at' => $time];
        }
    }
}
