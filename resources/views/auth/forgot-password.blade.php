@extends('layouts.auth')

@section('title', 'Reset your password')

@section('content')
<h1>Reset your password</h1>
<p class="auth-lead">Enter your email address and we will send you a link to set a new password.</p>

@include('auth.partials.notice')

<form method="post" action="{{ route('password.email') }}" data-auth>
    @csrf
    @include('auth.partials.field', ['id' => 'forgot-email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'username', 'value' => old('email')])
    <button class="auth-button" type="submit" data-busy="Sending link">Send reset link</button>
</form>

<p class="auth-switch">Remembered it? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
