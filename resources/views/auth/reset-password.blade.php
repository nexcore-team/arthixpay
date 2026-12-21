@extends('layouts.auth')

@section('title', 'Set a new password')

@section('content')
<h1>Set a new password</h1>
<p class="auth-lead">Choose a password that you do not use on other websites.</p>

@include('auth.partials.notice')

<form method="post" action="{{ route('password.update') }}" data-auth>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    @include('auth.partials.field', ['id' => 'reset-email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'username', 'value' => old('email', $email)])
    @include('auth.partials.field', ['id' => 'reset-password', 'name' => 'password', 'label' => 'New password', 'type' => 'password', 'autocomplete' => 'new-password', 'hint' => 'At least 8 characters, with a letter and a number.'])
    <button class="auth-button" type="submit" data-busy="Saving password">Save new password</button>
</form>

<p class="auth-switch">Link not working? <a href="{{ route('password.request') }}">Ask for a new one</a></p>
@endsection
