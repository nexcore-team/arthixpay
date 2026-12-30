@extends('layouts.dashboard')

@section('title', 'Dashboard')
@section('lead', 'Your payments at a glance.')

@section('content')
@php
    $left = array_filter($setup, fn ($step) => ! $step[3]);
    $done = count($setup) - count($left);
    $change = $stats->change();
    $successRate = $stats->successRate();
    $firstName = preg_split('/\s+/', trim((string) auth()->user()->name))[0] ?? 'there';
    $sparkline = static function (array $values): string {
        $values = array_slice($values, -14);
        if ($values === []) return '0,28 100,28';
        $max = max(1, ...$values);
        $count = count($values);
        $points = [];
        foreach ($values as $index => $value) {
            $x = $count < 2 ? 50 : round($index / ($count - 1) * 100, 1);
            $y = round(30 - ((int) $value / $max) * 25, 1);
            $points[] = $x.','.$y;
        }
        return implode(' ', $points);
    };
    $grossSpark = $sparkline(array_column($stats->days, 'gross'));
    $paidSpark = $sparkline(array_column($stats->days, 'total'));
    $rangeOptions = ['today' => 'Today', '7d' => '7d', '30d' => '30d', '1y' => '1y'];
    $otherMode = $mode === 'live' ? 'test' : 'live';
@endphp

<div class="dashboard-overview">
    <section class="dashboard-mode-strip {{ $mode === 'test' ? 'is-test' : 'is-live' }}" aria-label="Dashboard data mode">
        <span class="dashboard-mode-icon"><x-icon name="shield" /></span>
        <div class="dashboard-mode-copy">
            <strong>{{ $mode === 'live' ? 'Live mode' : 'Test mode' }}</strong>
            <span>{{ $mode === 'live' ? 'Showing real payment activity created with live API keys.' : 'Showing simulated test payments. Test payments do not move money.' }}</span>
        </div>
        <a href="{{ route('dashboard', ['range' => $filters['range'], 'mode' => $otherMode, 'from' => $filters['from'], 'to' => $filters['to']]) }}">
            View {{ $otherMode === 'live' ? 'Live' : 'Test' }} data <x-icon name="arrow" />
        </a>
    </section>

    <section class="dashboard-welcome">
        <div>
            <h1>Good morning, {{ $firstName }}</h1>
            <p>{{ $business->name }} <span class="dashboard-live-pill"><i></i>{{ $business->verification === 'approved' ? 'Business verified' : 'Account overview' }}</span></p>
        </div>
        <div class="dashboard-welcome-actions">
            <div class="dashboard-date-filter" role="group" aria-label="Dashboard date range">
                @foreach ($rangeOptions as $key => $label)
                    <a href="{{ route('dashboard', ['range' => $key, 'mode' => $mode]) }}" @if ($filters['range'] === $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
                <details class="dashboard-custom">
                    <summary @if ($filters['range'] === 'custom') aria-current="true" @endif>Custom <x-icon name="arrow" /></summary>
                    <form method="get" action="{{ route('dashboard') }}">
                        <input type="hidden" name="range" value="custom">
                        <input type="hidden" name="mode" value="{{ $mode }}">
                        <label>From<input type="date" name="from" value="{{ $filters['from'] }}" max="{{ now()->setTimezone('Asia/Kathmandu')->format('Y-m-d') }}" required></label>
                        <label>To<input type="date" name="to" value="{{ $filters['to'] }}" max="{{ now()->setTimezone('Asia/Kathmandu')->format('Y-m-d') }}" required></label>
                        <button class="app-button is-main" type="submit">Apply dates</button>
                    </form>
                </details>
            </div>
            <a class="app-button dashboard-view-payments" href="{{ route('app.transactions', ['mode' => $mode, 'from' => $filters['from'], 'to' => $filters['to']]) }}">View payments <x-icon name="arrow" /></a>
        </div>
    </section>

    <section class="dashboard-metric-grid" aria-label="Payment performance">
        <article class="dashboard-metric-card">
            <div class="dashboard-metric-heading"><span>Gross volume</span><i><x-icon name="receipt" /></i></div>
            <strong>{{ \App\Support\Format::rupees($stats->gross, false) }}</strong>
            <small>{{ number_format($stats->attempted) }} payment attempts · {{ $periodLabel }}</small>
            <svg class="dashboard-sparkline" viewBox="0 0 100 32" preserveAspectRatio="none" role="img" aria-label="Gross volume trend"><polyline points="{{ $grossSpark }}" /></svg>
            @if ($change !== null)
                <span class="dashboard-metric-change {{ $change >= 0 ? 'is-up' : 'is-down' }}">{{ $change >= 0 ? '+' : '' }}{{ number_format($change, 1) }}% <em>vs previous period</em></span>
            @endif
        </article>

        <article class="dashboard-metric-card">
            <div class="dashboard-metric-heading"><span>Succeeded volume</span><i><x-icon name="wallet" /></i></div>
            <strong>{{ \App\Support\Format::rupees($stats->total, false) }}</strong>
            <small>{{ number_format($stats->paid) }} successful payments · {{ $periodLabel }}</small>
            <svg class="dashboard-sparkline is-success" viewBox="0 0 100 32" preserveAspectRatio="none" role="img" aria-label="Succeeded volume trend"><polyline points="{{ $paidSpark }}" /></svg>
            <span class="dashboard-metric-foot">Settled successfully</span>
        </article>

        <article class="dashboard-metric-card">
            <div class="dashboard-metric-heading"><span>Success rate</span><i><x-icon name="check" /></i></div>
            <strong>{{ $successRate === null ? '—' : number_format($successRate, 1).'%' }}</strong>
            <small>{{ number_format($stats->finished) }} completed or failed attempts</small>
            <span class="dashboard-metric-foot">{{ $successRate === null ? 'No completed payment attempts yet' : 'Paid ÷ paid, failed and expired' }}</span>
        </article>

        <article class="dashboard-metric-card">
            <div class="dashboard-metric-heading"><span>Payments</span><i><x-icon name="swap" /></i></div>
            <strong>{{ number_format($stats->attempted) }}</strong>
            <small>All statuses · {{ $periodLabel }}</small>
            <span class="dashboard-metric-foot">{{ number_format($stats->review) }} need review</span>
        </article>

        <article class="dashboard-metric-card">
            <div class="dashboard-metric-heading"><span>Platform fees</span><i><x-icon name="bank" /></i></div>
            <strong>{{ \App\Support\Format::rupees($stats->fees, false) }}</strong>
            <small>Actual plan fees charged from wallet</small>
            <span class="dashboard-metric-foot">Does not include separate bank/provider charges</span>
        </article>

        <article class="dashboard-metric-card">
            <div class="dashboard-metric-heading"><span>Active API keys</span><i><x-icon name="key" /></i></div>
            <strong>{{ number_format($apiKeyCount) }}</strong>
            <small>Live and test keys available to this project</small>
            <a class="dashboard-metric-link" href="{{ route('app.keys') }}">Manage credentials <x-icon name="arrow" /></a>
        </article>
    </section>

    <div class="dashboard-overview-grid">
        <section class="dashboard-panel dashboard-chart-panel" aria-labelledby="dashboard-chart-title">
            <header class="dashboard-panel-header">
                <div>
                    <h2 id="dashboard-chart-title">Payment volume</h2>
                    <p>Paid and failed payments · {{ $periodLabel }}</p>
                </div>
                <span class="dashboard-period-label">{{ $mode === 'live' ? 'Live' : 'Test' }} data</span>
            </header>
            <div class="dashboard-chart-body">
                <div class="dashboard-chart-legend" aria-hidden="true"><span><i></i>Paid volume</span><span class="is-failed"><i></i>Failed volume</span></div>
                @if ($stats->attempted > 0)
                    <div class="app-chart dashboard-chart" data-chart>
                        <div class="chart-grid" aria-hidden="true">
                            <span>{{ \App\Support\Format::rupees($stats->ceiling(), false) }}</span>
                            <span>{{ \App\Support\Format::rupees(intdiv($stats->ceiling(), 2), false) }}</span>
                            <span>Rs 0</span>
                        </div>
                        <ul class="chart-bars" data-bucket="{{ $bucket }}">
                            @foreach (array_values($stats->days) as $day)
                                @php
                                    $tip = $day['label'].': '.\App\Support\Format::rupees($day['total'], false).' paid, '.\App\Support\Format::rupees($day['failed'], false).' failed';
                                @endphp
                                <li tabindex="0" data-tip="{{ $tip }}" aria-label="{{ $tip }}">
                                    <i class="is-failed" style="height:{{ round($day['failed'] / $stats->ceiling() * 100, 2) }}%"></i>
                                    <i style="height:{{ round($day['total'] / $stats->ceiling() * 100, 2) }}%"></i>
                                    @if ($bucket === 'hour' ? $loop->iteration % 4 === 0 : ($bucket === 'day' ? $loop->iteration % 7 === 0 : true))
                                        <span aria-hidden="true">{{ $day['label'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <p class="chart-tip" data-chart-tip aria-hidden="true" hidden></p>
                    </div>
                @else
                    <div class="dashboard-chart-empty"><x-icon name="swap" /><b>No payment data for this period</b><span>Use a {{ $mode }} API key to create a payment and it will appear here.</span></div>
                @endif
            </div>
        </section>

        <aside class="dashboard-panel dashboard-setup-panel" aria-labelledby="dashboard-setup-title">
            <header class="dashboard-panel-header">
                <div>
                    <h2 id="dashboard-setup-title">{{ $done === count($setup) ? "You're all set" : 'Complete your setup' }}</h2>
                    <p>{{ $done }} of {{ count($setup) }} steps completed</p>
                </div>
                <strong class="dashboard-setup-count">{{ $done }}/{{ count($setup) }}</strong>
            </header>
            <div class="dashboard-setup-progress"><i style="width:{{ count($setup) ? round($done / count($setup) * 100) : 100 }}%"></i></div>
            <ul class="dashboard-setup-list">
                @foreach ($setup as $step)
                    <li class="{{ $step[3] ? 'is-done' : '' }}">
                        <a href="{{ route($step[2]) }}">
                            <i class="dashboard-step-check">@if ($step[3])<x-icon name="check" />@endif</i>
                            <span><b>{{ $step[0] }}</b><small>{{ $step[3] ? 'Completed' : $step[1] }}</small></span>
                            @if (! $step[3])<x-icon name="arrow" />@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>

    <section class="app-panel dashboard-recent-panel" aria-labelledby="recent-title">
        <header>
            <div><h2 id="recent-title">Recent transactions</h2><p>Your latest {{ $mode }} payment activity.</p></div>
            <a href="{{ route('app.transactions', ['mode' => $mode]) }}">See all payments <x-icon name="arrow" /></a>
        </header>
        @if (count($recent) > 0)
            @include('app.partials.payments', ['rows' => $recent])
        @else
            <div class="app-empty"><x-icon name="swap" /><h3>No transactions yet</h3><p>When a payment is created with a {{ $mode }} API key, it will appear here.</p><a class="app-button" href="{{ route('app.docs') }}">View integration docs</a></div>
        @endif
    </section>
</div>
@include('app.partials.receipt')
@endsection
