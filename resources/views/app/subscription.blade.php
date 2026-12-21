@extends('layouts.dashboard')

@section('title', 'Subscription and Fees')
@section('lead', 'Your plan, what you have used and what you have paid.')

@section('content')
@php
    $now = array_values(array_filter($plans, fn ($plan) => $plan['id'] === $business->plan))[0] ?? $plans[0];
    $limit = $now['limit'] ? $now['limit'] * 100 : null;
    $used = $limit ? min(100, round($collected / $limit * 100, 1)) : null;
    $may = $me->mayManage('subscription');
@endphp
<section class="app-plan" aria-labelledby="plan-title">
    @include('app.partials.rosette')
    <div>
        <h2 id="plan-title">Your plan</h2>
        <strong>{{ $now['name'] }}</strong>
        <p>{{ $now['price'] }} {{ $now['unit'] }}</p>
        @if ((int) $now['monthly'] > 0 && $business->plan_renews_at)
            <p>Renews on {{ \App\Support\Format::date($business->plan_renews_at, 'j M Y') }}. Rs {{ number_format($now['monthly']) }} is taken from your wallet then. Keep enough in it, or QRs stop until you refill.</p>
        @endif
    </div>
    <div>
        <h2>Collected this month</h2>
        <strong>{{ \App\Support\Format::rupees($collected, false) }}</strong>
        @if ($limit)
            <i class="app-meter" role="img" aria-label="{{ $used }}% of your limit used"><i style="width: {{ max($used, 1) }}%"></i></i>
            <p>{{ $used }}% of your {{ \App\Support\Format::rupees($limit, false) }} limit. {{ \App\Support\Format::rupees(max(0, $limit - $collected), false) }} left.</p>
        @else
            <p>No monthly limit on this plan.</p>
        @endif
    </div>
</section>

<section aria-labelledby="plans-title">
    <h2 class="app-heading" id="plans-title">Plans</h2>
    <ul class="app-plans">
        @foreach ($plans as $plan)
            <li class="{{ $plan['id'] === $now['id'] ? 'is-current' : '' }}">
                <h3>{{ $plan['name'] }}</h3>
                <strong>{{ $plan['price'] }}</strong>
                <p>{{ $plan['unit'] }}</p>
                <ul>
                    @foreach ($plan['features'] as $feature)
                        <li><x-icon name="check" />{{ $feature }}</li>
                    @endforeach
                </ul>
                @if ($plan['id'] === $now['id'])
                    <span class="app-button is-still">Your plan</span>
                @elseif ($plan['id'] === $business->requested_plan)
                    <span class="app-button is-still">Change requested</span>
                @elseif ($may)
                    <form method="post" action="{{ route('app.subscription.update') }}" data-confirm="Ask to change to {{ $plan['name'] }}? Your plan stays the same until we confirm it." data-confirm-button="Ask to change">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="plan" value="{{ $plan['id'] }}">
                        <button class="app-button" type="submit">Change to {{ $plan['name'] }}</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
</section>

<section class="app-panel" aria-labelledby="charges-title">
    <header><h2 id="charges-title">Latest charges</h2><a href="{{ route('app.wallet') }}">Open wallet ledger</a></header>
    @if (count($charges) > 0)
        <table class="app-table">
            <thead><tr><th>Charge</th><th class="m-hide">Date</th><th class="is-number">Amount</th></tr></thead>
            <tbody>
                @foreach ($charges as $charge)
                    <tr><td><b>{{ $charge->description }}</b><small class="m-only">{{ \App\Support\Format::date($charge->created_at) }}</small></td><td class="m-hide">{{ \App\Support\Format::date($charge->created_at) }}</td><td class="is-number"><b>{{ \App\Support\Format::rupees(abs($charge->amount)) }}</b></td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="app-empty"><x-icon name="receipt" /><h3>No charges yet</h3><p>You pay only after your first live payment or when you choose a monthly plan.</p></div>
    @endif
</section>
@endsection
