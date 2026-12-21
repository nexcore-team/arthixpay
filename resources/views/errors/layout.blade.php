@extends('layouts.app')

@section('content')
<section class="wrap error-page">
    <p class="label">Error @yield('code')</p>
    <h1>@yield('heading')</h1>
    <p class="lead">@yield('text')</p>
    <div class="button-row">
        <a class="button button-primary" href="{{ route('home') }}">Go to the homepage</a>
        <a class="button button-outline" href="{{ route('contact') }}">Contact us</a>
    </div>
</section>
@endsection
