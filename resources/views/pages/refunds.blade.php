@extends('layouts.app')

@section('title', 'Refunds | ARTHIXPAY')
@section('description', 'Who to contact about a refund for a purchase or for a ARTHIXPAY plan.')

@section('content')
<section class="page-head">
    <div class="wrap">
        <h1>Refunds</h1>
        <p class="lead">Who to ask depends on what you paid for.</p>
    </div>
</section>
<div class="wrap prose prose-single">
    <h2>You bought something from a business</h2>
    <p>Contact the business that sold it to you. It decides on refunds for its own products and services. Have your order number, the amount and the date of the payment ready.</p>

    <h2>The payment left your account but the order is not paid</h2>
    <p>Contact the business first and send the transaction number from your bank or wallet app. If the business cannot find the payment, contact your bank or wallet too.</p>

    <h2>You paid ARTHIXPAY for a plan</h2>
    <p>The refund terms for a paid plan are in your written agreement with us. Read them before you pay, and ask us if anything is not clear.</p>

    <h2>You run a business that uses ARTHIXPAY</h2>
    <p>You are responsible for your own refund policy and for showing it to your customers. The way money is returned depends on the payment channel and your agreement with that provider.</p>

    <h2>Ask us</h2>
    <p>If you are not sure who to contact, <a href="{{ route('contact') }}">send us a message</a>. Do not include your PIN, password or one-time code.</p>
</div>
@endsection
