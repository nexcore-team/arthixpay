@extends('layouts.dashboard')

@section('title', 'Developer Documentation')
@section('lead', 'From your first key to your first payment.')

@section('content')
@php
    $guides = [
        ['create-payment', 'Create a payment', 'Fields, response and idempotency', 'code'],
        ['checkout', 'Send the customer to pay', 'Hosted checkout or your own page', 'window'],
        ['statuses', 'Payment statuses', 'What each one means and what to do', 'list'],
        ['webhooks', 'Webhooks', 'Receive results and check the signature', 'webhook'],
        ['errors', 'Errors', 'Codes and how to handle them', 'alert'],
        ['go-live', 'Before you go live', 'A short checklist', 'shield'],
    ];
    $calls = [['POST', '/payments', 'Create a payment'], ['GET', '/payments/{id}', 'Check one payment']];
@endphp
<section class="app-start" aria-labelledby="start-title">
    <div>
        <h2 id="start-title">Your first payment</h2>
        <ol>
            <li><b>Get a test key</b><span>Create one under <a href="{{ route('app.keys') }}">API Credentials</a> and save it on your server.</span></li>
            <li><b>Create a payment</b><span>Send the amount and your order number. You can use the code here.</span></li>
            <li><b>Send the customer to pay</b><span>Open <code>checkout_url</code>, or show the QR on your own page.</span></li>
            <li><b>Wait for the webhook</b><span>Complete the order when the status is <code>paid</code>.</span></li>
        </ol>
    </div>
    @include('partials.code-tabs')
</section>

<section class="app-panel" aria-labelledby="calls-title">
    <header><h2 id="calls-title">API address</h2></header>
    <p class="app-code"><code>{{ config('arthixpay.api_base') }}</code><button type="button" data-copy-text="{{ config('arthixpay.api_base') }}"><x-icon name="copy" /><span>Copy</span></button></p>
    <ul class="app-calls">
        @foreach ($calls as $call)
            <li><b class="is-{{ strtolower($call[0]) }}">{{ $call[0] }}</b><code>{{ $call[1] }}</code><span>{{ $call[2] }}</span></li>
        @endforeach
    </ul>
</section>

<section aria-labelledby="guides-title">
    <h2 class="app-heading" id="guides-title">Guides</h2>
    <ul class="app-guides">
        @foreach ($guides as $guide)
            <li><a href="{{ route('docs') }}#{{ $guide[0] }}"><x-icon :name="$guide[3]" /><span><b>{{ $guide[1] }}</b>{{ $guide[2] }}</span><x-icon name="arrow" /></a></li>
        @endforeach
    </ul>
</section>
@endsection
