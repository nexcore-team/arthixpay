@extends('layouts.app')

@section('title', 'Privacy notice | ARTHIXPAY')
@section('description', 'What the ARTHIXPAY website collects and how it is used.')

@section('content')
<section class="page-head">
    <div class="wrap">
        <h1>Privacy notice</h1>
        <p class="lead">This notice covers the website. It explains what we collect when you visit, write to us or create an account.</p>
    </div>
</section>
<div class="wrap prose prose-single">
    <h2>What you send us</h2>
    <p>The contact form saves your name, email address, message and, if you add them, your phone number and business name. We use these details to reply to you and to discuss the service you asked about.</p>

    <h2>Your account</h2>
    <p>If you create an account, we save your business name, email address and a protected form of your password that we cannot read back. We email you codes and links when you ask to sign in or reset your password. If you continue with Google, Google sends us your name, email address and account number, and we save them.</p>

    <h2>Your business</h2>
    <p>You can add a photo of yourself and a description of your business. Only people in your team can see the photo. If you ask us to verify your business, we save the details and documents you send, including your PAN and the identity document of the owner. We use them only for this check and keep the files in private storage. People you invite to your team can see your payments, and some roles can change settings.</p>

    <h2>Cookies</h2>
    <p>The website uses cookies to keep its forms secure and to keep you signed in. It does not use advertising cookies.</p>

    <h2>Server records</h2>
    <p>Our hosting may record technical details such as your IP address, browser and the pages requested. These records help us find faults and stop abuse.</p>

    <h2>Fonts</h2>
    <p>The website loads some of its fonts from Google Fonts, so your browser sends a request to Google when you visit.</p>

    <h2>Who can see it</h2>
    <p>Your message is available to the people at ARTHIXPAY who handle enquiries, and to the hosting and email services that we need to run the website.</p>

    <h2>Your choices</h2>
    <p>You can ask us to show, correct or delete your account or the details you sent. <a href="{{ route('contact') }}">Contact us</a> from the same email address so that we can find your message.</p>
</div>
@endsection
