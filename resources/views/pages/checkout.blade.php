<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $paymentLink?->title ?? 'Pay '.$business->name }} — Rs {{ $amount }}</title>
    <meta name="description" content="Secure checkout by ARTHIXPAY. Pay {{ $business->name }} with any Fonepay-enabled app.">
    <meta name="theme-color" content="#EAF0EC">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/figtree.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/bricolage.woff2') }}" as="font" type="font/woff2" crossorigin>
    @if ($tx->status === 'pending' && ! ($walletError ?? null))
        <link rel="preload" as="script" href="{{ asset('js/qrcode.min.js') }}">
    @endif
    <style>
        * { box-sizing: border-box; }
        html { -webkit-font-smoothing: antialiased; }
        body { margin: 0; font-family: Figtree, system-ui, sans-serif; }
        .checkout-card .order { color: #A8BCD1; }
    </style>
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/liquid-glass.css') }}">
</head>
<body>
    <div class="checkout-page">
        <div class="checkout-shell">
            <header class="checkout-topbar">
                <a class="checkout-brand" href="{{ route('home') }}" aria-label="ARTHIXPAY home">
                    <span class="checkout-brand-mark"><img src="{{ asset('img/logo.svg') }}" width="38" height="38" alt=""></span>
                    <span class="checkout-brand-word">ARTHIX<em>PAY</em><small>Payment infrastructure</small></span>
                </a>
                <span class="checkout-secure-label">Secure checkout</span>
            </header>

            <main class="card checkout-card" data-status="{{ $tx->status }}" data-poll="{{ route('checkout.status', $tx->reference) }}" data-return="{{ $tx->return_url }}">
                <header class="checkout-head">
                    <div class="checkout-merchant">
                        <div class="logo">{{ strtoupper(substr($business->name, 0, 1)) }}</div>
                        <div class="checkout-merchant-copy">
                            <span class="checkout-eyebrow">Payment request</span>
                            <h1 class="checkout-merchant-name">{{ $business->name }}</h1>
                            <p class="checkout-title">{{ $paymentLink?->title ?? 'Secure payment' }}</p>
                        </div>
                    </div>
                    @if ($tx->mode === 'test')
                        <span class="test-badge">Test mode</span>
                    @endif
                </header>

                <section class="checkout-amount-panel" aria-label="Payment amount">
                    <div>
                        <span class="checkout-amount-label">Amount to pay</span>
                        <p class="amount">Rs {{ $amount }}</p>
                    </div>
                    <span class="checkout-currency">NPR</span>
                </section>

                <div class="checkout-meta">
                    <div><span>Order reference</span><b>{{ $tx->order_id }}</b></div>
                    @if ($tx->remarks)
                        <div><span>Remarks</span><b>{{ $tx->remarks }}</b></div>
                    @endif
                </div>

                @if ($tx->status === 'pending' && ($walletError ?? null))
                    <section class="checkout-body">
                        <div class="checkout-alert" role="alert">
                            <span class="checkout-alert-icon">!</span>
                            <div>
                                <h2>Payment is temporarily unavailable</h2>
                                <p>{{ $walletError }}</p>
                                <small>The store cannot accept this payment at the moment. Please contact the merchant or try again later.</small>
                            </div>
                        </div>
                    </section>
                @elseif ($tx->status === 'pending')
                    <section class="checkout-body" aria-label="Payment instructions">
                        <div class="checkout-qr-panel">
                            <div class="checkout-section-heading">
                                <div>
                                    <p>PAYMENT METHOD</p>
                                    <h2>Scan QR to pay</h2>
                                </div>
                                <span class="checkout-live"><i></i> Awaiting payment</span>
                            </div>
                            <div class="qr-wrap">
                                <div class="qr-frame" id="qr-frame"><div id="qr"></div></div>
                            </div>
                            <p class="hint">Scan with any Fonepay-enabled bank or wallet app.</p>
                            <div class="state waiting" id="state" role="status" aria-live="polite"><span class="dot"></span> Waiting for payment…</div>
                            @if ($tx->mode === 'test')
                                <form class="sim" method="POST" action="{{ route('checkout.simulate', $tx->reference) }}">
                                    @csrf
                                    <button type="submit">Simulate payment · test only</button>
                                </form>
                            @endif
                        </div>
                        <aside class="checkout-guide">
                            <span class="checkout-eyebrow">Quick guide</span>
                            <h3>Complete your payment in 3 steps</h3>
                            <ol>
                                <li><span>1</span><div><b>Open your app</b><small>Launch your bank or wallet app.</small></div></li>
                                <li><span>2</span><div><b>Scan the QR code</b><small>Use the scan or QR payment option.</small></div></li>
                                <li><span>3</span><div><b>Confirm and pay</b><small>Check the amount, then complete payment.</small></div></li>
                            </ol>
                            <div class="checkout-safe"><span>♢</span><p>Never share your banking PIN or password. ARTHIXPAY will never ask for it.</p></div>
                        </aside>
                    </section>
                @elseif ($tx->status === 'paid')
                    <section class="checkout-result" role="status">
                        <span class="checkout-result-icon">✓</span>
                        <h2>Payment successful</h2>
                        <p>Your payment has been confirmed successfully.</p>
                        @if ($tx->return_url)<p>Returning you to the store…</p>@endif
                    </section>
                @else
                    <section class="checkout-result is-expired" role="status">
                        <span class="checkout-result-icon">⌛</span>
                        <h2>Payment link expired</h2>
                        <p>This payment is no longer available. Please return to the merchant and request a new payment link.</p>
                    </section>
                @endif

                <p class="brand">SECURE PAYMENT POWERED BY <b>ARTHIXPAY</b></p>
                <p class="help">Need help? <a href="{{ route('contact') }}">Contact support</a></p>
            </main>
        </div>
    </div>

    @if ($tx->status === 'pending' && ! ($walletError ?? null))
        <script src="{{ asset('js/qrcode.min.js') }}"></script>
        <script>
            (function () {
                var qrText = @json($tx->qr_text);
                var card = document.querySelector('.card');
                var pollUrl = card.dataset.poll;
                var returnUrl = card.dataset.return;

                function renderQr() {
                    if (!qrText || !window.QRCode) return;
                    var qrEl = document.getElementById('qr');
                    qrEl.innerHTML = '';
                    new window.QRCode(qrEl, {
                        text: qrText,
                        width: 210,
                        height: 210,
                        correctLevel: window.QRCode.CorrectLevel.M
                    });
                }
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', renderQr);
                } else {
                    renderQr();
                }

                var pollTimer;
                var polling = false;
                var finished = false;
                function schedule(delay) {
                    clearTimeout(pollTimer);
                    if (!finished) pollTimer = setTimeout(poll, delay);
                }
                function poll() {
                    if (polling || finished) return;
                    polling = true;
                    fetch(pollUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' })
                        .then(function (r) { return r.json(); })
                        .then(function (d) {
                            if (d.status === 'paid') {
                                finished = true;
                                if (d.return_url) { location.href = d.return_url; } else { location.reload(); }
                                return;
                            }
                            if (d.status === 'expired' || d.status === 'failed') { finished = true; location.reload(); return; }
                            schedule(4000);
                        })
                        .catch(function () { schedule(5000); })
                        .finally(function () { polling = false; });
                }
                document.addEventListener('visibilitychange', function () {
                    if (!document.hidden && !polling && !finished) { clearTimeout(pollTimer); poll(); }
                });
                schedule(700);
            })();
        </script>
    @elseif ($tx->status === 'paid' && $tx->return_url)
        <script>setTimeout(function () { location.href = @json($tx->return_url); }, 1800);</script>
    @endif
</body>
</html>
