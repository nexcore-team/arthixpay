@extends('layouts.app')

@section('title', 'Website terms | ARTHIXPAY')
@section('description', 'The terms for using the ARTHIXPAY website.')

@section('content')
<section class="page-head">
    <div class="wrap">
        <h1>Website terms</h1>
        <p class="lead">These terms cover this website. Live payment services will have their own agreement.</p>
    </div>
</section>
<div class="wrap prose prose-single">
    <h2>Using this website</h2>
    <p>You may read this website and use its documentation to plan an integration. Do not try to break it, overload it or reach parts that are not meant to be public.</p>

    <h2>Feature status</h2>
    <p>Each feature has a label that shows its current status. Features and their status can change.</p>

    <h2>Samples and code</h2>
    <p>The QR code, orders and API responses on this website are samples. They do not create a payment. Test any code before you use it in your own system.</p>

    <h2>Prices</h2>
    <p>A price applies to you only when it is confirmed in a written agreement or shown when you sign up for a live service.</p>

    <h2>Other companies</h2>
    <p>Payment providers and banks run their own services under their own terms. Their names belong to them.</p>

    <h2>Changes and questions</h2>
    <p>We may update these terms as the service changes. If something is not clear, <a href="{{ route('contact') }}">contact us</a>.</p>
</div>
@endsection
