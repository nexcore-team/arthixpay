@extends('layouts.dashboard')

@section('title', 'Payment Gateway')
@section('lead', 'Choose how your customers can pay you.')

@section('content')
@php
    $may = $me->mayManage('gateways');
@endphp

<ul class="app-gateways">
    @foreach ($channels as $key => $channel)
        @php $link = $connections[$key] ?? null; $soon = $channel['status'] === 'soon'; @endphp
        <li class="{{ $soon ? 'is-soon' : ($link?->enabled ? 'is-on' : '') }}">
            <div class="gateway-art">@include('app.partials.rosette')@include('app.partials.channel', ['channel' => $key, 'big' => true])</div>
            <div class="gateway-text">
                <h2>{{ \App\Support\Format::channel($key) }}</h2>
                <p>{{ $channel['text'] }}</p>
                @if ($link && ($channel['verify'] ?? false))
                    @php
                        $vs = $link->status ?? 'pending';
                        $label = ['verified' => 'Verified by Fonepay', 'failed' => "Couldn't verify"][$vs] ?? 'Verification pending';
                    @endphp
                    <span class="gw-verify is-{{ $vs }}">{{ $label }}</span>
                @endif
            </div>
            <div class="gateway-foot">
                @if ($soon)
                    <span class="status status-soon">Soon</span>
                @elseif ($link)
                    @if ($may)
                        <form method="post" action="{{ route('app.gateways.toggle', $key) }}">
                            @csrf
                            <button class="app-switch" type="submit" role="switch" aria-checked="{{ $link->enabled ? 'true' : 'false' }}" aria-label="{{ \App\Support\Format::channel($key) }}"><i></i><span>{{ $link->enabled ? 'On' : 'Off' }}</span></button>
                        </form>
                        <button class="app-link" type="button" data-open="gateway-{{ $key }}">Edit details</button>
                    @else
                        <span>{{ $link->enabled ? 'On' : 'Off' }}</span>
                    @endif
                @elseif ($may)
                    <button class="app-button is-main" type="button" data-open="gateway-{{ $key }}">Connect</button>
                @else
                    <span>Not connected</span>
                @endif
            </div>
        </li>
    @endforeach
</ul>

@php
    $fonepayLive = null;
    foreach (['fonepay', 'dynamic_qr'] as $c) {
        $conn = $connections[$c] ?? null;
        if ($conn && ($conn->status ?? null) === 'verified' && ($conn->enabled ?? false)) { $fonepayLive = $c; break; }
    }
@endphp
@if ($fonepayLive && $may)
    <section class="app-panel fp-test" aria-labelledby="fptest-title">
        <header><h2 id="fptest-title">Test a live payment</h2><span>Real Fonepay</span></header>
        <p class="fp-test-lead">Create a real Fonepay QR for a small amount and pay it from any bank app. Add your own order ID and the remarks the customer will see in their bank app (letters and numbers only, up to 25; Fonepay does not accept spaces or symbols). When Fonepay confirms it, this marks it paid automatically — the same flow your customers will use.</p>
        <div class="fp-test-row">
            <label class="fp-amt">Rs <input type="number" id="fp-amount" min="1" max="100000" step="1" value="10" inputmode="decimal"></label>
            <label class="fp-field"><span>Order ID</span><input type="text" id="fp-order" maxlength="64" placeholder="e.g. INV-1042" autocomplete="off"></label>
            <label class="fp-field"><span>Remarks in QR</span><input type="text" id="fp-remarks" maxlength="25" placeholder="e.g. ORDER1042" autocomplete="off" pattern="[A-Za-z0-9]*"></label>
            <button class="app-button is-main" id="fp-make" type="button" data-qr-url="{{ route('app.gateways.qr') }}" data-status-url="{{ route('app.gateways.qr.status') }}">Create QR</button>
        </div>
        <div class="fp-test-out" id="fp-out" hidden>
            <div class="fp-qr" id="fp-qr"></div>
            <div>
                <div class="fp-status" id="fp-status" role="status">Waiting for payment…</div>
                <p class="fp-meta" id="fp-meta" hidden></p>
            </div>
        </div>
    </section>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" defer></script>
@endif

<section class="app-panel app-works" aria-labelledby="works-title">
    <header><h2 id="works-title">Apps and banks your customers can use</h2><span>{{ count($providers) }} supported</span></header>
    <ul>
        @foreach ($providers as $provider)
            <li><img src="{{ asset('img/providers/'.$provider['logo'].'.webp') }}" width="44" height="44" alt="" loading="lazy">{{ $provider['name'] }}</li>
        @endforeach
    </ul>
</section>

@if ($may)
    @foreach ($channels as $key => $channel)
        @if ($channel['status'] !== 'soon')
            @php $saved = ($connections[$key] ?? null)?->credentials; @endphp
            <dialog class="app-dialog" id="gateway-{{ $key }}" aria-labelledby="gateway-{{ $key }}-title">
                <button class="app-close" type="button" data-close aria-label="Close"><x-icon name="plus" /></button>
                @include('app.partials.channel', ['channel' => $key])
                <h2 id="gateway-{{ $key }}-title">{{ $saved ? 'Edit' : 'Connect' }} {{ \App\Support\Format::channel($key) }}</h2>
                <p>You get these from your merchant account with the provider. We save them encrypted.</p>
                @if ($channel['verify'] ?? false)
                    <p class="app-note">Best practice: use a limited FoneBiz sub-user that can view transactions and create QRs, not your owner login. The login is checked with Fonepay and saved only if it works.</p>
                @endif
                <form class="app-form" method="post" action="{{ route('app.gateways.update', $key) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="channel" value="{{ $key }}">
                    @foreach (\App\Support\Format::gatewayFields($key) as $name => $field)
                        @php $kept = $field['secret'] && isset($saved[$name]); $optional = ($field['optional'] ?? false) || $kept; @endphp
                        @include('app.partials.input', ['id' => str_replace('_', '-', $name).'-'.$key, 'name' => $name, 'label' => $field['label'], 'type' => $field['secret'] ? 'password' : 'text', 'value' => $field['secret'] ? '' : ($saved[$name] ?? ''), 'active' => old('channel') === $key, 'hint' => $kept ? 'Leave empty to keep the saved '.$field['noun'].'.' : '', 'attrs' => 'maxlength="255" autocomplete="'.($field['secret'] ? 'new-password' : 'off').'"'.($optional ? '' : ' required')])
                    @endforeach
                    <button class="app-button is-main" type="submit">{{ $saved ? 'Save' : 'Connect' }}</button>
                </form>
            </dialog>
        @endif
    @endforeach
@endif
@endsection
