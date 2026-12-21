@extends('layouts.dashboard')

@section('title', 'Explore Services')
@section('lead', 'Everything you can use with your account.')

@section('content')
@php
    $links = ['rest_api' => ['app.docs', 'Read the guide'], 'checkout' => ['demo', 'Try the checkout'], 'webhooks' => ['app.keys', 'Set it up'], 'dashboard' => ['app.team', 'Invite your team']];
@endphp
<section aria-labelledby="tools-title">
    <h2 class="app-heading" id="tools-title">Build with</h2>
    <ul class="app-services">
        @foreach ($tools as $key => $tool)
            <li>
                <div class="service-art">@include('app.partials.scene', ['scene' => $key])</div>
                <div>
                    <h3>{{ $tool['name'] }}</h3>
                    <p>{{ $tool['text'] }}</p>
                    <a href="{{ route($links[$key][0]) }}">{{ $links[$key][1] }}<x-icon name="arrow" /></a>
                </div>
            </li>
        @endforeach
    </ul>
</section>
<section aria-labelledby="accept-title">
    <h2 class="app-heading" id="accept-title">Accept payments from</h2>
    <ul class="app-accept">
        @foreach ($channels as $key => $channel)
            <li>
                @include('app.partials.channel', ['channel' => $key])
                <div><h3>{{ \App\Support\Format::channel($key) }}</h3><p>{{ $channel['text'] }}</p></div>
                @if ($channel['status'] === 'soon')
                    <span class="status status-soon">Soon</span>
                @else
                    <a class="app-button" href="{{ route('app.gateways') }}">Manage</a>
                @endif
            </li>
        @endforeach
    </ul>
</section>
<section class="app-ask">
    @include('app.partials.rosette')
    <div><h2>Need something else?</h2><p>Tell us what your business needs and we will tell you if we can do it.</p></div>
    <a class="app-button is-light" href="{{ route('contact', ['topic' => 'other']) }}">Write to us</a>
</section>
@endsection
