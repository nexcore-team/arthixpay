@extends('layouts.dashboard')

@section('title', 'Wallet Ledger')
@section('lead', 'Your wallet pays your ARTHIXPAY fees. Every change is listed here.')

@section('content')
@php $types = ['top_up' => ['Wallet top-up', 'plus'], 'fee' => ['Payment fees', 'tag'], 'plan' => ['Plan', 'receipt'], 'adjustment' => ['Correction', 'equal']]; @endphp
<section class="app-wallet" aria-labelledby="wallet-title">
    @include('app.partials.rosette')
    <div>
        <h2 id="wallet-title">Balance</h2>
        <strong>{{ \App\Support\Format::rupees($balance) }}</strong>
        <button class="app-button is-light" type="button" data-open="add-money"><x-icon name="plus" />Add money</button>
    </div>
    <dl>
        <div><dt>Money in, 30 days</dt><dd>{{ \App\Support\Format::rupees($in) }}</dd></div>
        <div><dt>Lifetime wallet top-up</dt><dd>{{ \App\Support\Format::rupees($lifetime) }}</dd></div>
    </dl>
</section>

@if (! $walletFonepayReady)
    <p class="app-flash is-bad" role="status"><x-icon name="alert" /><span>Fonepay wallet top-ups are not configured yet. A platform admin must save and activate the central Fonepay Biz account before a QR can be generated.</span></p>
@endif

<section class="app-panel" aria-labelledby="ledger-title">
    <header><h2 id="ledger-title">Ledger</h2><a class="app-button" href="{{ route('app.wallet.export') }}" data-export><x-icon name="download" />Download CSV</a></header>
    @if (count($entries) > 0)
        <table class="app-table app-ledger">
            <thead><tr><th>Description</th><th class="m-hide">Method</th><th class="m-hide">Date</th><th class="m-hide">Status</th><th class="is-number">Amount</th><th class="is-number m-hide">Balance</th></tr></thead>
            <tbody>
                @foreach ($entries as $entry)
                    @php $added = $entry->amount > 0 && $entry->status === 'completed'; @endphp
                    <tr>
                        <td><span class="app-channel"><i class="app-tile {{ $added ? 'is-in' : '' }}" aria-hidden="true"><x-icon :name="$types[$entry->type][1] ?? 'equal'" /></i><span><b>{{ $types[$entry->type][0] ?? 'Entry' }}</b><small>{{ $entry->description }}</small><small class="m-only">{{ $methods[$entry->method] ?? $entry->method }}, {{ \App\Support\Format::date($entry->created_at, 'j M, g:i a') }}</small></span></span></td>
                        <td class="m-hide">
                            <span class="app-channel">
                                @if ($entry->method === 'wallet')
                                    <i class="app-tile" aria-hidden="true"><x-icon name="wallet" /></i>
                                @else
                                    @include('app.partials.channel', ['channel' => $entry->method])
                                @endif
                                <span>{{ $methods[$entry->method] ?? $entry->method }}</span>
                            </span>
                        </td>
                        <td class="m-hide">{{ \App\Support\Format::date($entry->created_at, 'j M Y, g:i a') }}</td>
                        <td class="m-hide">@include('app.partials.state', ['status' => $entry->status])</td>
                        <td class="is-number {{ $added ? 'is-in' : '' }}"><b>{{ $added ? '+' : '' }}{{ \App\Support\Format::rupees($entry->amount) }}</b><span class="m-only">@include('app.partials.state', ['status' => $entry->status])</span></td>
                        <td class="is-number m-hide">{{ \App\Support\Format::rupees($entry->balance_after) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @include('app.partials.pager', ['list' => $entries])
    @else
        <div class="app-empty"><x-icon name="wallet" /><h3>Nothing here yet</h3><p>Fees and money you add will be listed here.</p></div>
    @endif
</section>

<dialog class="app-dialog" id="add-money" aria-labelledby="add-money-title">
    <button class="app-close" type="button" data-close aria-label="Close"><x-icon name="plus" /></button>
    <h2 id="add-money-title">Add money to your wallet</h2>
    <p>Enter the amount you want to add. You will receive a Fonepay Biz QR and your wallet will be credited after automatic payment verification.</p>
    <form class="app-form" method="post" action="{{ route('app.wallet.topup.store') }}">@csrf
        <label for="topup-amount">Amount (NPR)</label><input id="topup-amount" name="amount" type="number" min="10" max="100000" step="0.01" placeholder="1000" required>
        @if ($walletFonepayReady && ! $walletFonepaySessionReady)
            <p class="adm-hint" id="fonepay-warm-status" role="status" aria-live="polite">Preparing your secure Fonepay connection in the background…</p>
        @elseif ($walletFonepayReady && $walletFonepaySessionReady)
            <p class="adm-hint" id="fonepay-warm-status" role="status">Fonepay connection is ready.</p>
        @endif
        <button id="wallet-topup-generate" class="app-button is-main" type="submit" @disabled(! $walletFonepayReady || ! $walletFonepaySessionReady)>{{ ! $walletFonepayReady ? 'Fonepay setup required' : (! $walletFonepaySessionReady ? 'Preparing Fonepay…' : 'Generate Fonepay QR') }}</button>
    </form>
</dialog>

@if ($walletFonepayReady && ! $walletFonepaySessionReady)
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const button = document.getElementById('wallet-topup-generate');
        const status = document.getElementById('fonepay-warm-status');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        if (!button || !csrf) return;

        fetch(@json(route('app.wallet.topup.warm')), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            credentials: 'same-origin'
        }).then(async function (response) {
            const data = await response.json();
            if (!response.ok || data.ready !== true) {
                throw new Error(data.message || 'Fonepay session could not be prepared.');
            }
            button.disabled = false;
            button.textContent = 'Generate Fonepay QR';
            if (status) status.textContent = 'Fonepay connection ready. Your QR will generate faster now.';
        }).catch(function () {
            button.disabled = true;
            if (status) status.textContent = 'Could not prepare Fonepay. Refresh this page or ask the admin to check the central FoneBiz connection.';
        });
    });
    </script>
@endif
@endsection
