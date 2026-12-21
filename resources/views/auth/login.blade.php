@extends('layouts.auth')

@section('title', 'Sign in')

@section('content')
<h1>Sign in to ARTHIXPAY</h1>
<p class="auth-lead">Welcome back. Manage your payments, integrations, transactions, and API credentials from one secure dashboard.</p>

<div data-methods data-method="{{ $method }}">
    <nav class="auth-methods" aria-label="Choose how to sign in">
        <a href="{{ route('login') }}" data-to="password" @if ($method === 'password') aria-current="true" @endif><x-icon name="key" />Password</a>
        <a href="{{ route('login', ['method' => 'code']) }}" data-to="code" @if ($method === 'code') aria-current="true" @endif><x-icon name="mail" />Email code</a>
    </nav>

    @include('auth.partials.notice')

    <form method="post" action="{{ route('login.store') }}" data-auth data-panel="password" @if ($method !== 'password') hidden @endif>
        @csrf
        @include('auth.partials.field', ['id' => 'login-email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'username', 'value' => old('email'), 'active' => $method === 'password'])
        @include('auth.partials.field', ['id' => 'login-password', 'name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'current-password', 'forgot' => true])
        <button class="auth-button" type="submit" data-busy="Signing in">Sign in</button>
    </form>

    <form method="post" action="{{ route('login.code.send') }}" data-auth data-panel="code" @if ($method !== 'code') hidden @endif>
        @csrf
        <input type="hidden" name="method" value="code">
        @include('auth.partials.field', ['id' => 'code-email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'email', 'value' => old('email'), 'hint' => 'We will email you a 6-digit code. No password needed.', 'active' => $method === 'code'])
        <button class="auth-button" type="submit" data-busy="Sending code">Send verification code</button>
    </form>
</div>

@include('auth.partials.google')

<p class="auth-switch">New to ARTHIXPAY? <a href="{{ route('register') }}">Create an account</a></p>
@endsection
