@extends('layouts.admin')

@section('title', 'Clients')
@section('lead', 'Every business on ARTHIXPAY, with its owner, gateway and payments.')

@section('content')
<section class="app-panel" aria-label="Clients">
    <form class="app-filters" method="get" action="{{ route('admin.clients') }}" role="search">
        <label class="app-search"><x-icon name="search" /><input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Business, PAN, owner name or email" aria-label="Search clients" maxlength="100"></label>
        <label><span>Verification</span>
            <select name="verification" data-auto>
                @foreach (['' => 'All', 'review' => 'Waiting for review', 'approved' => 'Verified', 'rejected' => 'Sent back', 'none' => 'Not submitted', 'suspended' => 'Suspended'] as $v => $l)
                    <option value="{{ $v }}" @selected($filters['verification'] === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </label>
        <label><span>Plan</span>
            <select name="plan" data-auto>
                <option value="">All</option>
                @foreach ($plans as $p)
                    <option value="{{ $p['id'] }}" @selected($filters['plan'] === $p['id'])>{{ $p['name'] }}</option>
                @endforeach
            </select>
        </label>
        <label><span>Fonepay</span>
            <select name="gateway" data-auto>
                @foreach (['' => 'All', 'connected' => 'Connected', 'none' => 'Not connected'] as $v => $l)
                    <option value="{{ $v }}" @selected($filters['gateway'] === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </label>
        <button class="app-button" type="submit">Search</button>
    </form>

    @if ($clients->count() > 0)
        <table class="app-table">
            <thead><tr><th>Business</th><th class="m-hide">Owner</th><th class="m-hide">Plan</th><th class="m-hide">Fonepay</th><th class="m-hide">Verification</th><th class="m-hide">Payments</th><th class="is-number">Paid volume</th></tr></thead>
            <tbody>
            @foreach ($clients as $b)
                @php $owner = $b->members->first(); @endphp
                <tr>
                    <td><a class="adm-name" href="{{ route('admin.client', $b) }}">{{ $b->name }}</a><small>{{ $b->code }} · joined {{ \App\Support\Format::date($b->created_at, 'j M Y') }}</small>
                        <span class="m-only">@include('admin.partials.verification', ['value' => $b->verification])</span></td>
                    <td class="m-hide">{{ $owner?->name }}<small>{{ $owner?->email }} · {{ $b->members_count }} {{ \Illuminate\Support\Str::plural('user', $b->members_count) }}</small></td>
                    <td class="m-hide">{{ $plans[$b->plan]['name'] ?? $b->plan }}@if ($b->requested_plan)<small>asked for {{ $plans[$b->requested_plan]['name'] ?? $b->requested_plan }}</small>@endif</td>
                    <td class="m-hide">@if ($b->gateway_connected)<span class="app-state is-paid">Connected</span>@else<span class="app-state">No</span>@endif</td>
                    <td class="m-hide">@if ($b->suspended_at)<span class="app-state is-failed">Suspended</span>@else @include('admin.partials.verification', ['value' => $b->verification]) @endif</td>
                    <td class="m-hide adm-mini">{{ $b->created_count }} created<small><span class="is-good">{{ $b->paid_count }} completed</span> · {{ $b->pending_count }} pending · <span class="is-bad">{{ $b->failed_count }} failed</span></small></td>
                    <td class="is-number"><b>{{ \App\Support\Format::rupees((int) $b->paid_sum) }}</b></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @include('app.partials.pager', ['list' => $clients])
    @else
        <div class="app-empty"><x-icon name="search" /><h3>No clients match</h3><p>Try a shorter search or clear the filters.</p><a class="app-button" href="{{ route('admin.clients') }}">Show all clients</a></div>
    @endif
</section>
@endsection
