@extends('layouts.app')

@section('title', 'Acceptable use | ARTHIXPAY')
@section('description', 'What ARTHIXPAY may and may not be used for.')

@section('content')
<section class="page-head">
    <div class="wrap">
        <h1>Acceptable use</h1>
        <p class="lead">Use ARTHIXPAY to collect payments for a real and lawful business.</p>
    </div>
</section>
<div class="wrap prose prose-single">
    <h2>Do not use it for</h2>
    <ul>
        <li>goods, services or activities that are against the law in Nepal</li>
        <li>fraud, fake sales, or payments that hide where money comes from</li>
        <li>pretending to be another person, business, bank or payment provider</li>
        <li>collecting payments for someone else without their permission</li>
        <li>anything the rules of your payment provider do not allow</li>
    </ul>

    <h2>Treat your customers fairly</h2>
    <ul>
        <li>Show the real price and what the customer will get.</li>
        <li>Give them a working way to contact you.</li>
        <li>Never ask for their PIN, password or one-time code.</li>
    </ul>

    <h2>Use the API with care</h2>
    <ul>
        <li>Keep your API keys private and use them only on your server.</li>
        <li>Do not try to reach another business’s data.</li>
        <li>Do not overload the service or look for ways around its limits.</li>
    </ul>

    <h2>If these rules are broken</h2>
    <p>We may limit or stop access to the service. When we can, we will tell you the reason and what you need to fix.</p>

    <h2>Report misuse</h2>
    <p>If you think a business is misusing ARTHIXPAY, <a href="{{ route('contact') }}">tell us</a> and include the website address and what happened.</p>
</div>
@endsection
