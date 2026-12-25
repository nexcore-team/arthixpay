<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $problem ? $link->title.' — '.$business->name : 'Pay '.$business->name.' — '.$link->title }}</title>
    <meta name="description" content="Pay {{ $business->name }} securely with any Fonepay-enabled app.">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <meta name="theme-color" content="#0b1b3f">
    <style>
        :root {
            --ink: #0b1b3f;
            --muted: #64748b;
            --line: #e5eaf0;
            --bg: #f4f6fb;
            --accent: #2554ff;
            --accent-soft: #e9efff;
            --green: #45b36b;
            --danger: #b42318;
            --danger-soft: #fdecec;
            --radius: 20px;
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
            width: 100%;
            max-width: 440px;
            padding: 30px 26px 24px;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            background: #fff;
            box-shadow: 0 24px 60px -28px rgb(16 23 42 / .28);
            animation: fadeIn 300ms ease-out;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
        .logo {
            display: inline-flex; align-items: center; justify-content: center;
            width: 46px; height: 46px; margin-bottom: 12px;
            border-radius: 13px; background: var(--accent-soft); color: var(--accent);
            font: 700 18px/1 Figtree, system-ui, sans-serif;
        }
        .merchant { color: var(--muted); font-size: 13px; font-weight: 600; }
        .title { margin-top: 4px; color: var(--ink); font: 600 24px/1.25 "Bricolage Grotesque", Figtree, system-ui, sans-serif; letter-spacing: -.01em; overflow-wrap: anywhere; }
        .desc { margin-top: 8px; color: var(--muted); font-size: 14.5px; overflow-wrap: anywhere; white-space: pre-line; }
        .test-badge {
            display: inline-flex; align-items: center; gap: 6px; margin-top: 12px; padding: 3px 11px;
            border: 1px solid #e9d5ff; border-radius: 999px; background: #f5f3ff; color: #7c3aed;
            font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
        }
        .amount { margin-top: 16px; color: var(--ink); font: 700 36px/1.2 "Bricolage Grotesque", Figtree, system-ui, sans-serif; letter-spacing: -.02em; }
        .box { margin-top: 16px; padding: 13px 15px; border-radius: 12px; font-size: 14px; font-weight: 600; line-height: 1.45; }
        .box.bad { background: var(--danger-soft); color: var(--danger); }
        .hint { margin-top: 12px; color: var(--muted); font-size: 13.5px; }
        .pay-form { display: grid; gap: 14px; margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--line); }
        .amt-box label { display: block; margin-bottom: 6px; color: var(--muted); font-size: 12px; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; }
        .amt-row { display: flex; align-items: center; gap: 10px; padding: 0 16px; border: 1px solid var(--line); border-radius: 13px; background: #fff; }
        .amt-row:focus-within { border-color: var(--accent); box-shadow: 0 0 0 4px rgb(37 84 255 / .14); }
        .amt-row span { color: var(--muted); font-weight: 600; font-size: 18px; }
        .amt-row input { flex: 1; min-width: 0; height: 58px; padding: 0; border: 0; outline: 0; background: transparent; color: var(--ink); font: 700 28px/1 "Bricolage Grotesque", Figtree, system-ui, sans-serif; }
        .amt-row input::placeholder { color: #b6c0cd; }
        .amt-hint { margin-top: 6px; color: var(--muted); font-size: 12.5px; }
        .fields { display: grid; gap: 12px; }
        .field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .field label { display: block; margin-bottom: 5px; color: var(--ink); font-size: 13px; font-weight: 600; }
        .field label span { color: var(--danger); }
        .field input { width: 100%; height: 44px; padding: 0 13px; border: 1px solid var(--line); border-radius: 11px; background: #fff; color: var(--ink); font: inherit; font-size: 14.5px; outline: 0; }
        .field input:focus { border-color: var(--accent); box-shadow: 0 0 0 4px rgb(37 84 255 / .14); }
        .field input[aria-invalid="true"], .amt-row input[aria-invalid="true"] { border-color: var(--danger); }
        .paywith { color: var(--muted); font-size: 11px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; }
        .method { display: inline-flex; align-items: center; gap: 8px; justify-self: start; padding: 7px 13px 7px 9px; border: 1px solid #9ad9cd; border-radius: 10px; background: #fff; color: var(--ink); font-size: 13.5px; font-weight: 600; }
        .method img { width: 26px; height: 26px; object-fit: contain; border-radius: 6px; }
        .pay { display: grid; place-items: center; min-height: 50px; padding: 8px 16px; border: 0; border-radius: 12px; background: var(--green); color: #fff; font: 600 16px/1.2 Figtree, system-ui, sans-serif; cursor: pointer; transition: background-color .15s, transform .1s; }
        .pay:hover { background: #3a9f5d; }
        .pay:active { transform: translateY(1px); }
        .pay:focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
        .secure { color: var(--muted); font-size: 12.5px; text-align: center; }
        .meta { margin-top: 20px; padding-top: 14px; border-top: 1px solid var(--line); color: var(--muted); font-size: 12.5px; text-align: center; }
        .meta b { color: var(--accent); letter-spacing: .04em; }
        @media (max-width: 480px) {
            body { padding: 14px; }
            .card { padding: 24px 18px 20px; }
            .title { font-size: 22px; }
            .amount { font-size: 31px; }
            .field-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<main class="card">
    <div class="logo" aria-hidden="true">{{ mb_strtoupper(mb_substr($business->name, 0, 1)) }}</div>
    <p class="merchant">{{ $business->name }}</p>
    <h1 class="title">{{ $link->title }}</h1>

    @if ($problem)
        <div class="box bad" role="alert">{{ $problem }}</div>
        <p class="hint">Please ask {{ $business->name }} for a new payment link.</p>
    @else
        @if ($link->description)<p class="desc">{{ $link->description }}</p>@endif
        @if ($mode === 'test')<p class="test-badge">Test mode · no real money is taken</p>@endif

        @if ($link->amount_type === 'fixed')
            <p class="amount">Rs. {{ $amountRupees }}</p>
        @endif

        @if ($blocked)
            <div class="box bad" role="alert">{{ $blocked }}</div>
            <p class="hint">The store can't take payments right now. Please try again later or contact the store.</p>
        @else
            @if ($errors->any())
                <div class="box bad" role="alert">{{ $errors->first() }}</div>
            @endif

            @php
                $showDetails = $link->collect_address || $link->prefill_name || $link->prefill_phone || $link->prefill_email;
                $needName = $link->collect_address;
            @endphp

            <form class="pay-form" method="post" action="{{ route('payment-link.pay', $link->code) }}">
                @csrf

                @if ($link->amount_type === 'customer')
                    <div class="amt-box">
                        <label for="amount">Amount you want to pay</label>
                        <div class="amt-row">
                            <span>Rs.</span>
                            <input id="amount" name="amount" type="number" inputmode="decimal" step="0.01" min="{{ $minRupees !== null ? $minRupees : '1' }}" @if ($maxRupees !== null) max="{{ $maxRupees }}" @endif value="{{ old('amount') }}" placeholder="0.00" required @error('amount') aria-invalid="true" @enderror>
                        </div>
                        <p class="amt-hint">
                            @if ($minRupees !== null && $maxRupees !== null)
                                Enter between Rs. {{ $minRupees }} and Rs. {{ $maxRupees }}.
                            @elseif ($minRupees !== null)
                                Minimum Rs. {{ $minRupees }}.
                            @elseif ($maxRupees !== null)
                                Maximum Rs. {{ $maxRupees }}.
                            @else
                                Enter any amount of Rs. 1 or more.
                            @endif
                        </p>
                    </div>
                @else
                    <input type="hidden" name="amount" value="{{ $link->amountRupees() }}">
                @endif

                @if ($showDetails)
                    <div class="fields">
                        <div class="field">
                            <label for="name">Your name @if ($needName)<span>*</span>@endif</label>
                            <input id="name" name="name" type="text" maxlength="120" value="{{ old('name', $link->prefill_name) }}" placeholder="Full name" autocomplete="name" @if ($needName) required @endif @error('name') aria-invalid="true" @enderror>
                        </div>
                        <div class="field-row">
                            <div class="field">
                                <label for="phone">Phone</label>
                                <input id="phone" name="phone" type="tel" maxlength="30" value="{{ old('phone', $link->prefill_phone) }}" placeholder="98XXXXXXXX" autocomplete="tel" @error('phone') aria-invalid="true" @enderror>
                            </div>
                            <div class="field">
                                <label for="email">Email</label>
                                <input id="email" name="email" type="email" maxlength="120" value="{{ old('email', $link->prefill_email) }}" placeholder="you@example.com" autocomplete="email" @error('email') aria-invalid="true" @enderror>
                            </div>
                        </div>
                        @if ($link->collect_address)
                            <div class="field">
                                <label for="address">Address <span>*</span></label>
                                <input id="address" name="address" type="text" maxlength="255" value="{{ old('address') }}" placeholder="Ward, street, city" autocomplete="street-address" required @error('address') aria-invalid="true" @enderror>
                            </div>
                        @endif
                    </div>
                @endif

                <p class="paywith">Pay with</p>
                <div class="method"><img src="{{ asset('img/providers/fonepay.webp') }}" width="26" height="26" alt=""><span>Fonepay</span></div>
                <button class="pay" type="submit">Pay @if ($link->amount_type === 'fixed' && $amountRupees !== null)Rs. {{ $amountRupees }}@endif</button>
                <p class="secure">You'll scan a Fonepay QR on the next secure page.</p>
            </form>
        @endif

        <p class="meta">
            @if ($link->expires_at)Pay before {{ \App\Support\Format::date($link->expires_at, 'j M Y, g:i a') }}. @endif
            Secured by <b>ARTHIXPAY</b>
        </p>
    @endif
</main>

@if (! $problem && ! $blocked)
    <script>
        // Sign in to Fonepay while the customer reads this page, so the QR opens faster.
        (function () {
            var meta = document.querySelector('meta[name="csrf-token"]');
            if (!meta || !window.fetch) return;
            fetch(@json(route('payment-link.warm', $link->code)), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': meta.content, 'Accept': 'application/json' },
                credentials: 'same-origin',
                keepalive: true
            }).catch(function () {});
        })();
    </script>
@endif
</body>
</html>
