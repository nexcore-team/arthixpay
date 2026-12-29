@extends('layouts.admin')

@section('title', 'Fonepay Wallet Top-ups')
@section('lead', 'One central Fonepay Biz merchant account for every client wallet top-up.')

@section('content')
<section class="app-panel" aria-labelledby="fonepay-config-title">
    <header><h2 id="fonepay-config-title">Central Fonepay Biz credentials</h2>
        @if ($configured)<span class="app-state is-paid">Credentials saved</span>@else<span class="app-state is-pending">Not configured</span>@endif
        @if ($warmed)<span class="app-state is-paid">Fonepay session ready</span>@else<span class="app-state is-failed">Session not ready</span>@endif
        @if ($enabled)<span class="app-state is-paid">Wallet loading active</span>@else<span class="app-state is-pending">Wallet loading off</span>@endif
    </header>
    <p class="adm-hint">Credentials are encrypted before being stored. Never paste them into chat or source code. This integration currently uses Fonepay Biz portal endpoints, not an official public API. Accounts requiring OTP/2FA cannot use this automatic-login flow.</p>
    <form class="adm-form" method="post" action="{{ route('admin.fonepay-wallet.save') }}">
        @csrf
        <label for="fonepay-username">Fonepay Biz username</label>
        <input id="fonepay-username" name="username" type="text" maxlength="255" autocomplete="username" required>
        <label for="fonepay-password">Fonepay Biz password</label>
        <input id="fonepay-password" name="password" type="password" maxlength="255" autocomplete="new-password" required>
        <button class="app-button is-main" type="submit">Save encrypted credentials</button>
    </form>
    @if ($configured && ! $enabled && $warmed)
        <form method="post" action="{{ route('admin.fonepay-wallet.activate') }}">@csrf
            <label class="adm-check"><input type="checkbox" required> I have verified this merchant account and completed a successful small-value payment and reconciliation test.</label>
            <button class="app-button is-main" type="submit">Activate wallet loading</button>
        </form>
    @elseif ($configured && ! $enabled)
        <p class="adm-hint">The credentials are saved, but the Fonepay session is not ready yet. Save the login again to pre-warm and verify the session. Wallet loading stays disabled until that succeeds.</p>
    @elseif ($enabled)
        <p class="adm-hint">Wallet loading is active. Saving new credentials will switch it off again until re-activated.</p>
    @endif
</section>
@endsection
