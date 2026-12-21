@extends('layouts.dashboard')

@section('title', 'Dashboard')
@section('lead', 'Your payments at a glance.')

@section('content')
@php
    $top = $stats->ceiling();
    $left = array_filter($setup, fn ($step) => ! $step[3]);
    $change = $stats->change();
@endphp

@if ($left !== [])
    <section class="app-setup" aria-labelledby="setup-title">
        <div>
            <h2 id="setup-title">Get ready for live payments</h2>
            <p>{{ count($setup) - count($left) }} of {{ count($setup) }} steps done</p>
            <progress max="{{ count($setup) }}" value="{{ count($setup) - count($left) }}" aria-labelledby="setup-title"></progress>
        </div>
        <ul>
            @foreach ($setup as $step)
                <li class="{{ $step[3] ? 'is-done' : '' }}"><a href="{{ route($step[2]) }}"><i aria-hidden="true">@if ($step[3])<x-icon name="check" />@endif</i><span><b>{{ $step[0] }}</b>{{ $step[3] ? 'Done' : $step[1] }}</span></a></li>
            @endforeach
        </ul>
    </section>
@endif

<div class="app-hero">
    <section class="app-volume" aria-labelledby="volume-title">
        <header>
            <div>
                <h2 id="volume-title">Collected in the last 30 days</h2>
                <strong>{{ \App\Support\Format::rupees($stats->total, false) }}</strong>
            </div>
            @if ($change !== null)
                <p><b>{{ $change >= 0 ? '+' : '−' }}{{ abs($change) }}%</b> against the 30 days before</p>
            @endif
        </header>
        <p class="chart-key" aria-hidden="true"><span>Paid</span><span class="is-failed">Failed, not in the total</span></p>
        <div class="app-chart" data-chart>
            <div class="chart-grid" aria-hidden="true"><span>{{ \App\Support\Format::rupees($top, false) }}</span><span>{{ \App\Support\Format::rupees(intdiv($top, 2), false) }}</span><span>0</span></div>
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
    </section>

    <section class="app-card-art" aria-labelledby="balance-title">
        <svg viewBox="0 0 400 260" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
            <rect width="400" height="260" fill="#052B2A"/>
            <g transform="translate(212 30) scale(.31)"><path fill="#009F8B" d="M23 7.500H333C370 7.500 400 22.500 423 45.500L491 114.500C504 130.500 523 130.500 536 117.500L626 26.500C660-7.500 720 14.500 720 60.500V588.500C720 621.500 678 640.500 650 613.500L103 79.500C87 62.500 69 52.500 45 52.500H23A22.500 22.500 0 0 1 23 7.500Z"/><path fill="#08C559" transform="rotate(180 360 360)" opacity=".92" d="M23 7.500H333C370 7.500 400 22.500 423 45.500L491 114.500C504 130.500 523 130.500 536 117.500L626 26.500C660-7.500 720 14.500 720 60.500V588.500C720 621.500 678 640.500 650 613.500L103 79.500C87 62.500 69 52.500 45 52.500H23A22.500 22.500 0 0 1 23 7.500Z"/></g>
            <rect width="400" height="260" fill="url(#card-shade)"/>
            <defs><linearGradient id="card-shade" x2="1"><stop offset=".34" stop-color="#052B2A"/><stop offset=".5" stop-color="#052B2A" stop-opacity=".93"/><stop offset=".66" stop-color="#052B2A" stop-opacity=".66"/><stop offset=".82" stop-color="#052B2A" stop-opacity=".26"/><stop offset="1" stop-color="#052B2A" stop-opacity="0"/></linearGradient></defs>
        </svg>
        <h2 id="balance-title">Wallet balance</h2>
        <strong>{{ \App\Support\Format::rupees($balance) }}</strong>
        <p>{{ $business->name }}<span>{{ $business->code }}</span></p>
        <a href="{{ route('app.wallet') }}">Open wallet ledger<x-icon name="arrow" /></a>
    </section>
</div>

<dl class="app-strip">
    <div><dt>Today</dt><dd>{{ \App\Support\Format::rupees($stats->today, false) }}</dd></div>
    <div><dt>This month</dt><dd>{{ \App\Support\Format::rupees($stats->month, false) }}</dd></div>
    <div><dt>Successful payments, 30 days</dt><dd>{{ $stats->paid }} <small>{{ $stats->successRate() === null ? '' : $stats->successRate().'%' }}</small></dd></div>
    <div><dt>Need your review</dt><dd>{{ $stats->review }} @if ($stats->review > 0)<a href="{{ route('app.transactions', ['status' => 'review']) }}">Check</a>@endif</dd></div>
</dl>

<div class="app-split">
    <section class="app-panel" aria-labelledby="recent-title">
        <header><h2 id="recent-title">Latest payments</h2><a href="{{ route('app.transactions') }}">See all</a></header>
        @if (count($recent) > 0)
            @include('app.partials.payments', ['rows' => $recent])
        @else
            <div class="app-empty"><x-icon name="swap" /><h3>No payments yet</h3><p>Create a test payment with your API key and it shows up here.</p><a class="app-button" href="{{ route('app.docs') }}">See how</a></div>
        @endif
    </section>

    <section class="app-panel" aria-labelledby="channels-title">
        <header><h2 id="channels-title">How customers paid</h2><span>30 days</span></header>
        @if ($stats->channels !== [])
            <ul class="app-share">
                @foreach ($stats->channels as $channel => $sum)
                    <li>
                        @include('app.partials.channel', ['channel' => $channel])
                        <div><p><b>{{ \App\Support\Format::channel($channel, true) }}</b><span>{{ round($sum / $stats->total * 100) }}%</span></p><i><i style="width: {{ round($sum / $stats->total * 100, 1) }}%"></i></i><small>{{ \App\Support\Format::rupees($sum, false) }}</small></div>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="app-empty"><x-icon name="bank" /><h3>Nothing to show yet</h3><p>Connect a gateway so customers can pay you.</p><a class="app-button" href="{{ route('app.gateways') }}">Connect a gateway</a></div>
        @endif
    </section>
</div>
@include('app.partials.receipt')
@endsection
