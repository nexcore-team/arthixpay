@extends('layouts.auth')

@section('title', 'Sign in')

@section('content')
<h1>Sign in to ARTHIXPAY</h1>
<p class="auth-lead">Welcome back. Manage your payments, integrations, transactions, and API credentials from one secure dashboard.</p>

@include('auth.partials.notice')

<form method="post" action="{{ route('login.store') }}" data-auth>
    @csrf
    @include('auth.partials.field', ['id' => 'login-email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'username', 'value' => old('email')])
    @include('auth.partials.field', ['id' => 'login-password', 'name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'current-password'])
    <button class="auth-button" type="submit" data-busy="Signing in">Sign in</button>
</form>

@include('auth.partials.google')

<p class="auth-switch">New to ARTHIXPAY? <a href="{{ route('register') }}">Create an account</a></p>
@endsection
