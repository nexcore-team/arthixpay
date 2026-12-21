@extends('layouts.app')

@section('title', 'Frequently asked questions | ARTHIXPAY')
@section('description', 'Answers about ARTHIXPAY accounts, integrations, payment status, fees and support.')

@section('content')
<section class="page-head">
    <div class="wrap">
        <p class="label">HELP CENTRE</p>
        <h1>Frequently asked questions</h1>
        <p class="lead">Helpful answers about getting started, integrations and managing payments.</p>
    </div>
</section>
<div class="wrap prose prose-single" id="questions">
    @forelse ($faqs as $faq)
        <h2>{{ $faq['question'] ?? $faq['q'] ?? 'Question' }}</h2>
        <p>{{ $faq['answer'] ?? $faq['a'] ?? '' }}</p>
    @empty
        <h2>How do I get started?</h2>
        <p>Create an account, complete your business profile and review the integration documentation. Live access depends on provider approval and configuration.</p>
        <h2>Which payment methods are supported?</h2>
        <p>Available channels and their current status are shown on the ARTHIXPAY product page and inside your merchant dashboard.</p>
        <h2>How can I get integration help?</h2>
        <p>Visit the <a href="{{ route('contact') }}">support page</a> and include your integration environment and a request reference. Never send passwords, API secret keys or one-time codes.</p>
        <h2>Are sample transactions real?</h2>
        <p>No. Examples and demo transactions are illustrative unless clearly marked as live and confirmed by the provider.</p>
    @endforelse
    <h2>Still need help?</h2>
    <p>Contact the support team through our <a href="{{ route('contact') }}">support form</a>.</p>
</div>
@endsection
