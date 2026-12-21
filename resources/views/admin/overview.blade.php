@extends('layouts.admin')

@section('title', 'Overview')
@section('lead', 'Your clients, their gateways and payments across ARTHIXPAY.')

@section('content')
<dl class="app-strip adm-strip">
    <div><dt>Clients (businesses)</dt><dd>{{ $stats['clients'] }} @if ($stats['clients_7d'] > 0)<small>+{{ $stats['clients_7d'] }} this week</small>@endif</dd></div>
    <div><dt>User accounts</dt><dd>{{ $stats['users'] }}</dd></div>
    <div><dt>Fonepay connected</dt><dd>{{ $stats['connected'] }} <small>of {{ $stats['clients'] }}</small></dd></div>
    <div><dt>Verified businesses</dt><dd>{{ $stats['verified'] }}</dd></div>
</dl>

<dl class="app-strip adm-strip">
    <div><dt>Paid volume, all time</dt><dd>{{ \App\Support\Format::rupees($stats['paid_volume'], false) }}</dd></div>
    <div><dt>Paid, last 30 days</dt><dd>{{ \App\Support\Format::rupees($stats['paid_30d'], false) }}</dd></div>
    <div><dt>Paid today</dt><dd>{{ \App\Support\Format::rupees($stats['paid_today'], false) }}</dd></div>
    <div><dt>Successful payments</dt><dd>{{ $stats['paid_count'] }} <small>{{ $stats['live_keys'] }} live · {{ $stats['test_keys'] }} test keys</small></dd></div>
</dl>

<section class="app-panel adm-attention" aria-labelledby="att-title">
    <header>
        <h2 id="att-title">Needs attention</h2>
        <a href="{{ route('admin.approvals') }}">Open the queue</a>
    </header>
    <ul class="adm-tally">
        <li class="{{ $stats['review'] > 0 ? 'is-hot' : '' }}"><b>{{ $stats['review'] }}</b> business {{ \Illuminate\Support\Str::plural('verification', $stats['review']) }} to review</li>
        <li class="{{ $stats['plan_requests'] > 0 ? 'is-hot' : '' }}"><b>{{ $stats['plan_requests'] }}</b> plan change {{ \Illuminate\Support\Str::plural('request', $stats['plan_requests']) }}</li>
        <li class="{{ $stats['gateway_failed'] > 0 ? 'is-warn' : '' }}"><b>{{ $stats['gateway_failed'] }}</b> Fonepay {{ \Illuminate\Support\Str::plural('login', $stats['gateway_failed']) }} failing</li>
    </ul>

    @if ($reviews->isEmpty() && $planRequests->isEmpty() && $failedGateways->isEmpty())
        <div class="app-empty"><x-icon name="check" /><h3>All clear</h3><p>No business is waiting for you right now.</p></div>
    @else
        <ul class="adm-list">
            @foreach ($reviews as $b) @include('admin.partials.review-card', ['b' => $b]) @endforeach
            @foreach ($planRequests as $b) @include('admin.partials.plan-card', ['b' => $b]) @endforeach
            @foreach ($failedGateways as $g)
                <li class="adm-item">
                    <div>
                        <a class="adm-name" href="{{ route('admin.client', $g->business) }}">{{ $g->business?->name }}</a>
                        <small>Fonepay login failing{{ $g->verify_note ? ': '.$g->verify_note : '' }} · {{ $g->updated_at?->diffForHumans() }}</small>
                    </div>
                    <a class="app-button" href="{{ route('admin.client', $g->business) }}">View client</a>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<div class="app-split is-even">
    <section class="app-panel" aria-labelledby="plans-title">
        <header><h2 id="plans-title">Clients by plan</h2><a href="{{ route('admin.plans') }}">Edit plans</a></header>
        <ul class="adm-bars">
            @php $max = max(1, (int) $planCounts->max()); @endphp
            @foreach ($plans as $p)
                @php $n = (int) ($planCounts[$p['id']] ?? 0); @endphp
                <li><a href="{{ route('admin.clients', ['plan' => $p['id']]) }}">{{ $p['name'] }}</a><span class="adm-bar"><i style="width: {{ round($n / $max * 100) }}%"></i></span><b>{{ $n }}</b></li>
            @endforeach
        </ul>
    </section>
    <section class="app-panel" aria-labelledby="st-title">
        <header><h2 id="st-title">Payments by status</h2><span>all clients</span></header>
        <ul class="adm-counts is-tight">
            <li><b>{{ $statusCounts->sum() }}</b><span>Created</span></li>
            <li class="is-good"><b>{{ $statusCounts['paid'] ?? 0 }}</b><span>Completed</span></li>
            <li class="is-wait"><b>{{ $statusCounts['pending'] ?? 0 }}</b><span>Pending</span></li>
            <li class="is-bad"><b>{{ $statusCounts['failed'] ?? 0 }}</b><span>Failed</span></li>
            <li><b>{{ $statusCounts['expired'] ?? 0 }}</b><span>Expired</span></li>
            <li class="is-wait"><b>{{ $statusCounts['review'] ?? 0 }}</b><span>In review</span></li>
        </ul>
    </section>
</div>

<section class="app-panel" aria-labelledby="new-title">
    <header><h2 id="new-title">Newest clients</h2><a href="{{ route('admin.clients') }}">See all clients</a></header>
    @if ($newest->isEmpty())
        <div class="app-empty"><x-icon name="store" /><h3>No clients yet</h3><p>Businesses show up here as soon as someone signs up.</p></div>
    @else
        <table class="app-table">
            <thead><tr><th>Business</th><th class="m-hide">Owner</th><th class="m-hide">Joined</th><th>Verification</th></tr></thead>
            <tbody>
            @foreach ($newest as $b)
                <tr>
                    <td><a class="adm-name" href="{{ route('admin.client', $b) }}">{{ $b->name }}</a><small class="m-only">{{ $b->members->first()?->email }}</small></td>
                    <td class="m-hide">{{ $b->members->first()?->email }}</td>
                    <td class="m-hide">{{ \App\Support\Format::date($b->created_at, 'j M Y') }}</td>
                    <td>@include('admin.partials.verification', ['value' => $b->verification])</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</section>
@endsection
