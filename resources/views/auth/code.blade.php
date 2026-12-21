@extends('layouts.auth')

@section('title', 'Enter your code')

@section('content')
<h1>Check your email</h1>
<p class="auth-lead">
    @if ($purpose === 'register')
        Enter the 6-digit code we sent to <b>{{ $email }}</b> to finish creating your account.
    @else
        If there is an account for <b>{{ $email }}</b>, we have sent it a 6-digit code.
    @endif
</p>

@include('auth.partials.notice')

<form method="post" action="{{ route('login.code.verify') }}" data-auth>
    @csrf
    <div class="auth-field" data-field>
        <div class="auth-label"><label for="otp">Verification code</label></div>
        <div class="otp" data-otp>
            <input id="otp" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" @error('code') aria-invalid="true" @enderror aria-describedby="otp-note" required autofocus>
            <div class="otp-boxes" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
        </div>
        <p class="auth-note" id="otp-note" data-hint="The code works once, for {{ \App\Support\EmailCodes::MINUTES }} minutes.">@error('code'){{ $message }}@else The code works once, for {{ \App\Support\EmailCodes::MINUTES }} minutes.@enderror</p>
    </div>
    <button class="auth-button" type="submit" data-busy="Checking code">Verify and continue</button>
</form>

<div class="auth-resend">
    <form method="post" action="{{ route('login.code.resend') }}" data-auth>
        @csrf
        <button type="submit" data-resend="{{ $wait }}" data-busy="Sending code">Resend code</button>
    </form>
    <a href="{{ $purpose === 'register' ? route('register') : route('login', ['method' => 'code']) }}">Use another email</a>
</div>

<p class="auth-switch">Nothing there? Check your spam folder too.</p>
@endsection
