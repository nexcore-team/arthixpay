@extends('layouts.dashboard')

@section('title', 'Wallet Ledger')
@section('lead', 'Add funds and track every wallet movement in one place.')

@section('content')
@php
    $types = ['top_up' => ['Wallet top-up', 'plus'], 'fee' => ['Payment fees', 'tag'], 'plan' => ['Plan', 'receipt'], 'adjustment' => ['Correction', 'equal']];
@endphp

<div class="wallet-page">
    <section class="wallet-hero" aria-labelledby="wallet-title">
        <div class="wallet-hero-copy">
            <span class="wallet-eyebrow"><x-icon name="shield" /> ARTHIXPAY WALLET</span>
            <h2 id="wallet-title">Available balance</h2>
            <strong>{{ \App\Support\Format::rupees($balance) }}</strong>
            <p>Funds are used for your ARTHIXPAY payment fees and plan charges.</p>
        </div>
        <div class="wallet-hero-mark" aria-hidden="true"><x-icon name="wallet" /></div>
    </section>

    <section class="wallet-stat-grid" aria-label="Wallet summary">
        <article class="wallet-stat">
            <span><x-icon name="arrow" /> Added in 30 days</span>
            <strong>{{ \App\Support\Format::rupees($in) }}</strong>
        </article>
        <article class="wallet-stat">
            <span><x-icon name="wallet" /> Lifetime top-ups</span>
            <strong>{{ \App\Support\Format::rupees($lifetime) }}</strong>
        </article>
        <article class="wallet-stat">
            <span><x-icon name="receipt" /> Ledger entries</span>
            <strong>{{ $entries->total() }}</strong>
        </article>
    </section>

    @if (! $walletFonepayReady)
        <p class="app-flash is-bad" role="status"><x-icon name="alert" /><span>Wallet loading is temporarily unavailable. A platform admin must configure and activate the central Fonepay Biz account.</span></p>
    @endif

    <section class="app-panel wallet-add-panel" aria-labelledby="wallet-add-title">
        <header class="wallet-panel-head">
            <div>
                <span class="wallet-eyebrow">ADD FUNDS</span>
                <h2 id="wallet-add-title">Top up your wallet</h2>
                <p>Pay securely with a Fonepay QR. Your balance updates after payment verification.</p>
            </div>
            <span class="wallet-secure-tag"><x-icon name="shield" /> Secure Fonepay</span>
        </header>
        <form class="wallet-topup-form" id="wallet-topup-form" method="post" action="{{ route('app.wallet.topup.store') }}">
            @csrf
            <label for="topup-amount">Amount (NPR)</label>
            <div class="wallet-amount-control"><span>Rs</span><input id="topup-amount" name="amount" type="number" min="10" max="100000" step="0.01" placeholder="500" value="500" inputmode="decimal" required></div>
            <div class="wallet-quick-amounts" aria-label="Quick amounts">
                @foreach ([200, 500, 1000, 5000] as $quick)
                    <button type="button" data-wallet-amount="{{ $quick }}">Rs {{ number_format($quick) }}</button>
                @endforeach
            </div>
            @if ($walletFonepayReady && ! $walletFonepaySessionReady)
                <p class="wallet-warm-status" id="fonepay-warm-status" role="status" aria-live="polite"><span class="wallet-loader"></span> Preparing your secure Fonepay connection…</p>
            @elseif ($walletFonepayReady && $walletFonepaySessionReady)
                <p class="wallet-warm-status is-ready" id="fonepay-warm-status" role="status"><x-icon name="check" /> Fonepay connection is ready.</p>
            @endif
            <button id="wallet-topup-generate" class="app-button is-main wallet-continue" type="submit" @disabled(! $walletFonepayReady || ! $walletFonepaySessionReady)>
                <x-icon name="qr" /> <span>{{ ! $walletFonepayReady ? 'Fonepay setup required' : (! $walletFonepaySessionReady ? 'Preparing Fonepay…' : 'Continue with Fonepay QR') }}</span>
            </button>
            <p class="wallet-security-note"><x-icon name="shield" /> Never share your payment confirmation or bank PIN with anyone.</p>
        </form>
    </section>

    <section class="app-panel wallet-history-panel" aria-labelledby="ledger-title">
        <header>
            <div><h2 id="ledger-title">Wallet activity</h2><p>Your top-ups, fees and balance adjustments.</p></div>
            <a class="app-button" href="{{ route('app.wallet.export') }}" data-export><x-icon name="download" /> Download CSV</a>
        </header>
        @if ($entries->count() > 0)
            <div class="wallet-table-scroll">
                <table class="app-table app-ledger wallet-ledger-table">
                    <thead><tr><th>Description</th><th>Method</th><th>Date</th><th>Status</th><th class="is-number">Amount</th><th class="is-number">Balance</th></tr></thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            @php $added = $entry->amount > 0 && $entry->status === 'completed'; @endphp
                            <tr>
                                <td><span class="app-channel"><i class="app-tile {{ $added ? 'is-in' : '' }}" aria-hidden="true"><x-icon :name="$types[$entry->type][1] ?? 'equal'" /></i><span><b>{{ $types[$entry->type][0] ?? 'Entry' }}</b><small>{{ $entry->description }}</small></span></span></td>
                                <td><span class="wallet-method">{{ $methods[$entry->method] ?? $entry->method }}</span></td>
                                <td>{{ \App\Support\Format::date($entry->created_at, 'j M Y, g:i a') }}</td>
                                <td>@include('app.partials.state', ['status' => $entry->status])</td>
                                <td class="is-number {{ $added ? 'is-in' : '' }}"><b>{{ $added ? '+' : '' }}{{ \App\Support\Format::rupees($entry->amount) }}</b></td>
                                <td class="is-number">{{ \App\Support\Format::rupees($entry->balance_after) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('app.partials.pager', ['list' => $entries])
        @else
            <div class="app-empty"><x-icon name="wallet" /><h3>No wallet activity yet</h3><p>Your first top-up and future fees will appear here.</p></div>
        @endif
    </section>
</div>

<dialog class="app-dialog wallet-qr-dialog" id="wallet-qr-dialog" aria-labelledby="wallet-qr-title">
    <button class="app-close" type="button" data-wallet-close aria-label="Close"><x-icon name="plus" /></button>
    <div class="wallet-qr-content">
        <span class="wallet-eyebrow">FONEPAY SECURE CHECKOUT</span>
        <h2 id="wallet-qr-title">Scan to pay</h2>
        <p class="wallet-qr-subtitle">Open your bank app or Fonepay app and scan this QR.</p>
        <div class="wallet-qr-frame"><div id="wallet-qr-target" aria-label="Fonepay payment QR code"></div></div>
        <strong class="wallet-qr-amount" id="wallet-qr-amount"></strong>
        <p class="wallet-qr-reference" id="wallet-qr-reference"></p>
        <p class="wallet-qr-expiry" id="wallet-qr-expiry">QR valid for 10:00</p>
        <div class="wallet-qr-state" id="wallet-qr-state" role="status" aria-live="polite"><span class="wallet-loader"></span> Waiting for payment…</div>
        <button class="app-button is-main wallet-check-button" id="wallet-qr-check" type="button"><x-icon name="refresh" /> Check payment now</button>
        <p class="wallet-qr-footnote">Your wallet is credited only after Fonepay confirms the matching amount and reference.</p>
    </div>
</dialog>

<script src="{{ asset('js/qrcode.min.js') }}" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const amount = document.getElementById('topup-amount');
    const form = document.getElementById('wallet-topup-form');
    const generate = document.getElementById('wallet-topup-generate');
    const warmStatus = document.getElementById('fonepay-warm-status');
    const dialog = document.getElementById('wallet-qr-dialog');
    const qrTarget = document.getElementById('wallet-qr-target');
    const qrAmount = document.getElementById('wallet-qr-amount');
    const qrReference = document.getElementById('wallet-qr-reference');
    const qrExpiry = document.getElementById('wallet-qr-expiry');
    const qrState = document.getElementById('wallet-qr-state');
    const checkButton = document.getElementById('wallet-qr-check');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let statusUrl = '';
    let pollTimer = null;
    let busy = false;
    let paid = false;
    let expiresAt = 0;

    document.querySelectorAll('[data-wallet-amount]').forEach((button) => {
        button.addEventListener('click', () => {
            amount.value = button.dataset.walletAmount;
            amount.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    const setQrState = (text, state) => {
        qrState.textContent = text;
        qrState.dataset.state = state || 'pending';
    };
    const schedulePoll = (delay = 2200) => {
        clearTimeout(pollTimer);
        if (!paid && statusUrl) pollTimer = setTimeout(() => checkPayment(false), delay);
    };
    const checkPayment = async (manual) => {
        if (!statusUrl || busy || paid) return;
        busy = true;
        checkButton.disabled = true;
        if (manual) setQrState('Checking with Fonepay…', 'checking');
        try {
            const response = await fetch(statusUrl, { headers: { Accept: 'application/json' }, cache: 'no-store', credentials: 'same-origin' });
            const result = await response.json();
            if (result.status === 'paid') {
                paid = true;
                clearTimeout(pollTimer);
                setQrState('Payment verified. Your wallet has been credited.', 'paid');
                checkButton.hidden = true;
                setTimeout(() => window.location.reload(), 1600);
                return;
            }
            if (result.status === 'expired') {
                clearTimeout(pollTimer);
                setQrState('This QR has expired. Close this window and create a new one.', 'expired');
                checkButton.hidden = true;
                return;
            }
            setQrState('Waiting for payment confirmation…', 'pending');
            schedulePoll(Math.max(1600, Number(result.retry_after || 2) * 1000));
        } catch (error) {
            setQrState('Could not check right now. Try again or keep this window open.', 'pending');
            schedulePoll(3000);
        } finally {
            busy = false;
            checkButton.disabled = false;
        }
    };

    checkButton.addEventListener('click', () => checkPayment(true));
    document.querySelector('[data-wallet-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => clearTimeout(pollTimer));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (generate.disabled || busy) return;
        const value = Number(amount.value);
        if (!Number.isFinite(value) || value < 10 || value > 100000) {
            amount.reportValidity();
            return;
        }
        generate.disabled = true;
        generate.querySelector('span').textContent = 'Generating secure QR…';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: JSON.stringify({ amount: value }),
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (!response.ok || !result.qr || !result.status_url) {
                throw new Error(result.message || 'Fonepay could not create the QR. Please try again.');
            }
            if (!window.QRCode) throw new Error('QR renderer did not load. Refresh the page and try again.');
            clearTimeout(pollTimer);
            paid = false;
            statusUrl = result.status_url;
            expiresAt = new Date(result.expires_at).getTime();
            qrTarget.replaceChildren();
            new QRCode(qrTarget, { text: result.qr, width: 260, height: 260, correctLevel: QRCode.CorrectLevel.H });
            qrAmount.textContent = 'Rs ' + Number(result.amount).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            qrReference.textContent = 'Reference: ' + result.reference;
            const updateExpiry = () => {
                const left = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                qrExpiry.textContent = left ? 'QR expires in ' + Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0') : 'QR expired';
            };
            updateExpiry();
            const expiryTimer = setInterval(() => {
                if (!dialog.open || paid || Date.now() >= expiresAt) { clearInterval(expiryTimer); updateExpiry(); return; }
                updateExpiry();
            }, 1000);
            setQrState('Waiting for payment confirmation…', 'pending');
            checkButton.hidden = false;
            dialog.showModal();
            schedulePoll(450);
        } catch (error) {
            if (warmStatus) {
                warmStatus.textContent = error.message || 'Could not create the QR.';
                warmStatus.classList.add('is-error');
            } else {
                window.ARTHIXPAYDashboard?.toast(error.message || 'Could not create the QR.');
            }
        } finally {
            generate.disabled = false;
            generate.querySelector('span').textContent = 'Continue with Fonepay QR';
        }
    });

    @if ($walletFonepayReady)
    if (generate && csrf) {
        const sessionWasReady = @json($walletFonepaySessionReady);
        // Keep the click path warm even when an existing token is close to expiry.
        generate.disabled = true;
        if (warmStatus) warmStatus.textContent = 'Preparing your secure Fonepay connection…';
        fetch(@json(route('app.wallet.topup.warm')), {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            credentials: 'same-origin'
        }).then(async (response) => {
            const result = await response.json();
            if (!response.ok || result.ready !== true) throw new Error(result.message || 'Fonepay is not ready yet.');
            generate.disabled = false;
            if (warmStatus) { warmStatus.textContent = 'Fonepay connection ready.'; warmStatus.classList.add('is-ready'); }
        }).catch(() => {
            generate.disabled = sessionWasReady;
            if (warmStatus) {
                warmStatus.textContent = sessionWasReady
                    ? 'Connection refresh failed. You can still try creating a QR.'
                    : 'Fonepay setup could not be prepared. Refresh or contact the platform admin.';
            }
        });
    }
    @endif
});
</script>
@endsection
