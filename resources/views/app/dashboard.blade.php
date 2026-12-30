@extends('layouts.dashboard')

@section('title', 'Dashboard')
@section('lead', 'Your payments at a glance.')

@section('content')
@php
    $top = $stats->ceiling();
    $left = array_filter($setup, fn ($step) => ! $step[3]);
    $done = count($setup) - count($left);
    $change = $stats->change();
    $firstName = explode(' ', trim((string) auth()->user()->name))[0] ?: 'there';
    $successRate = $stats->successRate();
@endphp

<div class="dashboard-overview">
    <section class="dashboard-welcome">
        <div>
            <h2>Good morning, {{ $firstName }}</h2>
            <p>{{ $business->name }} <span class="dashboard-live-pill"><i></i>{{ $business->verification === 'approved' ? 'Business verified' : 'Account overview' }}</span></p>
        </div>
        <span class="dashboard-period"><x-icon name="calendar" /> Last 30 days</span>
    </section>

    <section class="dashboard-metric-grid dashboard-metric-grid-main" aria-label="Payment performance">
        <article class="dashboard-metric-card">
            <div class="dashboard-metric-heading"><span>Gross volume</span><i><x-icon name="activity" /></i></div>
            <strong>{{ \App\Support\Format::rupees($stats->gross, false) }}</strong>
            <small>Payment attempts · Last 30 days</small>
            @if ($change !== null)
                <span class="dashboard-metric-change {{ $change >= 0 ? 'is-up' : 'is-down' }}">{{ $change >= 0 ? '+' : '' }}{{ number_format($change, 1) }}% <em>vs previous 30 days</em></span>
            @endif
        </article>
        <article class="dashboard-metric-card">
            <div class="dashboard-metric-heading"><span>Succeeded volume</span><i><x-icon name="wallet" /></i></div>
            <strong>{{ \App\Support\Format::rupees($stats->total, false) }}</strong>
            <small>Successfully settled payments</small>
            <span class="dashboard-metric-foot">{{ number_format($stats->paid) }} successful payments</span>
        </article>
        <article class="dashboard-metric-card">
            <div class="dashboard-metric-heading"><span>Success rate</span><i><x-icon name="percent" /></i></div>
            <strong>{{ number_format($successRate ?? 0, 1) }}<small class="dashboard-unit">%</small></strong>
            <small>{{ $stats->finished }} completed or failed attempts</small>
            <span class="dashboard-metric-foot">Last 30 days</span>
        </article>
    </section>

    <section class="dashboard-metric-grid dashboard-metric-grid-small" aria-label="Account summary">
        <article class="dashboard-compact-metric">
            <div><i><x-icon name="credit-card" /></i><span>Payments</span></div>
            <strong>{{ number_format($stats->attempted) }}</strong>
            <small>{{ number_format($stats->paid) }} succeeded · Last 30 days</small>
        </article>
        <article class="dashboard-compact-metric">
            <div><i><x-icon name="clock" /></i><span>Needs review</span></div>
            <strong>{{ number_format($stats->review) }}</strong>
            <small>Payments requiring attention</small>
            @if ($stats->review > 0)
                <a href="{{ route('app.transactions', ['status' => 'review']) }}">Review payments <x-icon name="arrow" /></a>
            @endif
        </article>
        <article class="dashboard-compact-metric">
            <div><i><x-icon name="key" /></i><span>API keys</span></div>
            <strong>{{ number_format($apiKeyCount) }}</strong>
            <small>Keys created for your business</small>
            <a href="{{ route('app.keys') }}">Manage keys <x-icon name="arrow" /></a>
        </article>
    </section>

    <div class="dashboard-overview-grid">
        <section class="dashboard-panel dashboard-chart-panel" aria-labelledby="dashboard-chart-title">
            <header class="dashboard-panel-header">
                <div>
                    <h2 id="dashboard-chart-title">Your overview</h2>
                    <p>Payment volume across ARTHIXPAY, last 30 days</p>
                </div>
                @if ($change !== null)
                    <span class="dashboard-growth {{ $change >= 0 ? 'is-up' : 'is-down' }}">{{ $change >= 0 ? '+' : '' }}{{ number_format($change, 1) }}% <small>vs previous period</small></span>
                @endif
            </header>
            <div class="dashboard-chart-body">
                <div class="dashboard-chart-legend" aria-hidden="true"><span><i></i>Paid volume</span><span class="is-failed"><i></i>Failed attempts</span></div>
                <div class="app-chart dashboard-chart" data-chart>
                    <div class="chart-grid" aria-hidden="true">
                        <span>{{ \App\Support\Format::rupees($top, false) }}</span>
                        <span>{{ \App\Support\Format::rupees(intdiv($top, 2), false) }}</span>
                        <span>Rs 0</span>
                    </div>
                    <ul class="chart-bars">
                        @foreach (array_values($stats->days) as $i => $day)
                            @php
                                $tip = $day['label'].': '.\App\Support\Format::rupees($day['total'], false).' paid ('.$day['count'].')';
                                $tip .= $day['failures'] > 0 ? ', '.\App\Support\Format::rupees($day['failed'], false).' failed ('.$day['failures'].')' : '';
                            @endphp
                            <li tabindex="0" data-tip="{{ $tip }}" aria-label="{{ $tip }}">
                                @if ($day['failures'] > 0)
                                    <i class="is-failed" style="height: {{ round($day['failed'] / $top * 100, 2) }}%"></i>
                                @endif
                                <i style="height: {{ round($day['total'] / $top * 100, 2) }}%"></i>
                                @if (($i + 1) % 7 === 2)
                                    <span aria-hidden="true">{{ $day['label'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <p class="chart-tip" data-chart-tip aria-hidden="true" hidden></p>
                </div>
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

    <div class="dashboard-bottom-grid">
        <section class="app-panel" aria-labelledby="recent-title">
            <header><h2 id="recent-title">Latest payments</h2><a href="{{ route('app.transactions') }}">See all</a></header>
            @if (count($recent) > 0)
                @include('app.partials.payments', ['rows' => $recent])
            @else
                <div class="app-empty"><x-icon name="swap" /><h3>No payments yet</h3><p>Create a test payment with your API key and it shows up here.</p><a class="app-button" href="{{ route('app.docs') }}">See how</a></div>
            @endif
        </section>

        <section class="app-panel" aria-labelledby="channels-title">
            <header><h2 id="channels-title">How customers paid</h2><span>Last 30 days</span></header>
            @if ($stats->channels !== [])
                <ul class="app-share">
                    @foreach ($stats->channels as $channel => $sum)
                        <li>
                            @include('app.partials.channel', ['channel' => $channel])
                            <div><p><b>{{ \App\Support\Format::channel($channel, true) }}</b><span>{{ $stats->total > 0 ? round($sum / $stats->total * 100) : 0 }}%</span></p><i><i style="width: {{ $stats->total > 0 ? round($sum / $stats->total * 100, 1) : 0 }}%"></i></i><small>{{ \App\Support\Format::rupees($sum, false) }}</small></div>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="app-empty"><x-icon name="bank" /><h3>Nothing to show yet</h3><p>Connect a gateway so customers can pay you.</p><a class="app-button" href="{{ route('app.gateways') }}">Connect a gateway</a></div>
            @endif
        </section>
    </div>
</div>
@include('app.partials.receipt')
@endsection
