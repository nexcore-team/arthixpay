@extends('layouts.app')

@section('title', 'Security | ARTHIXPAY')
@section('description', 'How to keep a ARTHIXPAY integration safe and how to report a security problem.')

@section('content')
<section class="page-head">
    <div class="wrap">
        <h1>Security</h1>
        <p class="lead">How to keep your integration safe, and how to tell us about a problem.</p>
    </div>
</section>
<div class="wrap prose prose-single">
    <h2>We will never ask for your PIN</h2>
    <p>We do not need your bank or wallet PIN, password or one-time code. If someone asks for one in our name, do not share it, and let us know.</p>

    <h2>Keep your API keys safe</h2>
    <ul>
        <li>Store keys on your server, not in a web page, mobile app or public repository.</li>
        <li>Give each person only the access they need.</li>
        <li>If a key may have been seen by someone else, contact us at once.</li>
    </ul>

    <h2>Check before you trust</h2>
    <ul>
        <li>Check the signature on every webhook. The steps are in the <a href="{{ route('docs') }}#webhooks">API docs</a>.</li>
        <li>Compare the amount and order number with your own records.</li>
        <li>Do not accept a screenshot as proof of payment.</li>
    </ul>

    <h2>Report a security problem</h2>
    <p>If you find a weakness in our website or service, <a href="{{ route('contact') }}">send us a message</a>. Tell us where it is and the steps to see it. Please do not open other people’s data, interrupt the service or share the problem publicly before we have had time to fix it.</p>
</div>
@endsection
