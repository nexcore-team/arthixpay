@extends('layouts.dashboard')

@section('title', 'Payment Links')
@section('lead', 'Share a URL to collect payment. No integration required.')

@section('content')
@php
    $labels = ['active' => 'Active', 'inactive' => 'Inactive', 'expired' => 'Expired', 'exhausted' => 'Exhausted'];
    $tabs = ['all' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'];
    $other = in_array($filter, ['expired', 'exhausted'], true) ? $filter : '';
    $new = session('new_link');
@endphp

@if ($may)
    <div class="pl-bar">
        <a class="app-button is-main" href="{{ route('app.payment-links.create') }}"><x-icon name="plus" />New link</a>
    </div>
@endif

@if (is_array($new))
    <section class="pl-share" role="status" aria-label="New payment link">
        <div>
            <h2>{{ $new['title'] }} is ready to share</h2>
            <p>Send this link to your customer. They can pay with any Fonepay-enabled app.</p>
            <code>{{ $new['url'] }}</code>
        </div>
        <div class="pl-share-actions">
            <button class="app-button" type="button" data-copy-text="{{ $new['url'] }}"><x-icon name="copy" /><span>Copy link</span></button>
            <a class="app-button is-main" href="{{ $new['url'] }}" target="_blank" rel="noopener"><x-icon name="window" />Open</a>
        </div>
    </section>
@endif

<nav class="pl-tabs" aria-label="Filter payment links by status">
    @foreach ($tabs as $key => $label)
        <a class="pl-tab {{ $filter === $key ? 'is-on' : '' }}" href="{{ route('app.payment-links', $key === 'all' ? [] : ['status' => $key]) }}" @if ($filter === $key) aria-current="true" @endif>
            <span>{{ $label }}</span>
            <b>{{ $counts[$key] }}</b>
        </a>
    @endforeach
</nav>

<section class="app-panel" aria-label="Payment links">
    <header>
        <h2>{{ $filter === 'all' ? 'All links' : (($labels[$filter] ?? 'Filtered').' links') }}</h2>
        <form class="pl-filter" method="get" action="{{ route('app.payment-links') }}">
            <label class="sr" for="pl-other">Other status</label>
            <select id="pl-other" name="status" data-auto>
                <option value="" @selected($other === '')>Other status</option>
                <option value="expired" @selected($other === 'expired')>Expired ({{ $counts['expired'] }})</option>
                <option value="exhausted" @selected($other === 'exhausted')>Exhausted ({{ $counts['exhausted'] }})</option>
            </select>
            <noscript><button class="app-button" type="submit">Filter</button></noscript>
        </form>
    </header>

    @if ($links->count() > 0)
        <div class="app-scroll">
            <table class="app-table pl-table" aria-label="Payment links">
                <thead>
                    <tr>
                        <th>Link</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Results</th>
                        <th>Created</th>
                        @if ($may)<th class="is-number">Actions</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($links as $link)
                        @php $state = $link->status(); $url = $link->publicUrl(); @endphp
                        <tr>
                            <td>
                                <a class="pl-name" href="{{ $url }}" target="_blank" rel="noopener">{{ $link->title }}</a>
                                <span class="pl-sub">
                                    <code>/l/{{ $link->code }}</code>
                                    <button type="button" class="pl-copy" data-copy-text="{{ $url }}" aria-label="Copy link for {{ $link->title }}"><x-icon name="copy" /><span>Copy</span></button>
                                </span>
                            </td>
                            <td>
                                @if ($link->amount_type === 'customer')
                                    <b>Customer enters</b>
                                    @if ($link->min_amount || $link->max_amount)
                                        <small>@if ($link->min_amount)Min {{ \App\Support\Format::rupees($link->min_amount) }}@endif @if ($link->min_amount && $link->max_amount) · @endif @if ($link->max_amount)Max {{ \App\Support\Format::rupees($link->max_amount) }}@endif</small>
                                    @endif
                                @else
                                    <b>{{ \App\Support\Format::rupees((int) $link->amount) }}</b>
                                @endif
                            </td>
                            <td><span class="pl-pill is-{{ $state }}">{{ $labels[$state] ?? ucfirst($state) }}</span></td>
                            <td class="pl-results">
                                <b>{{ (int) $link->paid_count }} {{ (int) $link->paid_count === 1 ? 'payment' : 'payments' }}</b>
                                @if ((int) $link->paid_amount > 0) · {{ \App\Support\Format::rupees((int) $link->paid_amount) }}@endif
                                @if ($link->max_uses)
                                    <small>Limit {{ $link->max_uses }}@if ($link->expires_at) · expires {{ \App\Support\Format::date($link->expires_at, 'j M Y, g:i a') }}@endif</small>
                                @elseif ($link->expires_at)
                                    <small>Expires {{ \App\Support\Format::date($link->expires_at, 'j M Y, g:i a') }}</small>
                                @endif
                            </td>
                            <td>{{ \App\Support\Format::date($link->created_at) }}</td>
                            @if ($may)
                                <td class="is-number">
                                    <div class="pl-actions">
                                        <form method="post" action="{{ route('app.payment-links.toggle', $link->id) }}">
                                            @csrf
                                            <button type="submit" class="app-icon-button" aria-label="{{ $link->active ? 'Pause' : 'Activate' }} {{ $link->title }}" title="{{ $link->active ? 'Pause link' : 'Activate link' }}"><x-icon :name="$link->active ? 'eye-off' : 'eye'" /></button>
                                        </form>
                                        <form method="post" action="{{ route('app.payment-links.destroy', $link->id) }}" data-confirm="Delete the link &quot;{{ $link->title }}&quot;? Customers will no longer be able to open it." data-confirm-button="Delete link">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="app-icon-button is-danger" aria-label="Delete {{ $link->title }}" title="Delete link"><x-icon name="trash" /></button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif ($filter === 'all')
        <div class="app-empty">
            <x-icon name="link" />
            <h3>No payment links yet</h3>
            <p>Create your first link to share with customers.</p>
            @if ($may)<a class="app-button is-main" href="{{ route('app.payment-links.create') }}"><x-icon name="plus" />New link</a>@endif
        </div>
    @else
        <div class="app-empty">
            <x-icon name="link" />
            <h3>No {{ strtolower($labels[$filter] ?? 'matching') }} payment links</h3>
            <p>Try another status to see the rest of your links.</p>
            <a class="app-button" href="{{ route('app.payment-links') }}">Show all links</a>
        </div>
    @endif
</section>

<section class="app-panel app-safe" aria-label="Payment link help">
    <header><h2>How payment links work</h2></header>
    <ul>
        <li>Share the link on WhatsApp, email, SMS or your website. Your customer opens it and pays with any Fonepay-enabled app — no checkout code needed.</li>
        <li>Choose a fixed amount or let the customer enter the amount, and set limits, expiry, pre-filled details and a thank-you page under <b>More options</b>.</li>
        <li>Each payment appears under <a href="{{ route('app.transactions') }}">Transactions</a> with its order number and payment status.</li>
        <li>Links take live payments once your business is verified, and test payments before that. You need a connected Fonepay gateway and wallet balance, just like the API.</li>
    </ul>
</section>
@endsection
