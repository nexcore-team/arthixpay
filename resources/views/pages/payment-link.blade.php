<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f4f7f4">
    <title>{{ $link->title }} · {{ $link->business->name }} | ARTHIXPAY</title>
    <meta name="description" content="{{ $link->description ?: 'Secure payment to '.$link->business->name }}">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/figtree.woff2') }}" as="font" type="font/woff2" crossorigin>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;min-height:100dvh;padding:24px;display:grid;place-items:center;background:radial-gradient(ellipse at 50% -10%,#e4edff 0,transparent 48%),#f4f6fa;color:#14213d;font-family:Figtree,Inter,system-ui,-apple-system,sans-serif;-webkit-font-smoothing:antialiased}
        .shell{width:min(100%,470px);}.top{display:flex;align-items:center;justify-content:center;gap:9px;margin-bottom:18px;color:#172440;font-weight:800;letter-spacing:-.04em;font-size:18px}.mark{display:grid;place-items:center;width:34px;height:34px;border-radius:11px;background:#182b50;color:#fff;font-size:15px}
        .card{overflow:hidden;background:#fff;border:1px solid #e5eaf1;border-radius:24px;box-shadow:0 24px 70px rgba(22,39,72,.10)}.merchant{padding:25px 28px 20px;text-align:center;border-bottom:1px solid #edf0f5}.merchant small{display:block;color:#7c879a;font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase}.merchant h1{margin:7px 0 0;font-size:21px;letter-spacing:-.035em}.body{padding:26px 28px 28px}.eyebrow{font-size:12px;font-weight:700;color:#8490a3;text-transform:uppercase;letter-spacing:.09em}.title{margin:5px 0 7px;font-size:25px;line-height:1.2;letter-spacing:-.045em}.desc{margin:0 0 23px;color:#68758a;line-height:1.55;font-size:14px}.amount{padding:17px 18px;border:1px solid #e6eaf1;border-radius:14px;background:#f9fafc;margin-bottom:19px}.amount label{display:block;font-size:12px;color:#64728a;font-weight:700;margin-bottom:8px}.amount strong{font-size:29px;letter-spacing:-.04em}.field{display:grid;gap:7px;margin:14px 0}.field label{font-size:13px;font-weight:700;color:#35435a}.field input{width:100%;height:48px;padding:0 14px;border:1px solid #dce2eb;border-radius:11px;font:inherit;color:#172440;outline:none}.field input:focus{border-color:#4269c9;box-shadow:0 0 0 3px #4269c91a}.btn{width:100%;height:51px;border:0;border-radius:12px;background:#172c54;color:#fff;font:700 15px/1.2 Figtree,Inter,system-ui,sans-serif;cursor:pointer;transition:transform .15s,background .15s}.btn:hover{background:#234477;transform:translateY(-1px)}.secure{display:flex;align-items:center;justify-content:center;gap:7px;margin:19px 0 0;color:#8b96a8;font-size:12px}.secure b{color:#334c79}.error{padding:11px 13px;border-radius:10px;background:#fff0f0;color:#a12c2c;font-size:13px;margin:0 0 12px}.closed{text-align:center;padding:24px;color:#68758a}.footer{text-align:center;color:#9aa4b3;font-size:11px;margin-top:16px}@media(max-width:480px){body{padding:16px}.merchant{padding:22px 20px 18px}.body{padding:23px 20px 25px}.title{font-size:23px}}
    
        /* Quiet, trustworthy checkout styling */
        body{background:#f4f7f4;color:#17291f}
        .top .mark{background:#1b5b3d}
        .card{border-color:#e1e8e2;border-radius:18px;box-shadow:0 12px 36px rgba(22,45,32,.07)}
        .merchant{border-bottom-color:#e6ece7}
        .amount{border-color:#e1e8e2;background:#f5f8f5}
        .field input:focus{border-color:#19734f;box-shadow:0 0 0 3px rgba(25,115,79,.12)}
        .btn{background:#19734f;border-radius:10px;box-shadow:none}
        .btn:hover{background:#12583c;transform:none}
        .secure b{color:#176344}
        .error{background:#fff4f2;color:#962f27}
        @media(prefers-reduced-motion:reduce){.btn{transition:none}}
    </style>
    <link rel="stylesheet" href="{{ \App\Support\Assets::url('css/liquid-glass.css') }}">
</head>
<body class="payment-link-page">
<div class="shell">
    <div class="top"><span class="mark"><img src="{{ asset('img/logo.svg') }}" width="34" height="34" alt=""></span><strong class="brand-word">ARTHIX<em>PAY</em></strong><span class="secure-label">Secure checkout</span></div>
    <main class="card">
        <header class="merchant"><small>Payment request from</small><h1>{{ $link->business->name }}</h1></header>
        <section class="body">
            <p class="eyebrow">Payment details</p><h2 class="title">{{ $link->title }}</h2>
            @if ($link->description)<p class="desc">{{ $link->description }}</p>@endif
            @if ($available)
                <form method="post" action="{{ route('payment-link.start', $link->public_id) }}">
                    @csrf
                    @if (! $link->allow_custom_amount)
                        <div class="amount"><label>AMOUNT TO PAY</label><strong>Rs {{ number_format($link->amount / 100, 2) }}</strong></div>
                    @else
                        <div class="field"><label for="amount">Enter amount (NPR)</label><input id="amount" name="amount" type="number" min="{{ $link->minimum_amount ? $link->minimum_amount / 100 : 1 }}" max="{{ $link->maximum_amount ? $link->maximum_amount / 100 : 1000000 }}" step="0.01" placeholder="Enter amount" value="{{ old('amount') }}" required></div>
                    @endif
                    @if ($link->collect_customer)
                        <div class="field"><label for="customer_name">Your name</label><input id="customer_name" name="customer_name" maxlength="120" value="{{ old('customer_name') }}" placeholder="Full name" required></div>
                    @endif
                    <div class="field"><label for="customer_email">Email <span style="font-weight:400;color:#8490a3">· optional</span></label><input id="customer_email" name="customer_email" type="email" maxlength="150" value="{{ old('customer_email') }}" placeholder="you@example.com"></div>
                    <div class="field"><label for="customer_phone">Phone <span style="font-weight:400;color:#8490a3">· optional</span></label><input id="customer_phone" name="customer_phone" type="tel" maxlength="30" value="{{ old('customer_phone') }}" placeholder="+977 98XXXXXXXX"></div>
                    @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
                    <button class="btn" type="submit">Continue to payment <span aria-hidden="true">→</span></button>
                </form>
                <script>
                    (function () {
                        var form = document.currentScript.previousElementSibling;
                        var started = false;
                        function warm() {
                            if (started) return;
                            started = true;
                            fetch(@json(route('payment-link.warm', $link->public_id)), {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value, 'Accept': 'application/json' }
                            }).catch(function () {});
                        }
                        form.addEventListener('focusin', warm, { once: true });
                        form.addEventListener('pointerdown', warm, { once: true });
                    })();
                </script>
            @else
                <div class="closed">This payment link is no longer available. Please contact the merchant for a new link.</div>
            @endif
            <p class="secure"><span>♢</span> Secure payment powered by <b>ARTHIXPAY</b></p>
        </section>
    </main>
    <p class="footer">Never share your banking password or PIN with anyone.</p>
</div>
</body>
</html>
