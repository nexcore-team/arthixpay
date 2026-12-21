@extends('layouts.auth')

@section('title', 'Create an account')

@section('content')
<h1>Create your account</h1>
<p class="auth-lead">It is free to create. We will email you a code to confirm your address.</p>

@include('auth.partials.notice')

<form method="post" action="{{ route('register.store') }}" data-auth>
    @csrf
    @include('auth.partials.field', ['id' => 'register-name', 'name' => 'name', 'label' => 'Business name', 'type' => 'text', 'autocomplete' => 'organization', 'value' => old('name')])
    @include('auth.partials.field', ['id' => 'register-email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'email', 'value' => old('email')])
    @include('auth.partials.field', ['id' => 'register-password', 'name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'new-password', 'hint' => 'At least 8 characters, with a letter and a number.'])
    <button class="auth-button" type="submit" data-busy="Sending code">Create account</button>
    <p class="auth-terms">By creating an account you agree to the <a href="{{ route('terms') }}">terms</a> and the <a href="{{ route('privacy') }}">privacy notice</a>.</p>
</form>

@include('auth.partials.google')

<p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
