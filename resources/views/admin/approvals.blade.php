@extends('layouts.admin')

@section('title', 'Needs attention')
@section('lead', 'Businesses waiting for a decision from you. Oldest first.')

@section('content')
<section class="app-panel" aria-labelledby="rev-title">
    <header><h2 id="rev-title">Business verification</h2><span>{{ $reviews->count() }} waiting</span></header>
    @if ($reviews->isEmpty())
        <div class="app-empty"><x-icon name="shield" /><h3>Nothing to review</h3><p>When a business sends its details and documents, it appears here.</p></div>
    @else
        <ul class="adm-list">@foreach ($reviews as $b) @include('admin.partials.review-card', ['b' => $b]) @endforeach</ul>
    @endif
</section>

<section class="app-panel" aria-labelledby="plan-title">
    <header><h2 id="plan-title">Plan change requests</h2><span>{{ $planRequests->count() }} waiting</span></header>
    @if ($planRequests->isEmpty())
        <div class="app-empty"><x-icon name="receipt" /><h3>No plan requests</h3><p>Requests from the Subscription page appear here.</p></div>
    @else
        <ul class="adm-list">@foreach ($planRequests as $b) @include('admin.partials.plan-card', ['b' => $b]) @endforeach</ul>
    @endif
</section>
@endsection
