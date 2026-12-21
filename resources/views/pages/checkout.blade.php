<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pay {{ $business->name }} — Rs {{ $amount }}</title>
    @if ($tx->status === 'pending' && ! ($walletError ?? null))
        {{-- Start fetching the QR library at once, in parallel with the page. --}}
        <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
        <link rel="preload" as="script" href="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" crossorigin>
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --ink:#10172A; --muted:#64748B; --line:#E5EAF0; --teal:#009F8B; --mint:#DDF5EF; --bg:#F7F9FC; }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:Inter,system-ui,sans-serif; background:var(--bg); color:var(--ink); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
        .card { background:#fff; border:1px solid var(--line); border-radius:18px; max-width:420px; width:100%; padding:28px; text-align:center; box-shadow:0 10px 40px rgba(16,23,42,.06); }
        .merchant { font-size:14px; color:var(--muted); margin-bottom:4px; }
        .amount { font-size:34px; font-weight:700; letter-spacing:-.02em; }
        .order { font-size:13px; color:var(--muted); margin-top:2px; }
        .qr { background:#fff; border:1px solid var(--line); border-radius:14px; padding:16px; display:inline-block; margin:22px auto 10px; line-height:0; }
        .hint { color:var(--muted); font-size:14px; margin-top:6px; }
        .state { margin-top:18px; padding:12px; border-radius:12px; font-weight:600; font-size:14px; background:#fef7e0; color:#a16207; display:flex; align-items:center; justify-content:center; gap:8px; }
        .state.paid { background:var(--mint); color:#0f766e; }
        .state.expired { background:#f1f5f9; color:var(--muted); }
        .state.blocked { background:#fdecec; color:#b42318; font-size:15px; line-height:1.4; padding:16px; }
        .dot { width:8px; height:8px; border-radius:50%; background:currentColor; animation:pulse 1.2s infinite; }
        @keyframes pulse { 0%,100%{opacity:.3} 50%{opacity:1} }
        .sim { margin-top:16px; }
        .sim button { width:100%; padding:11px; border:1px dashed var(--line); background:#fff; border-radius:10px; color:var(--muted); font:inherit; font-weight:600; cursor:pointer; }
        .sim button:hover { border-color:var(--teal); color:var(--teal); }
        .big { font-size:48px; line-height:1; }
        .brand { margin-top:22px; font-size:12px; color:var(--muted); }
        .brand b { color:var(--teal); }
        .logo { width:52px;height:52px;border-radius:50%;background:var(--mint);color:var(--teal);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:20px;margin:0 auto 14px; }
    </style>
</head>
<body>
    <div class="card" data-status="{{ $tx->status }}" data-poll="{{ route('checkout.status', $tx->reference) }}" data-return="{{ $tx->return_url }}">
        <div class="logo">{{ strtoupper(substr($business->name, 0, 1)) }}</div>
        <p class="merchant">Pay {{ $business->name }}</p>
        <p class="amount">Rs {{ $amount }}</p>
        <p class="order">Order {{ $tx->order_id }}@if($tx->mode === 'test') · test mode @endif</p>
        @if ($tx->remarks)<p class="order">Remarks: {{ $tx->remarks }}</p>@endif

        @if ($tx->status === 'pending' && ($walletError ?? null))
            <div class="big">⚠️</div>
            <div class="state blocked" role="alert">{{ $walletError }}</div>
            <p class="hint">The store can't take payments right now. Please try again later or contact the store.</p>
        @elseif ($tx->status === 'pending')
            <div class="qr" id="qr"></div>
            <p class="hint">Scan with any Fonepay-enabled bank or wallet app.</p>
            <div class="state" id="state"><span class="dot"></span> Waiting for payment…</div>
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
    </div>

    @if ($tx->status === 'pending' && ! ($walletError ?? null))
        <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" crossorigin></script>
        <script>
            const card = document.querySelector('.card');
            const qrText = @json($tx->qr_text);
            if (qrText && window.QRCode) new QRCode(document.getElementById('qr'), { text: qrText, width: 220, height: 220, correctLevel: QRCode.CorrectLevel.M });
            const poll = () => fetch(card.dataset.poll, { headers: { Accept: 'application/json' }, cache: 'no-store' })
                .then(r => r.json())
                .then(d => {
                    if (d.status === 'paid') {
                        if (d.return_url) { location.href = d.return_url; } else { location.reload(); }
                        return;
                    }
                    if (d.status === 'expired') { location.reload(); return; }
                    setTimeout(poll, 4000);
                })
                .catch(() => setTimeout(poll, 5000));
            setTimeout(poll, 4000);
        </script>
    @elseif ($tx->status === 'paid' && $tx->return_url)
        <script>setTimeout(() => { location.href = @json($tx->return_url); }, 2000);</script>
    @endif
</body>
</html>
