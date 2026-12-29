<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $paymentLink?->title ?? 'Pay '.$business->name }} — Rs {{ $amount }}</title>
    <meta name="description" content="Secure checkout by ARTHIXPAY. Pay {{ $business->name }} with any Fonepay-enabled app.">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <meta name="theme-color" content="#0b1b3f">
    @if ($tx->status === 'pending' && ! ($walletError ?? null))
        <link rel="preload" as="script" href="{{ asset('js/qrcode.min.js') }}">
    @endif
    <style>
        :root {
            --ink: #0b1b3f;
            --ink-soft: #1f2a44;
            --muted: #64748b;
            --line: #e5eaf0;
            --bg: #f7f9fc;
            --accent: #2554ff;
            --accent-soft: #e9efff;
            --success: #1b45d9;
            --success-soft: #e9efff;
            --warn: #a16207;
            --warn-soft: #fef7e0;
            --danger: #b42318;
            --danger-soft: #fdecec;
            --radius: 16px;
            --shadow: 0 20px 60px rgba(16, 23, 42, 0.08);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { -webkit-font-smoothing: antialiased; }
        body {
            font-family: Figtree, system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
            background: var(--bg);
            color: var(--ink);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            line-height: 1.5;
        }
        .card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            width: 100%;
            max-width: 430px;
            padding: 32px 24px;
            text-align: center;
            box-shadow: var(--shadow);
            animation: fadeIn 400ms ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .logo {
            width: 48px; height: 48px;
            border-radius: 12px;
            background: var(--accent-soft);
            color: var(--accent);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 19px;
            letter-spacing: -0.02em;
            margin-bottom: 14px;
            box-shadow: 0 4px 12px rgba(37, 84, 255, 0.14);
        }
        .merchant {
            font-size: 14px;
            color: var(--muted);
            margin-bottom: 2px;
            font-weight: 600;
        }
        .amount {
            font-size: 40px;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin: 0 0 4px;
            color: var(--ink-soft);
        }
        .order {
            font-size: 13px;
            color: var(--muted);
            margin-top: 2px;
        }
        .test-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #7c3aed;
            background: #f5f3ff;
            border: 1px solid #e9d5ff;
            border-radius: 999px;
            padding: 2px 10px;
            margin-top: 6px;
        }
        /* QR block — centered and stable so it never jumps around while rendering */
        .qr-wrap {
            margin: 26px auto 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .qr-frame {
            background: #fff;
            border: 1.5px solid var(--line);
            border-radius: 14px;
            padding: 14px;
            display: inline-block;
            line-height: 0;
            box-shadow: 0 8px 24px rgba(16, 23, 42, 0.06);
        }
        #qr canvas, #qr img {
            display: block;
            width: 210px;
            height: 210px;
            border-radius: 8px;
        }
        .hint {
            color: var(--muted);
            font-size: 13.5px;
            margin-top: 8px;
        }
        /* State pill */
        .state {
            margin-top: 20px;
            padding: 13px 16px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            max-width: 100%;
        }
        .state.waiting { background: var(--warn-soft); color: var(--warn); }
        .state.paid { background: var(--success-soft); color: var(--success); }
        .state.expired { background: #f1f5f9; color: var(--muted); }
        .state.blocked { background: var(--danger-soft); color: var(--danger); text-align: left; display: block; padding: 16px; }
        .dot {
            width: 9px; height: 9px;
            border-radius: 50%;
            background: currentColor;
            animation: pulse 1.4s infinite;
            flex-shrink: 0;
        }
        @keyframes pulse { 0%, 100% { opacity: 0.4; } 50% { opacity: 1; } }
        .big { font-size: 46px; line-height: 1; }
        .brand {
            margin-top: 24px;
            font-size: 12px;
            color: var(--muted);
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .brand b { color: var(--accent); }
        /* Test-mode simulate button */
        .sim {
            margin-top: 18px;
            width: 100%;
        }
        .sim button {
            width: 100%;
            padding: 12px;
            border: 1px dashed var(--line);
            background: #fff;
            border-radius: 11px;
            color: var(--muted);
            font: inherit;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            transition: all 150ms;
        }
        .sim button:hover {
            border-color: var(--accent);
            color: var(--accent);
            background: var(--accent-soft);
        }
        .help {
            margin-top: 20px;
            font-size: 12.5px;
            color: var(--muted);
            border-top: 1px solid var(--line);
            padding-top: 14px;
        }
        .help a { color: var(--accent); text-decoration: none; font-weight: 700; }
        .help a:hover { text-decoration: underline; }
        @media (max-width: 480px) {
            body { padding: 16px; }
            .card { padding: 24px 18px; max-width: 100%; }
            .amount { font-size: 32px; }
            #qr canvas, #qr img { width: 170px; height: 170px; }
        }
    </style>
</head>
<body>
    <div class="card" data-status="{{ $tx->status }}" data-poll="{{ route('checkout.status', $tx->reference) }}" data-return="{{ $tx->return_url }}">
        <div class="logo">{{ strtoupper(substr($business->name, 0, 1)) }}</div>
        <p class="merchant">{{ $paymentLink ? $paymentLink->title : 'Pay '.$business->name }}</p>\n        @if ($paymentLink && $paymentLink->description)<p class="order">{{ $paymentLink->description }}</p>@endif
        <p class="amount">Rs {{ $amount }}</p>
        <p class="order">Order {{ $tx->order_id }}@if($tx->mode === 'test') <span class="test-badge">· test mode</span>@endif</p>
        @if ($tx->remarks)<p class="order">Remarks: {{ $tx->remarks }}</p>@endif

        @if ($tx->status === 'pending' && ($walletError ?? null))
            <div class="big">⚠️</div>
            <div class="state blocked" role="alert">{{ $walletError }}</div>
            <p class="hint">The store can't take payments right now. Please try again later or contact the store.</p>
        @elseif ($tx->status === 'pending')
            <div class="qr-wrap">
                <div class="qr-frame" id="qr-frame"><div id="qr"></div></div>
            </div>
            <p class="hint">Scan with any Fonepay-enabled bank or wallet app.</p>
            <div class="state waiting" id="state" role="status" aria-live="polite"><span class="dot"></span> Waiting for payment…</div>
            @if ($tx->mode === 'test')
                <form class="sim" method="POST" action="{{ route('checkout.simulate', $tx->reference) }}">
                    @csrf
                    <button type="submit">Simulate payment (test only)</button>
                </form>
            @endif
        @elseif ($tx->status === 'paid')
            <div class="big">✅</div>
            <div class="state paid">Payment successful</div>
            @if ($tx->return_url)<p class="hint">Returning you to the store…</p>@endif
        @else
            <div class="big">⌛</div>
            <div class="state expired">This payment link has expired.</div>
        @endif

        <p class="brand">Secured by <b>ARTHIXPAY</b></p>
        <p class="help">Need help? <a href="{{ route('contact') }}">Contact support</a></p>
    </div>

    @if ($tx->status === 'pending' && ! ($walletError ?? null))
        <script src="{{ asset('js/qrcode.min.js') }}"></script>
        <script>
            (function () {
                var frame = document.getElementById('qr-frame');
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

                function poll() {
                    fetch(pollUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' })
                        .then(function (r) { return r.json(); })
                        .then(function (d) {
                            if (d.status === 'paid') {
                                if (d.return_url) { location.href = d.return_url; } else { location.reload(); }
                                return;
                            }
                            if (d.status === 'expired') { location.reload(); return; }
                            setTimeout(poll, 4000);
                        })
                        .catch(function () { setTimeout(poll, 5000); });
                }
                setTimeout(poll, 4000);
            })();
        </script>
    @elseif ($tx->status === 'paid' && $tx->return_url)
        <script>setTimeout(function () { location.href = @json($tx->return_url); }, 1800);</script>
    @endif
</body>
</html>
