<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $business->name }} — Pay Rs. {{ $amount }} | ARTHIXPAY</title>
    <meta name="description" content="Secure checkout by ARTHIXPAY. Pay {{ $business->name }} with any Fonepay-enabled app.">
    <link rel="icon" href="{{ asset('img/favicon.svg') }}" type="image/svg+xml">
    <meta name="theme-color" content="#f5f6f8">
    @if ($tx->status === 'pending' && ! $walletError)
        <link rel="preload" as="script" href="{{ asset('js/qrcode.min.js') }}">
    @endif
    <style>
        @font-face {
            font-family: "Figtree"; src: url("{{ asset('fonts/figtree.woff2') }}") format("woff2");
            font-weight: 300 900; font-style: normal; font-display: swap;
        }
        @font-face {
            font-family: "Bricolage Grotesque"; src: url("{{ asset('fonts/bricolage.woff2') }}") format("woff2");
            font-weight: 200 800; font-style: normal; font-display: swap;
        }
        :root {
            --ink: #0b1b33;
            --ink-soft: #334155;
            --muted: #64748b;
            --faint: #94a3b8;
            --line: #e5e9f0;
            --line-soft: #eef1f5;
            --bg: #f5f6f8;
            --accent: #2554ff;
            --accent-soft: #eef3ff;
            --amber: #b45309;
            --amber-dot: #f59e0b;
            --green: #16a34a;
            --green-soft: #e9f9ef;
            --danger: #b42318;
            --danger-soft: #fdecec;
            --display: "Bricolage Grotesque", Figtree, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            --sans: Figtree, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        [hidden] { display: none !important; }
        html { -webkit-font-smoothing: antialiased; text-size-adjust: 100%; }
        body {
            font-family: var(--sans);
            background: var(--bg);
            color: var(--ink);
            min-height: 100vh;
            line-height: 1.5;
            display: flex;
            flex-direction: column;
        }
        .co-page { flex: 1; background: #fff; }
        button, input { font: inherit; color: inherit; }
        button { appearance: none; -webkit-appearance: none; }
        a { color: inherit; }
        .sr-only {
            position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
            overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
        }

        /* Header ---------------------------------------------------------- */
        .co-head {
            background: #fff;
            border-bottom: 1px solid var(--line-soft);
        }
        .co-head-in {
            max-width: 1080px;
            min-height: 64px;
            margin: 0 auto;
            padding: 0 22px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .co-back {
            width: 34px; height: 34px;
            display: inline-flex; align-items: center; justify-content: center;
            border: 0; background: transparent; border-radius: 9px;
            color: var(--ink); cursor: pointer; text-decoration: none;
            transition: background-color 150ms;
        }
        .co-back:hover { background: #f1f4f9; }
        .co-avatar {
            width: 36px; height: 36px;
            flex: 0 0 36px;
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 10px;
            background: linear-gradient(145deg, #16284f, #0b1b33);
            color: #fff;
            font-weight: 800;
            font-size: 16px;
            line-height: 1;
            letter-spacing: -0.02em;
        }
        .co-merchant {
            font-size: 17px;
            font-weight: 700;
            color: var(--ink);
            letter-spacing: -0.01em;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .co-lang {
            margin-left: auto;
            flex: 0 0 auto;
            display: inline-flex;
            padding: 3px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: #fff;
        }
        .co-lang button {
            min-width: 38px;
            height: 28px;
            padding: 0 10px;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
            line-height: 1;
            cursor: pointer;
            transition: background-color 150ms, color 150ms;
        }
        .co-lang button.is-on {
            background: #eef2f7;
            color: var(--ink);
            box-shadow: 0 1px 2px rgba(15, 23, 42, .06);
        }
        .co-lang button:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

        /* Hero ------------------------------------------------------------ */
        .co-hero {
            background: var(--bg);
            text-align: center;
            padding: 34px 16px 26px;
        }
        .co-order {
            font-size: 13.5px;
            font-weight: 500;
            color: var(--muted);
            letter-spacing: .01em;
        }
        .co-amount {
            margin-top: 4px;
            font-family: var(--display);
            font-size: 38px;
            font-weight: 700;
            line-height: 1.15;
            letter-spacing: -0.02em;
            color: var(--ink);
        }
        .co-expire {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 15px;
            padding: 8px 18px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: #fff;
            color: var(--ink-soft);
            font-size: 13px;
            font-weight: 500;
            box-shadow: 0 4px 14px rgba(15, 23, 42, .06);
        }
        .co-expire svg { width: 15px; height: 15px; color: var(--muted); flex: 0 0 auto; }
        .co-expire b { font-weight: 700; color: var(--ink); font-variant-numeric: tabular-nums; }
        .co-hero.is-qr {
            padding: 25px 16px 23px;
        }
        .co-hero.is-qr .co-order,
        .co-hero.is-qr .co-amount {
            display: none;
        }
        .co-hero.is-qr .co-expire {
            margin-top: 0;
        }
        .co-test {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 12px;
            padding: 3px 11px;
            border: 1px solid #e9d5ff;
            border-radius: 999px;
            background: #f5f3ff;
            color: #7c3aed;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        /* White content panel --------------------------------------------- */
        .co-panel {
            background: #fff;
            padding: 4px 0 0;
            flex: 1;
        }
        .co-wrap {
            max-width: 620px;
            margin: 0 auto;
            padding: 22px 22px 8px;
        }
        .co-sec {
            display: flex;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: var(--ink);
            margin: 4px 0 13px;
        }
        .co-sec small {
            font-size: 13px;
            font-weight: 500;
            color: var(--muted);
            letter-spacing: 0;
        }
        .co-sec-method { margin-top: 28px; }

        /* Contact details -------------------------------------------------- */
        .co-inputs {
            border: 1px solid var(--line);
            border-radius: 14px;
            background: #fff;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .03);
        }
        .co-input { display: block; border-top: 1px solid var(--line-soft); }
        .co-input:first-child { border-top: 0; }
        .co-input:focus-within {
            background: #f8faff;
            box-shadow: inset 0 0 0 1.5px rgba(37, 84, 255, .55);
        }
        .co-input input {
            width: 100%;
            height: 52px;
            padding: 0 18px;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--ink);
            font-size: 15.5px;
            font-weight: 500;
        }
        .co-input input::placeholder { color: var(--faint); opacity: 1; }

        .co-save {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            margin: 15px 2px 0;
            cursor: pointer;
            position: relative;
            width: fit-content;
            max-width: 100%;
        }
        .co-save-input {
            position: absolute;
            width: 1px; height: 1px;
            opacity: 0;
            pointer-events: none;
        }
        .co-check {
            width: 18px; height: 18px;
            flex: 0 0 18px;
            margin-top: 1px;
            border: 1.5px solid #cbd5e1;
            border-radius: 4px;
            background: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 150ms, border-color 150ms;
        }
        .co-check svg {
            width: 12px; height: 12px;
            color: #fff;
            opacity: 0;
            transition: opacity 120ms;
        }
        .co-save-input:checked + .co-check { background: var(--accent); border-color: var(--accent); }
        .co-save-input:checked + .co-check svg { opacity: 1; }
        .co-save-input:focus-visible + .co-check { outline: 2px solid var(--accent); outline-offset: 2px; }
        .co-save-text b {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--ink-soft);
            line-height: 1.35;
        }
        .co-save-text small {
            display: block;
            margin-top: 2px;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--muted);
        }

        /* Payment method card ---------------------------------------------- */
        .co-method {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            border: 1.5px solid var(--line);
            border-radius: 14px;
            background: #fff;
            text-align: left;
            cursor: pointer;
            transition: border-color 150ms, box-shadow 150ms, background-color 150ms;
        }
        .co-method:hover {
            border-color: rgba(37, 84, 255, .6);
            box-shadow: 0 0 0 4px rgba(37, 84, 255, .07);
        }
        .co-method:focus-visible { outline: 3px solid rgba(37, 84, 255, .4); outline-offset: 2px; }
        .co-method-logo {
            width: 44px; height: 44px;
            flex: 0 0 44px;
            display: inline-flex; align-items: center; justify-content: center;
            border: 1px solid var(--line);
            border-radius: 11px;
            background: #fff;
        }
        .co-method-logo img { width: 26px; height: 26px; object-fit: contain; display: block; }
        .co-method-text { min-width: 0; flex: 1; }
        .co-method-text b {
            display: block;
            font-size: 15.5px;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.3;
        }
        .co-method-text small {
            display: block;
            margin-top: 2px;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--muted);
        }
        .co-method-badge {
            flex: 0 0 auto;
            padding: 4px 9px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #f8fafc;
            color: var(--ink-soft);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .04em;
        }
        .co-method[disabled] { opacity: .65; cursor: progress; }

        .co-alert {
            margin: 0 0 16px;
            padding: 13px 15px;
            border-radius: 12px;
            background: var(--danger-soft);
            color: var(--danger);
            font-size: 14px;
            font-weight: 600;
            line-height: 1.45;
        }

        /* QR step ----------------------------------------------------------- */
        .co-qr-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
        .co-pill-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 8px 14px 8px 10px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: #fff;
            color: var(--ink);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .03);
            transition: border-color 150ms, background-color 150ms;
        }
        .co-pill-link:hover { border-color: #cbd5e1; background: #f8fafc; }
        .co-pill-link svg { width: 15px; height: 15px; }
        .co-qr-amt {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 14px;
            color: var(--ink);
            white-space: nowrap;
        }
        .co-qr-amt img { width: 19px; height: 19px; object-fit: contain; display: block; }
        .co-qr-amt b { font-weight: 700; font-variant-numeric: tabular-nums; }

        .co-qr-card {
            border: 1px solid var(--line);
            border-radius: 18px;
            background: #fff;
            padding: 26px 20px 22px;
            text-align: center;
            box-shadow: 0 18px 44px -30px rgba(15, 23, 42, .28);
        }
        .co-scan-title {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: var(--ink);
            margin-bottom: 18px;
        }
        .co-qr-frame {
            display: inline-flex;
            padding: 14px;
            border-radius: 18px;
            background: #f2f4f7;
        }
        .co-qr {
            width: 224px; height: 224px;
            padding: 8px;
            border-radius: 10px;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            line-height: 0;
        }
        .co-qr img, .co-qr canvas {
            width: 208px; height: 208px;
            display: block;
        }
        .co-waiting {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 18px;
            color: var(--amber);
            font-size: 14px;
            font-weight: 600;
        }
        .co-dot {
            width: 7px; height: 7px;
            flex: 0 0 7px;
            border-radius: 50%;
            background: var(--amber-dot);
            animation: coPulse 1.3s ease-in-out infinite;
        }
        @keyframes coPulse {
            0%, 100% { opacity: .35; transform: scale(.85); }
            50% { opacity: 1; transform: scale(1); }
        }
        .co-qr-expiry {
            margin-top: 5px;
            color: var(--muted);
            font-size: 12.5px;
            font-weight: 500;
        }
        .co-qr-expiry b { color: var(--ink-soft); font-weight: 700; font-variant-numeric: tabular-nums; }
        .co-link-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 13px;
            padding: 6px 9px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--ink-soft);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: color 150ms, background-color 150ms;
        }
        .co-link-btn:hover { color: var(--accent); background: var(--accent-soft); }
        .co-link-btn:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        .co-link-btn svg { width: 14px; height: 14px; flex: 0 0 auto; }
        .co-link-btn.is-loading svg { animation: coSpin 900ms linear infinite; }
        @keyframes coSpin { to { transform: rotate(360deg); } }
        .co-qr-actions {
            margin-top: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }
        .co-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 0 18px;
            border: 1px solid var(--line);
            border-radius: 11px;
            background: #fff;
            color: var(--ink);
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.2;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .03);
            transition: border-color 150ms, background-color 150ms, color 150ms;
        }
        .co-btn:hover { border-color: #cbd5e1; background: #f8fafc; }
        .co-btn:focus-visible { outline: 3px solid rgba(37, 84, 255, .4); outline-offset: 2px; }
        .co-btn svg { width: 15px; height: 15px; flex: 0 0 auto; }
        .co-btn-test {
            border-style: dashed;
            border-color: #ddd6fe;
            background: #faf5ff;
            color: #6d28d9;
            min-height: 38px;
            font-size: 13px;
        }
        .co-btn-test:hover { border-color: #c4b5fd; background: #f3e8ff; color: #5b21b6; }
        .co-btn.is-strong {
            border-color: transparent;
            background: var(--accent);
            color: #fff;
        }
        .co-btn.is-strong:hover { background: #1e47e6; color: #fff; }
        .co-sim { display: inline-flex; }

        .co-scan-hint {
            margin-top: 18px;
            color: var(--muted);
            font-size: 12.5px;
            font-weight: 500;
        }
        .co-apps-wrap {
            width: 100%;
            overflow-x: auto;
            margin-top: 10px;
            padding: 2px 0 4px;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .co-apps-wrap::-webkit-scrollbar { display: none; }
        .co-apps {
            list-style: none;
            display: flex;
            gap: 8px;
            width: max-content;
            margin: 0 auto;
            padding: 0 2px;
        }
        .co-apps li {
            width: 54px; height: 40px;
            flex: 0 0 54px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--line-soft);
            border-radius: 11px;
            background: #fff;
        }
        .co-apps img { width: 26px; height: 26px; object-fit: contain; display: block; }

        .co-ref {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 20px;
            color: var(--muted);
            font-size: 12px;
            letter-spacing: .02em;
        }
        .co-copy {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px; height: 26px;
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: var(--faint);
            cursor: pointer;
            transition: color 150ms, background-color 150ms;
        }
        .co-copy:hover { color: var(--accent); background: var(--accent-soft); }
        .co-copy:focus-visible { outline: 2px solid var(--accent); outline-offset: 1px; }
        .co-copy svg { width: 14px; height: 14px; }
        .co-copy .co-ic-check { display: none; }
        .co-copy.is-copied { color: var(--green); background: var(--green-soft); }
        .co-copy.is-copied .co-ic-copy { display: none; }
        .co-copy.is-copied .co-ic-check { display: block; }

        /* Result states ----------------------------------------------------- */
        .co-state {
            text-align: center;
            padding-top: 12px;
            padding-bottom: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .co-state-icon {
            width: 60px; height: 60px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            font-size: 26px;
            font-weight: 800;
            line-height: 1;
        }
        .co-state-icon svg { width: 28px; height: 28px; }
        .co-state-icon.is-ok { background: var(--green-soft); color: var(--green); }
        .co-state-icon.is-bad { background: var(--danger-soft); color: var(--danger); }
        .co-state-icon.is-warn { background: #fef7e0; color: #a16207; }
        .co-state-title {
            font-family: var(--display);
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--ink);
        }
        .co-state-text {
            margin-top: 8px;
            color: var(--muted);
            font-size: 14px;
            font-weight: 500;
        }
        .co-state-text b { color: var(--ink); font-weight: 700; }
        .co-state .co-alert { margin: 14px auto 0; max-width: 460px; text-align: left; }
        .co-state-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        /* Footer ------------------------------------------------------------- */
        .co-foot {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 22px 16px 36px;
            color: var(--muted);
            font-size: 12.5px;
        }
        .co-secure { display: inline-flex; align-items: center; gap: 6px; }
        .co-secure svg { width: 13px; height: 13px; color: var(--faint); }
        .co-secure b { color: var(--ink); font-weight: 800; letter-spacing: .01em; }
        .co-sep { color: #cbd5e1; }
        .co-foot a { text-decoration: none; color: var(--muted); transition: color 150ms; }
        .co-foot a:hover { color: var(--ink); text-decoration: underline; }

        @media (max-width: 560px) {
            .co-head-in { min-height: 60px; padding: 0 14px; gap: 10px; }
            .co-avatar { width: 34px; height: 34px; flex-basis: 34px; font-size: 15px; }
            .co-merchant { font-size: 16px; }
            .co-hero { padding: 26px 16px 22px; }
            .co-amount { font-size: 33px; }
            .co-wrap { padding: 18px 16px 8px; }
            .co-sec { font-size: 17px; }
            .co-input input { font-size: 16px; height: 50px; }
            .co-qr-card { padding: 22px 14px 18px; border-radius: 16px; }
            .co-qr-frame { padding: 13px; border-radius: 16px; }
            .co-qr { width: 196px; height: 196px; }
            .co-qr img, .co-qr canvas { width: 180px; height: 180px; }
            .co-pill-link { padding: 8px 12px 8px 8px; font-size: 12.5px; }
            .co-state-title { font-size: 22px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .co-dot { animation: none; }
            .co-link-btn.is-loading svg { animation: none; }
        }
    </style>
</head>
<body>
@php
    $isPending = $tx->status === 'pending';
    $blocked = $isPending && $walletError !== null;
    $paid = $tx->status === 'paid';
    $waiting = $isPending && ! $blocked;
    $state = match ($tx->status) {
        'expired' => ['paymentExpired', 'paymentExpiredHint', 'is-warn'],
        'failed' => ['paymentFailed', 'paymentFailedHint', 'is-bad'],
        'review' => ['paymentReview', 'paymentReviewHint', 'is-warn'],
        default => ['notCompleted', 'notCompletedHint', 'is-warn'],
    };
    $showQrStep = $waiting && $showQr;
    $showDetailsStep = $waiting && ! $showQr;
    $initials = mb_strtoupper(mb_substr($business->name, 0, 1));
@endphp

<header class="co-head">
    <div class="co-head-in">
        @if ($tx->return_url)
            <a class="co-back" href="{{ $tx->return_url }}" aria-label="Back to {{ $business->name }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
        @else
            <button type="button" class="co-back" data-back aria-label="Back">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
            </button>
        @endif
        <span class="co-avatar" aria-hidden="true">{{ $initials }}</span>
        <span class="co-merchant">{{ $business->name }}</span>
        <div class="co-lang" role="group" aria-label="Language">
            <button type="button" data-lang="en" class="is-on" aria-pressed="true">EN</button>
            <button type="button" data-lang="ne" aria-pressed="false">ने</button>
        </div>
    </div>
</header>

<main class="co-page">
    <section class="co-hero{{ $showQrStep ? ' is-qr' : '' }}">
        <p class="co-order"><span data-i18n="order">Order</span> #{{ $tx->reference }}</p>
        <p class="co-amount"><span data-i18n="currency">Rs.</span> {{ $amount }}</p>
        @if ($waiting)
            <p class="co-expire">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <span><span data-i18n="expiresIn">Expires in</span> <b id="expireText">0:00</b></span>
            </p>
        @endif
        @if ($tx->mode === 'test')
            <p class="co-test"><span data-i18n="testMode">Test mode</span> &middot; <span data-i18n="testNote">no real money is taken</span></p>
        @endif
    </section>

    @if ($blocked)
        <section class="co-panel">
            <div class="co-wrap co-state">
                <div class="co-state-icon is-bad" aria-hidden="true">!</div>
                <h1 class="co-state-title" data-i18n="paymentUnavailable">Payment unavailable</h1>
                <div class="co-alert" role="alert">{{ $walletError }}</div>
                <p class="co-state-text" data-i18n="blockedHint">The store can't take payments right now. Please try again later or contact the store.</p>
                <div class="co-state-actions">
                    <a class="co-btn is-strong" href="{{ route('checkout', $tx->reference) }}"><span data-i18n="tryAgain">Try again</span></a>
                    @if ($tx->return_url)
                        <a class="co-btn" href="{{ $tx->return_url }}"><span data-i18n="backToStore">Back to store</span></a>
                    @endif
                </div>
            </div>
        </section>
    @elseif ($paid)
        <section class="co-panel">
            <div class="co-wrap co-state">
                <div class="co-state-icon is-ok" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                </div>
                <h1 class="co-state-title" data-i18n="paymentSuccess">Payment successful</h1>
                <p class="co-state-text"><span data-i18n="paymentReceived">We received</span> <b><span data-i18n="currency">Rs.</span> {{ $amount }}</b>.</p>
                @if ($tx->return_url)
                    <p class="co-state-text" data-i18n="returning">Returning you to the store...</p>
                    <div class="co-state-actions">
                        <a class="co-btn is-strong" href="{{ $tx->return_url }}"><span data-i18n="backToStore">Back to store</span></a>
                    </div>
                @else
                    <p class="co-state-text" data-i18n="closePage">You can close this page.</p>
                @endif
            </div>
        </section>
    @elseif (! $isPending)
        <section class="co-panel">
            <div class="co-wrap co-state">
                <div class="co-state-icon {{ $state[2] }}" aria-hidden="true">!</div>
                <h1 class="co-state-title" data-i18n="{{ $state[0] }}">{{ $tx->status === 'expired' ? 'Payment expired' : ($tx->status === 'failed' ? 'Payment failed' : ($tx->status === 'review' ? 'Payment under review' : 'Payment not completed')) }}</h1>
                <p class="co-state-text" data-i18n="{{ $state[1] }}">Go back to the store and try again.</p>
                <div class="co-state-actions">
                    @if ($tx->return_url)
                        <a class="co-btn is-strong" href="{{ $tx->return_url }}"><span data-i18n="backToStore">Back to store</span></a>
                    @endif
                </div>
            </div>
        </section>
    @else
        <section class="co-panel">
            <div class="co-wrap">
                {{-- Step 1: contact details + payment method --}}
                <div id="step-details" @if ($showQrStep) hidden @endif>
                    @if ($errors->any())
                        <div class="co-alert" role="alert">{{ $errors->first() }}</div>
                    @endif
                    <form method="POST" action="{{ route('checkout.open', $tx->reference) }}" id="co-details-form">
                        @csrf
                        <h2 class="co-sec"><span data-i18n="contactDetails">Contact details</span> <small data-i18n="optionalReceipt">Optional, for your receipt</small></h2>
                        <div class="co-inputs">
                            <label class="co-input">
                                <span class="sr-only" data-i18n="mobileNumber">Mobile number</span>
                                <input type="tel" name="phone" id="co-phone" maxlength="30" inputmode="tel" autocomplete="tel" placeholder="Mobile number" data-i18n-ph="mobileNumber" value="{{ old('phone', $tx->customer_phone) }}">
                            </label>
                            <label class="co-input">
                                <span class="sr-only" data-i18n="fullName">Full name</span>
                                <input type="text" name="name" id="co-name" maxlength="120" autocomplete="name" placeholder="Full name" data-i18n-ph="fullName" value="{{ old('name', $tx->customer) }}">
                            </label>
                            <label class="co-input">
                                <span class="sr-only" data-i18n="emailAddress">Email address</span>
                                <input type="email" name="email" id="co-email" maxlength="120" autocomplete="email" placeholder="Email address" data-i18n-ph="emailAddress" value="{{ old('email', $tx->customer_email) }}">
                            </label>
                        </div>
                        <label class="co-save" for="co-save">
                            <input type="checkbox" class="co-save-input" id="co-save" name="save" value="1">
                            <span class="co-check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                            </span>
                            <span class="co-save-text">
                                <b data-i18n="saveInfo">Save my info for faster checkout</b>
                                <small data-i18n="saveInfoHint">We'll use this information to prefill future checkouts.</small>
                            </span>
                        </label>

                        <h2 class="co-sec co-sec-method" data-i18n="paymentMethod">Payment method</h2>
                        <button type="submit" class="co-method" id="co-method-btn">
                            <span class="co-method-logo"><img src="{{ asset('img/providers/fonepay.webp') }}" width="26" height="26" alt=""></span>
                            <span class="co-method-text">
                                <b data-i18n="payWithFonepay">Pay with Fonepay</b>
                                <small data-i18n="payWithFonepayHint">Scan with any supported mobile banking app</small>
                            </span>
                            <span class="co-method-badge" data-i18n="qr">QR</span>
                        </button>
                    </form>
                </div>

                {{-- Step 2: Fonepay QR --}}
                <div id="step-qr" @if (! $showQrStep) hidden @endif>
                    <div class="co-qr-top">
                        <a class="co-pill-link" href="{{ route('checkout', $tx->reference) }}">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                            <span data-i18n="otherMethods">Other payment methods</span>
                        </a>
                        <span class="co-qr-amt">
                            <img src="{{ asset('img/providers/fonepay.webp') }}" width="19" height="19" alt="">
                            <b><span data-i18n="currency">Rs.</span> {{ $amount }}</b>
                        </span>
                    </div>

                    <div class="co-qr-card">
                        <h2 class="co-scan-title" data-i18n="scanTitle">Scan to pay with Fonepay</h2>
                        <div class="co-qr-frame">
                            <div id="qr" class="co-qr" role="img" aria-label="Fonepay QR code"></div>
                        </div>

                        <p class="co-waiting" id="qr-state" role="status" aria-live="polite">
                            <span class="co-dot" aria-hidden="true"></span>
                            <span id="qr-waiting-text" data-i18n="waitingScan">Waiting for scan...</span>
                        </p>
                        <p class="co-qr-expiry"><span data-i18n="qrExpiresIn">QR expires in</span> <b id="qrExpireText">0:00</b></p>

                        <button type="button" class="co-link-btn" id="co-check">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11a8 8 0 0 0-14.9-3M4 4v4h4"/><path d="M4 13a8 8 0 0 0 14.9 3M20 20v-4h-4"/></svg>
                            <span data-i18n="checkStatus">Check payment status</span>
                        </button>

                        <div class="co-qr-actions">
                            <button type="button" class="co-btn" id="co-save-qr">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M7 11l5 5 5-5"/><path d="M5 20h14"/></svg>
                                <span data-i18n="saveQr">Save QR image</span>
                            </button>
                            @if ($tx->mode === 'test')
                                <form class="co-sim" method="POST" action="{{ route('checkout.simulate', $tx->reference) }}">
                                    @csrf
                                    <button type="submit" class="co-btn co-btn-test" data-i18n="simulate">Simulate payment (test only)</button>
                                </form>
                            @endif
                        </div>

                        <p class="co-scan-hint" data-i18n="scanHint">Scan with any bank or wallet app</p>
                        <div class="co-apps-wrap">
                            <ul class="co-apps" aria-label="Supported apps and banks">
                                @foreach ($providers as $provider)
                                    <li><img src="{{ asset('img/providers/'.$provider['logo'].'.webp') }}" width="24" height="24" alt="{{ $provider['name'] }}" title="{{ $provider['name'] }}" loading="lazy"></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="co-ref">
                    <span>{{ $tx->reference }}</span>
                    <button type="button" class="co-copy" data-copy="{{ $tx->reference }}" aria-label="Copy payment reference" title="Copy">
                        <svg class="co-ic-copy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
                        <svg class="co-ic-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                    </button>
                </div>
            </div>
        </section>
    @endif

    <footer class="co-foot">
        <span class="co-secure">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
            <span><span data-i18n="securedBy">Secured by</span> <b>ARTHIXPAY</b></span>
        </span>
        <span class="co-sep" aria-hidden="true">|</span>
        <a href="{{ route('terms') }}" data-i18n="terms">Terms</a>
        <span class="co-sep" aria-hidden="true">|</span>
        <a href="{{ route('privacy') }}" data-i18n="privacy">Privacy</a>
    </footer>
</main>

@if ($waiting)
    <script src="{{ asset('js/qrcode.min.js') }}"></script>
@endif
<script>
(function () {
    'use strict';

    var I18N = {
        order: { en: 'Order', ne: 'अर्डर' },
        currency: { en: 'Rs.', ne: 'रु.' },
        expiresIn: { en: 'Expires in', ne: 'म्याद बाँकी' },
        qrExpiresIn: { en: 'QR expires in', ne: 'QR म्याद बाँकी' },
        testMode: { en: 'Test mode', ne: 'टेस्ट मोड' },
        testNote: { en: 'no real money is taken', ne: 'वास्तविक पैसा लिइँदैन' },
        contactDetails: { en: 'Contact details', ne: 'सम्पर्क विवरण' },
        optionalReceipt: { en: 'Optional, for your receipt', ne: 'वैकल्पिक, रसिदको लागि' },
        mobileNumber: { en: 'Mobile number', ne: 'मोबाइल नम्बर' },
        fullName: { en: 'Full name', ne: 'पूरा नाम' },
        emailAddress: { en: 'Email address', ne: 'इमेल ठेगाना' },
        saveInfo: { en: 'Save my info for faster checkout', ne: 'छिटो चेकआउटका लागि मेरो जानकारी सुरक्षित गर्नुहोस्' },
        saveInfoHint: { en: 'We\'ll use this information to prefill future checkouts.', ne: 'आगामी चेकआउटमा यही जानकारी पहिले नै भरिनेछ।' },
        paymentMethod: { en: 'Payment method', ne: 'भुक्तानी विधि' },
        payWithFonepay: { en: 'Pay with Fonepay', ne: 'Fonepay मार्फत तिर्नुहोस्' },
        payWithFonepayHint: { en: 'Scan with any supported mobile banking app', ne: 'कुनै पनि समर्थित मोबाइल बैंकिङ एपबाट स्क्यान गर्नुहोस्' },
        qr: { en: 'QR', ne: 'QR' },
        otherMethods: { en: 'Other payment methods', ne: 'अन्य भुक्तानी विधि' },
        scanTitle: { en: 'Scan to pay with Fonepay', ne: 'Fonepay बाट तिर्न स्क्यान गर्नुहोस्' },
        waitingScan: { en: 'Waiting for scan...', ne: 'स्क्यानको प्रतीक्षामा...' },
        checkingStatus: { en: 'Checking payment status...', ne: 'भुक्तानी स्थिति जाँच हुँदैछ...' },
        checkStatus: { en: 'Check payment status', ne: 'भुक्तानी स्थिति जाँच गर्नुहोस्' },
        saveQr: { en: 'Save QR image', ne: 'QR तस्बिर सुरक्षित गर्नुहोस्' },
        simulate: { en: 'Simulate payment (test only)', ne: 'भुक्तानी सिमुलेट गर्नुहोस् (टेस्ट मात्र)' },
        scanHint: { en: 'Scan with any bank or wallet app', ne: 'कुनै पनि बैंक वा वालेट एपबाट स्क्यान गर्नुहोस्' },
        securedBy: { en: 'Secured by', ne: 'सुरक्षित गर्ने' },
        terms: { en: 'Terms', ne: 'सर्तहरू' },
        privacy: { en: 'Privacy', ne: 'गोपनीयता' },
        paymentSuccess: { en: 'Payment successful', ne: 'भुक्तानी सफल भयो' },
        paymentReceived: { en: 'We received', ne: 'हामीले प्राप्त गर्‍यौं' },
        returning: { en: 'Returning you to the store...', ne: 'पसलमा फर्काउँदै...' },
        backToStore: { en: 'Back to store', ne: 'पसलमा फर्कनुहोस्' },
        closePage: { en: 'You can close this page.', ne: 'तपाईं यो पृष्ठ बन्द गर्न सक्नुहुन्छ।' },
        paymentExpired: { en: 'Payment expired', ne: 'भुक्तानीको म्याद सकियो' },
        paymentExpiredHint: { en: 'The QR was valid for a short time. Go back to the store and start a new payment.', ne: 'QR सीमित समयका लागि मात्र मान्य थियो। पसलमा फर्केर नयाँ भुक्तानी सुरु गर्नुहोस्।' },
        paymentFailed: { en: 'Payment failed', ne: 'भुक्तानी असफल भयो' },
        paymentFailedHint: { en: 'Go back to the store and try again.', ne: 'पसलमा फर्केर पुनः प्रयास गर्नुहोस्।' },
        paymentReview: { en: 'Payment under review', ne: 'भुक्तानी समीक्षामा छ' },
        paymentReviewHint: { en: 'Please contact the store for an update.', ne: 'अद्यावधिकका लागि पसलसँग सम्पर्क गर्नुहोस्।' },
        paymentUnavailable: { en: 'Payment unavailable', ne: 'भुक्तानी उपलब्ध छैन' },
        blockedHint: { en: 'The store can\'t take payments right now. Please try again later or contact the store.', ne: 'पसलले अहिले भुक्तानी लिन सक्दैन। कृपया पछि प्रयास गर्नुहोस् वा पसलसँग सम्पर्क गर्नुहोस्।' },
        tryAgain: { en: 'Try again', ne: 'पुनः प्रयास गर्नुहोस्' },
        notCompleted: { en: 'Payment not completed', ne: 'भुक्तानी पूरा भएन' },
        notCompletedHint: { en: 'This payment is not active. Go back to the store to start again.', ne: 'यो भुक्तानी सक्रिय छैन। पसलमा फर्केर फेरि सुरु गर्नुहोस्।' }
    };

    var lang = 'en';
    try { if (localStorage.getItem('apx_lang') === 'ne') lang = 'ne'; } catch (e) {}

    function translate(key) {
        var entry = I18N[key];
        return entry ? (entry[lang] || entry.en) : null;
    }

    function applyLang() {
        var i, el, value;
        var texts = document.querySelectorAll('[data-i18n]');
        for (i = 0; i < texts.length; i++) {
            el = texts[i];
            value = translate(el.getAttribute('data-i18n'));
            if (value !== null) el.textContent = value;
        }
        var holders = document.querySelectorAll('[data-i18n-ph]');
        for (i = 0; i < holders.length; i++) {
            el = holders[i];
            value = translate(el.getAttribute('data-i18n-ph'));
            if (value !== null) el.setAttribute('placeholder', value);
        }
        var buttons = document.querySelectorAll('.co-lang button');
        for (i = 0; i < buttons.length; i++) {
            var on = buttons[i].getAttribute('data-lang') === lang;
            buttons[i].classList.toggle('is-on', on);
            buttons[i].setAttribute('aria-pressed', on ? 'true' : 'false');
        }
        document.documentElement.lang = lang === 'ne' ? 'ne' : 'en';
    }

    document.querySelectorAll('.co-lang button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            lang = btn.getAttribute('data-lang') === 'ne' ? 'ne' : 'en';
            try { localStorage.setItem('apx_lang', lang); } catch (e) {}
            applyLang();
        });
    });
    applyLang();

    // Back arrow fallback when the payment has no return_url.
    var backBtn = document.querySelector('[data-back]');
    if (backBtn) {
        backBtn.addEventListener('click', function () {
            if (window.history.length > 1) window.history.back();
            else window.location.href = @json(route('home'));
        });
    }

    // Copy payment reference.
    var copyBtns = document.querySelectorAll('[data-copy]');
    copyBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var value = btn.getAttribute('data-copy') || '';
            function done() {
                btn.classList.add('is-copied');
                setTimeout(function () { btn.classList.remove('is-copied'); }, 1400);
            }
            function fallback() {
                var ta = document.createElement('textarea');
                ta.value = value;
                ta.setAttribute('readonly', 'readonly');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(ta);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(value).then(done).catch(function () { fallback(); done(); });
            } else {
                fallback();
                done();
            }
        });
    });

    // Contact details are remembered in this browser when the box is ticked.
    var form = document.getElementById('co-details-form');
    if (form) {
        var phone = document.getElementById('co-phone');
        var name = document.getElementById('co-name');
        var email = document.getElementById('co-email');
        var saveBox = document.getElementById('co-save');
        var saved = null;
        try { saved = JSON.parse(localStorage.getItem('apx_checkout_info') || 'null'); } catch (e) {}
        if (saved && typeof saved === 'object') {
            if (phone && !phone.value) phone.value = saved.phone || '';
            if (name && !name.value) name.value = saved.name || '';
            if (email && !email.value) email.value = saved.email || '';
            if (saveBox && (saved.phone || saved.name || saved.email)) saveBox.checked = true;
        }
        form.addEventListener('submit', function () {
            try {
                if (saveBox && saveBox.checked) {
                    localStorage.setItem('apx_checkout_info', JSON.stringify({
                        phone: phone ? phone.value.trim() : '',
                        name: name ? name.value.trim() : '',
                        email: email ? email.value.trim() : ''
                    }));
                } else {
                    localStorage.removeItem('apx_checkout_info');
                }
            } catch (e) {}
            var methodBtn = document.getElementById('co-method-btn');
            if (methodBtn) methodBtn.disabled = true;
        });
    }

    @if ($waiting)
    var remaining = Math.max(0, parseInt(@json($secondsLeft), 10) || 0);
    var expireText = document.getElementById('expireText');
    var qrExpireText = document.getElementById('qrExpireText');
    var statusUrl = @json(route('checkout.status', $tx->reference));
    var qrText = @json($tx->qr_text);
    var qrEl = document.getElementById('qr');
    var qrStep = document.getElementById('step-qr');
    var isQrStep = !!(qrStep && !qrStep.hidden);
    var qrCanvas = null;

    function fmt(total) {
        total = Math.max(0, total);
        var m = Math.floor(total / 60);
        var s = total % 60;
        return m + ':' + (s < 10 ? '0' : '') + s;
    }
    function paintTime() {
        var text = fmt(remaining);
        if (expireText) expireText.textContent = text;
        if (qrExpireText) qrExpireText.textContent = text;
    }
    paintTime();
    setInterval(function () {
        if (remaining > 0) remaining -= 1;
        paintTime();
    }, 1000);

    function renderQr() {
        if (!qrEl || !qrText || !window.QRCode) return;
        qrEl.innerHTML = '';
        new window.QRCode(qrEl, {
            text: qrText,
            width: 420,
            height: 420,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: window.QRCode.CorrectLevel.M
        });
        qrCanvas = qrEl.querySelector('canvas');
    }

    if (isQrStep) renderQr();

    var saveQrBtn = document.getElementById('co-save-qr');
    if (saveQrBtn) {
        saveQrBtn.addEventListener('click', function () {
            if (!qrCanvas) {
                renderQr();
                qrCanvas = qrEl ? qrEl.querySelector('canvas') : null;
            }
            var url = null;
            if (qrCanvas && qrCanvas.toDataURL) {
                try {
                    var pad = 40;
                    var out = document.createElement('canvas');
                    out.width = qrCanvas.width + pad * 2;
                    out.height = qrCanvas.height + pad * 2;
                    var ctx = out.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, out.width, out.height);
                    ctx.drawImage(qrCanvas, pad, pad);
                    url = out.toDataURL('image/png');
                } catch (e) { url = null; }
            }
            if (!url) {
                var img = qrEl ? qrEl.querySelector('img') : null;
                if (img && img.src) url = img.src;
            }
            if (!url) return;
            var a = document.createElement('a');
            a.href = url;
            a.download = @json('arthixpay-qr-'.$tx->reference.'.png');
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        });
    }

    var waitText = document.getElementById('qr-waiting-text');
    var checkBtn = document.getElementById('co-check');
    var pollTimer = null;
    var busy = false;
    var finished = false;

    function setWaiting(key) {
        if (!waitText) return;
        waitText.setAttribute('data-i18n', key);
        var value = translate(key);
        if (value !== null) waitText.textContent = value;
    }

    function schedule(ms) {
        if (finished) return;
        if (pollTimer) clearTimeout(pollTimer);
        pollTimer = setTimeout(checkNow, ms);
    }

    function checkNow() {
        if (finished || busy) return;
        busy = true;
        if (checkBtn) checkBtn.classList.add('is-loading');
        setWaiting('checkingStatus');
        fetch(statusUrl + '?t=' + Date.now(), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                busy = false;
                if (checkBtn) checkBtn.classList.remove('is-loading');
                if (d.status === 'paid') {
                    finished = true;
                    if (d.return_url) window.location.href = d.return_url;
                    else window.location.reload();
                    return;
                }
                if (d.status === 'expired' || d.status === 'failed') {
                    finished = true;
                    window.location.reload();
                    return;
                }
                setWaiting('waitingScan');
                schedule(4000);
            })
            .catch(function () {
                busy = false;
                if (checkBtn) checkBtn.classList.remove('is-loading');
                setWaiting('waitingScan');
                schedule(5000);
            });
    }

    if (checkBtn) {
        checkBtn.addEventListener('click', function () {
            if (pollTimer) clearTimeout(pollTimer);
            checkNow();
        });
    }

    if (isQrStep) {
        if (qrText) schedule(4000);
        setInterval(function () {
            if (remaining <= 0 && !finished && !busy) {
                if (pollTimer) clearTimeout(pollTimer);
                checkNow();
            }
        }, 1000);
    } else {
        setInterval(function () {
            if (remaining > 0 || finished || busy) return;
            busy = true;
            fetch(statusUrl + '?t=' + Date.now(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.status !== 'pending') {
                        finished = true;
                        window.location.reload();
                    } else {
                        busy = false;
                    }
                })
                .catch(function () { busy = false; });
        }, 1500);
    }
    @endif
})();
</script>

@if ($paid && $tx->return_url)
    <script>setTimeout(function () { window.location.href = @json($tx->return_url); }, 1800);</script>
@endif
</body>
</html>
