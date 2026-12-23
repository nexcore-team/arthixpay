@extends('layouts.dashboard')

@section('title', 'API Credentials')
@section('lead', 'Keys for your server, and where we send payment results.')

@section('content')
@php $may = $me->mayManage('keys'); $secret = session('secret'); @endphp

@if ($secret)
    <section class="app-secret" role="status">
        <div><h2>{{ $secret['label'] }}</h2><p>Copy it now. For your safety we do not show it again.</p></div>
        <p class="app-code"><code>{{ $secret['value'] }}</code><button type="button" data-copy-text="{{ $secret['value'] }}"><x-icon name="copy" /><span>Copy</span></button></p>
    </section>
@endif

<section class="app-panel" aria-labelledby="keys-title">
    <header>
        <h2 id="keys-title">API keys</h2>
        @if ($may)
            <button class="app-button is-main" type="button" data-open="key-dialog"><x-icon name="plus" />Create key</button>
        @endif
    </header>
    @if (count($keys) > 0)
        <ul class="app-keys">
            @foreach ($keys as $key)
                <li>
                    <i class="key-art is-{{ $key->mode }}" aria-hidden="true"><x-icon name="key" /></i>
                    <div><b>{{ $key->name }}</b><code>apx_{{ $key->mode }}_••••••••{{ $key->last_four }}</code></div>
                    <span class="app-mode is-{{ $key->mode }}">{{ $key->mode === 'live' ? 'Live' : 'Test' }}</span>
                    <dl>
                        <div><dt>Last used</dt><dd>{{ $key->last_used_at ? \App\Support\Format::date($key->last_used_at, 'j M, g:i a') : 'Never' }}</dd></div>
                        <div><dt>Created</dt><dd>{{ \App\Support\Format::date($key->created_at) }}</dd></div>
                    </dl>
                    @if ($may)
                        <form method="post" action="{{ route('app.keys.destroy', $key->id) }}" data-confirm="Delete “{{ $key->name }}”? Anything that uses this key stops working at once." data-confirm-button="Delete key">
                            @csrf
                            @method('DELETE')
                            <button class="app-icon-button" type="submit" aria-label="Delete {{ $key->name }}"><x-icon name="trash" /></button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <div class="app-empty"><x-icon name="key" /><h3>No keys yet</h3><p>Start with a test key. It can only create test payments.</p></div>
    @endif
</section>

<div class="app-split is-even">
    <section class="app-panel" aria-labelledby="webhook-title">
        <header><h2 id="webhook-title">Webhook</h2></header>
        <form class="app-form" method="post" action="{{ route('app.webhook') }}">
            @csrf
            @method('PUT')
            @include('app.partials.input', ['id' => 'webhook-url', 'name' => 'webhook_url', 'label' => 'Address on your server', 'type' => 'url', 'value' => old('webhook_url', $business->webhook_url), 'hint' => 'We send a message here each time a payment changes.', 'attrs' => 'placeholder="https://yourshop.com/arthixpay/webhook" required'.($may ? '' : ' readonly')])
            @if ($may)
                <button class="app-button is-main" type="submit">Save address</button>
            @endif
        </form>
        @if ($business->webhook_url)
            <div class="app-row">
                <div><b>Signing secret</b><code>whsec_••••••••••••</code></div>
                @if ($may)
                    <form method="post" action="{{ route('app.webhook.rotate') }}" data-confirm="Create a new signing secret? The old one stops working at once, so update your server straight after." data-confirm-button="Create new secret">
                        @csrf
                        <button class="app-button" type="submit">New secret</button>
                    </form>
                @endif
            </div>
        @endif
        <p class="app-small"><a class="app-link" href="{{ route('app.webhook.logs') }}">View webhook deliveries &amp; resend &rarr;</a></p>
    </section>

    <section class="app-panel app-safe" aria-labelledby="safe-title">
        <header><h2 id="safe-title">Keep your keys safe</h2></header>
        <ul>
            <li>Use a key only on your server. Never put it in a web page or mobile app.</li>
            <li>Give each website or app its own key, so you can delete one without stopping the others.</li>
            <li>Delete a key at once if someone else has seen it.</li>
        </ul>
        <a href="{{ route('docs') }}#authentication">How to send your key</a>
    </section>
</div>

@if ($may)
    <dialog class="app-dialog" id="key-dialog" aria-labelledby="key-dialog-title">
        <button class="app-close" type="button" data-close aria-label="Close"><x-icon name="plus" /></button>
        <h2 id="key-dialog-title">Create an API key</h2>
        <form class="app-form" method="post" action="{{ route('app.keys.store') }}">
            @csrf
            @include('app.partials.input', ['id' => 'key-name', 'name' => 'name', 'label' => 'Name', 'value' => old('name'), 'hint' => 'Where you will use it, such as “Online store”.', 'attrs' => 'maxlength="60" required'])
            <fieldset class="app-choice">
                <legend>Type</legend>
                <label><input type="radio" name="mode" value="test" checked><span><b>Test</b>For building and trying things out</span></label>
                <label><input type="radio" name="mode" value="live" @if ($business->verification !== 'approved') disabled @endif><span><b>Live</b>{{ $business->verification === 'approved' ? 'For real payments' : 'After your business is verified' }}</span></label>
            </fieldset>
            <button class="app-button is-main" type="submit">Create key</button>
        </form>
    </dialog>
@endif
@endsection
