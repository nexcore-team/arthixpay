@extends('layouts.dashboard')

@section('title', 'Payment Gateway')
@section('lead', 'Choose how your customers can pay you.')

@section('content')
@php
    $may = $me->mayManage('gateways');
@endphp

@php
    $connected = $available = $coming = [];
    foreach ($channels as $key => $channel) {
        if ($channel['status'] === 'soon') { $coming[$key] = $channel; }
        elseif (isset($connections[$key])) { $connected[$key] = $channel; }
        else { $available[$key] = $channel; }
    }
    $liveNow = array_keys(array_filter($connections, fn ($c) => $c->enabled && isset($channels[$c->channel]) && $channels[$c->channel]['status'] !== 'soon'));
    $usable = count($channels) - count($coming);
@endphp

<section class="gw-summary" aria-label="Payment methods in use">
    <div>
        <p>Customers can pay with</p>
        <div class="gw-live">
            @forelse ($liveNow as $key)
                <span class="gw-chip">@include('app.partials.channel', ['channel' => $key])<b>{{ \App\Support\Format::channel($key) }}</b></span>
            @empty
                <span class="gw-none">Nothing is switched on yet. Connect a method below.</span>
            @endforelse
        </div>
    </div>
    <strong>{{ count($liveNow) }} <small>of {{ $usable }} on</small></strong>
</section>

@foreach ([['Connected', $connected], ['Available to connect', $available], ['Coming soon', $coming]] as [$heading, $group])
    @if (count($group) > 0)
        <h2 class="gw-heading">{{ $heading }}<span>{{ count($group) }}</span></h2>
        <ul class="gw-list">
            @foreach ($group as $key => $channel)
                @php $link = $connections[$key] ?? null; $soon = $channel['status'] === 'soon'; @endphp
                <li class="gw-row {{ $soon ? 'is-soon' : ($link?->enabled ? 'is-on' : '') }}">
                    @include('app.partials.channel', ['channel' => $key])
                    <div class="gw-info">
                        <h3>{{ \App\Support\Format::channel($key) }}
                            @if ($link && ($channel['verify'] ?? false))
                                @php
                                    $vs = $link->status ?? 'pending';
                                    $label = ['verified' => 'Verified by Fonepay', 'failed' => "Couldn't verify"][$vs] ?? 'Verification pending';
                                @endphp
                                <span class="gw-verify is-{{ $vs }}">{{ $label }}</span>
                            @endif
                        </h3>
                        <p>{{ $channel['text'] }}</p>
                    </div>
                    <div class="gw-actions">
                        @if ($soon)
                            <span class="status status-soon">Soon</span>
                        @elseif ($link)
                            @if ($may)
                                <form method="post" action="{{ route('app.gateways.toggle', $key) }}">
                                    @csrf
                                    <button class="app-switch" type="submit" role="switch" aria-checked="{{ $link->enabled ? 'true' : 'false' }}" aria-label="{{ \App\Support\Format::channel($key) }}"><i></i><span>{{ $link->enabled ? 'On' : 'Off' }}</span></button>
                                </form>
                                <button class="app-button" type="button" data-open="gateway-{{ $key }}">Manage</button>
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
    @endif
@endforeach

@php
    $fonepayLive = null;
    foreach (['fonepay', 'dynamic_qr'] as $c) {
        $conn = $connections[$c] ?? null;
        if ($conn && ($conn->status ?? null) === 'verified' && ($conn->enabled ?? false)) { $fonepayLive = $c; break; }
    }
@endphp
@if ($fonepayLive && $may)
    <section class="app-panel fp-test" aria-labelledby="fptest-title">
        <header>
            <h2 id="fptest-title">Test a live payment</h2>
            <span class="fp-live-badge">Real Fonepay</span>
        </header>
        <p class="fp-test-lead">Create a small live test payment and scan the QR with any Fonepay-linked bank app to verify your connection.</p>
        <div class="fp-test-row">
            <label class="fp-field fp-amount-field">
                <span class="fp-label">Amount</span>
                <span class="fp-amount-control">
                    <span aria-hidden="true">Rs</span>
                    <input type="number" id="fp-amount" min="1" max="100000" step="1" value="10" inputmode="decimal">
                </span>
                <span class="fp-field-hint" aria-hidden="true"></span>
            </label>
            <label class="fp-field">
                <span class="fp-label">Order ID</span>
                <input type="text" id="fp-order" maxlength="64" placeholder="e.g. INV-1042" autocomplete="off">
                <span class="fp-field-hint" aria-hidden="true"></span>
            </label>
            <label class="fp-field">
                <span class="fp-label">Remarks</span>
                <input type="text" id="fp-remarks" maxlength="25" placeholder="e.g. ORDER1042" autocomplete="off" pattern="[A-Za-z0-9]*">
                <small class="fp-field-hint">25 letters and numbers only</small>
            </label>
            <button class="app-button is-main" id="fp-make" type="button" data-qr-url="{{ route('app.gateways.qr') }}" data-status-url="{{ route('app.gateways.qr.status') }}">Create QR</button>
        </div>
        <div class="fp-test-out" id="fp-out" hidden>
            <div class="fp-qr-wrap">
                <div class="fp-qr" id="fp-qr"></div>
                <span class="fp-qr-caption">Scan with a Fonepay-linked bank app</span>
            </div>
            <div class="fp-test-result">
                <div class="fp-status" id="fp-status" data-state="waiting" role="status">Waiting for payment…</div>
                <dl class="fp-details" aria-label="Payment details">
                    <div><dt>Amount</dt><dd id="fp-amount-value">—</dd></div>
                    <div><dt>Order ID</dt><dd id="fp-order-value">—</dd></div>
                    <div><dt>Remarks</dt><dd id="fp-remarks-value">—</dd></div>
                    <div><dt>Expires in</dt><dd id="fp-expiry">—</dd></div>
                </dl>
                <button class="app-button fp-check-button" id="fp-check" type="button"><x-icon name="refresh" /> Check payment now</button>
            </div>
        </div>
    </section>
    <script src="{{ asset('js/qrcode.min.js') }}" defer></script>
@endif

<section class="app-panel app-works" aria-labelledby="works-title">
    <header><h2 id="works-title">Fonepay QR and bank apps</h2><span>{{ count($providers) }} supported</span></header>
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
                @if ($channel['verify'] ?? false)
                    <p>FoneBiz login details are sent only to the server and stored encrypted. No merchant code, merchant secret or API key is required.</p>
                    <p class="app-note">This uses FoneBiz corporate portal endpoints, not the official Dynamic QR HMAC API. Use a limited FoneBiz sub-user where possible. OTP/2FA accounts cannot use automatic login.</p>
                @else
                    <p>Provider credentials are stored encrypted. This channel remains available in the payment-method list.</p>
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
