@extends('layouts.dashboard')

@section('title', 'Payment Gateway')
@section('lead', 'Provider connections will appear here when official merchant integrations are enabled.')

@section('content')
<div class="app-panel" style="margin-bottom:18px;padding:22px;border:1px solid var(--line,#e6e8ef);border-radius:18px;background:linear-gradient(135deg,#f5f3ff,#eef6ff);">
    <div style="display:flex;gap:14px;align-items:flex-start;">
        <div style="width:42px;height:42px;display:grid;place-items:center;border-radius:13px;background:#e8e2ff;color:#6554d9;font-weight:800;">i</div>
        <div><h2 style="margin:0 0 6px;">Preview environment</h2><p style="margin:0;color:#64748b;line-height:1.6;">This preview does not connect to real payment accounts or process real money. ARTHIXPAY will use official merchant API credentials after provider approval and security testing. Never enter your bank-app or merchant-portal password here.</p></div>
    </div>
</div>
<ul class="app-gateways">
    @foreach ($channels as $key => $channel)
        <li class="is-soon">
            <div class="gateway-art">@include('app.partials.rosette')@include('app.partials.channel', ['channel' => $key, 'big' => true])</div>
            <div class="gateway-text"><h2>{{ \App\Support\Format::channel($key) }}</h2><p>{{ $channel['text'] }}</p></div>
            <div class="gateway-foot"><span class="status status-soon">Coming soon</span></div>
        </li>
    @endforeach
</ul>
<section class="app-panel app-works" aria-labelledby="works-title">
    <header><h2 id="works-title">Wallets and banks planned for support</h2><span>{{ count($providers) }} listed</span></header>
    <ul>
        @foreach ($providers as $provider)
            <li><img src="{{ asset('img/providers/'.$provider['logo'].'.webp') }}" width="44" height="44" alt="" loading="lazy">{{ $provider['name'] }}</li>
        @endforeach
    </ul>
</section>
@endsection
