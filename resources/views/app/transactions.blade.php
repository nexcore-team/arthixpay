@extends('layouts.dashboard')

@section('title', 'Transactions')
@section('lead', 'Find any payment by customer, order or payment number.')

@section('content')
@php $states = ['' => 'All', 'paid' => 'Paid', 'pending' => 'Pending', 'review' => 'Review', 'failed' => 'Failed', 'expired' => 'Expired']; @endphp
<section class="app-panel" aria-label="Transactions" data-payments>
    <form class="app-filters" method="get" action="{{ route('app.transactions') }}" role="search">
        <label class="app-search"><x-icon name="search" /><input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Customer, order or payment number" aria-label="Search payments" maxlength="100"></label>
        <label><span>Status</span>
            <select name="status" data-auto>
                @foreach ($states as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label><span>Paid with</span>
            <select name="channel" data-auto>
                <option value="">All</option>
                @foreach ($channels as $value => $channel)
                    @if ($channel['status'] !== 'soon')
                        <option value="{{ $value }}" @selected($filters['channel'] === $value)>{{ \App\Support\Format::channel($value, true) }}</option>
                    @endif
                @endforeach
            </select>
        </label>
        <label><span>Mode</span>
            <select name="mode" data-auto>
                <option value="">Live and test</option>
                <option value="live" @selected($filters['mode'] === 'live')>Live</option>
                <option value="test" @selected($filters['mode'] === 'test')>Test</option>
            </select>
        </label>
        <button class="app-button" type="submit">Search</button>
        <a class="app-button" href="{{ route('app.transactions.export', array_filter($filters)) }}" data-export><x-icon name="download" />Download CSV</a>
        <fieldset class="app-dates">
            <legend><x-icon name="calendar" />Date range</legend>
            <input type="date" name="from" value="{{ $filters['from'] }}" min="2020-01-01" max="{{ $today }}" aria-label="First day" data-auto>
            <span>to</span>
            <input type="date" name="to" value="{{ $filters['to'] }}" min="2020-01-01" max="{{ $today }}" aria-label="Last day" data-auto>
            <a class="app-link" href="{{ route('app.transactions') }}" data-clear @if (array_filter($filters) === []) hidden @endif>Clear filters</a>
        </fieldset>
    </form>
    @if (count($payments) > 0)
        @include('app.partials.payments', ['rows' => $payments])
        @include('app.partials.pager', ['list' => $payments])
    @elseif (array_filter($filters) !== [])
        <div class="app-empty"><x-icon name="search" /><h3>No payments match</h3><p>Try a shorter search, other dates or a different status.</p><a class="app-button" href="{{ route('app.transactions') }}">Show all payments</a></div>
    @else
        <div class="app-empty"><x-icon name="swap" /><h3>No payments yet</h3><p>Create a test payment with your API key and it shows up here.</p><a class="app-button" href="{{ route('app.docs') }}">See how</a></div>
    @endif
</section>
@include('app.partials.receipt')
@endsection
