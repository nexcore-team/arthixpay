<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\Transaction;
use App\Support\Csv;
use App\Support\Format;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends DashboardController
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->dates($request);

        return view('app.transactions', [
            'payments' => $this->search($request)->latest('created_at')->latest('id')->paginate(20)->withQueryString(),
            'channels' => config('arthixpay.channels'),
            'filters' => [
                'q' => (string) $request->string('q'),
                'status' => (string) $request->string('status'),
                'channel' => (string) $request->string('channel'),
                'mode' => in_array((string) $request->string('mode'), ['live', 'test'], true) ? (string) $request->string('mode') : '',
                'from' => $from?->format('Y-m-d') ?? '',
                'to' => $to?->format('Y-m-d') ?? '',
            ],
            'today' => Format::local(now())->format('Y-m-d'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = (function () use ($request) {
            foreach ($this->search($request)->lazyByIdDesc() as $payment) {
                yield [
                    $payment->reference, $payment->order_id, $payment->customer, $payment->channel,
                    number_format($payment->amount / 100, 2, '.', ''), $payment->status,
                    Format::date($payment->created_at, 'Y-m-d H:i:s'),
                ];
            }
        })();

        return Csv::download('transactions.csv', ['Payment', 'Order', 'Customer', 'Channel', 'Amount (NPR)', 'Status', 'Time (Nepal)'], $rows);
    }

    /**
     * The first and last day, as Nepal dates. Anything that is not a real date is ignored.
     *
     * @return array{?DateTimeImmutable, ?DateTimeImmutable}
     */
    private function dates(Request $request): array
    {
        $days = array_map(function (string $name) use ($request): ?DateTimeImmutable {
            $text = (string) $request->string($name);
            $day = DateTimeImmutable::createFromFormat('!Y-m-d', $text, new DateTimeZone('Asia/Kathmandu'));

            return $day !== false && $day->format('Y-m-d') === $text ? $day : null;
        }, ['from', 'to']);

        return $days[0] !== null && $days[1] !== null && $days[0] > $days[1] ? array_reverse($days) : $days;
    }

    private function search(Request $request): HasMany
    {
        [$from, $to] = $this->dates($request);
        $stored = fn (DateTimeImmutable $time) => $time->setTimezone(new DateTimeZone(config('app.timezone')))->format('Y-m-d H:i:s');
        $text = trim((string) $request->string('q'));
        $status = (string) $request->string('status');
        $channel = (string) $request->string('channel');
        $mode = (string) $request->string('mode');
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($text, 0, 100)).'%';

        return $this->business($request)->transactions()
            ->when($text !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw("reference like ? escape '!'", [$like])
                ->orWhereRaw("order_id like ? escape '!'", [$like])
                ->orWhereRaw("customer like ? escape '!'", [$like])))
            ->when($from, fn ($query) => $query->where('created_at', '>=', $stored($from)))
            ->when($to, fn ($query) => $query->where('created_at', '<', $stored($to->modify('+1 day'))))
            ->when(in_array($status, Transaction::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when(array_key_exists($channel, config('arthixpay.channels')), fn ($query) => $query->where('channel', $channel))
            ->when(in_array($mode, ['live', 'test'], true), fn ($query) => $query->where('mode', $mode));
    }
}
