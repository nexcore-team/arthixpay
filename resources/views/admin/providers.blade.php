@extends('layouts.admin')

@section('title', 'Providers')
@section('lead', 'Merchant FoneBiz portal connections used for Fonepay QR collection.')

@section('content')
<section class="app-panel adm-provider-wallet" aria-labelledby="central-wallet-title">
    <header>
        <div>
            <h2 id="central-wallet-title">Central Fonepay wallet top-ups</h2>
            <span>Used when ARTHIXPAY businesses add money to their platform wallet.</span>
        </div>
        <div class="adm-provider-status">
            @if ($walletConfigured)<span class="app-state is-paid">Credentials saved</span>@else<span class="app-state is-failed">Not configured</span>@endif
            @if ($walletEnabled)<span class="app-state is-paid">Active</span>@else<span class="app-state is-pending">Disabled</span>@endif
        </div>
    </header>
    <div class="adm-provider-wallet-body">
        <p>Central wallet top-ups use a separate Fonepay Biz login. This is independent of each merchant's own Fonepay connection.</p>
        <a class="app-button is-main" href="{{ route('admin.fonepay-wallet') }}">Manage central Fonepay</a>
    </div>
</section>
@php
    $channels = ['fonepay' => 'Fonepay', 'dynamic_qr' => 'FonePay Biz (Dynamic QR)'];
    $states = ['verified' => ['Connected', 'is-paid'], 'failed' => ['Not connected', 'is-failed'], 'pending' => ['Pending', 'is-pending']];
@endphp
<dl class="app-strip adm-strip">
    <div><dt>Connections</dt><dd>{{ $gateways->count() }}</dd></div>
    <div><dt>Connected</dt><dd>{{ $gateways->where('status', 'verified')->where('enabled', true)->count() }}</dd></div>
    <div><dt>Not connected</dt><dd>{{ $gateways->where('status', 'failed')->count() }}</dd></div>
    <div><dt>Merchant name known</dt><dd>{{ $gateways->whereNotNull('merchant_name')->count() }}</dd></div>
</dl>

<section class="app-panel" aria-label="Provider connections">
    @if ($gateways->isEmpty())
        <div class="app-empty"><x-icon name="bank" /><h3>No providers connected</h3><p>No FoneBiz merchant connections have been saved yet.</p></div>
    @else
        <table class="app-table">
            <thead><tr><th>Merchant (from Fonepay)</th><th class="m-hide">ARTHIXPAY client</th><th class="m-hide">Provider</th><th class="m-hide">Last check</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($gateways as $g)
                @php $st = $states[$g->status] ?? [$g->status, '']; @endphp
                <tr>
                    <td><b>{{ $g->merchant_name ?? 'Name not reported yet' }}</b>
                        <small>@if ($g->merchant_ref)Merchant ID {{ $g->merchant_ref }}@endif @if ($g->merchant_city) · {{ $g->merchant_city }}@endif</small>
                        <small class="m-only">{{ $g->business?->name }}</small></td>
                    <td class="m-hide">@if ($g->business)<a class="adm-name" href="{{ route('admin.client', $g->business) }}">{{ $g->business->name }}</a><small>{{ $g->business->paid_count }} paid payments</small>@endif</td>
                    <td class="m-hide">{{ $channels[$g->channel] ?? ucfirst($g->channel) }}<small>{{ $g->enabled ? 'Turned on' : 'Turned off' }}</small></td>
                    <td class="m-hide">{{ $g->verified_at?->diffForHumans() ?? '—' }}@if ($g->status === 'failed' && $g->verify_note)<small>{{ $g->verify_note }}</small>@endif</td>
                    <td><span class="app-state {{ $st[1] }}">{{ $st[0] }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p class="adm-hint adm-pad">FoneBiz usernames and passwords are stored encrypted. Portal endpoints are unofficial and can change without notice.</p>
    @endif
</section>
@endsection
