@extends('layouts.dashboard')

@section('title', 'Payment Links')
@section('lead', 'Create shareable checkout links and collect payments without code.')

@section('content')
<section class="app-panel pl-create" id="pl-create">
    <header class="pl-section-head">
        <div>
            <span class="pl-kicker">PAYMENT TOOLS</span>
            <h2>Create a payment link</h2>
            <p>Set the amount and payment rules, then share one secure URL with your customer.</p>
        </div>
        <span class="pl-head-mark"><x-icon name="link" /></span>
    </header>

    <form class="pl-form" method="post" action="{{ route('app.payment-links.store') }}">
        @csrf
        @if ($errors->any())
            <div class="app-flash is-bad pl-errors pl-full" role="alert">
                <x-icon name="alert" />
                <div><strong>Payment link could not be created</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            </div>
        @endif

        <div class="pl-field-group pl-full">
            <div class="pl-group-title"><span>01</span><div><b>Payment details</b><small>What is your customer paying for?</small></div></div>
            <div class="pl-fields">
                <label><span>Payment title <b>*</b></span><input name="title" maxlength="120" required value="{{ old('title') }}" placeholder="e.g. Website development"></label>
                <label class="pl-full"><span>Description <small>Optional</small></span><textarea name="description" rows="2" maxlength="500" placeholder="Add a short note for your customer">{{ old('description') }}</textarea></label>
            </div>
        </div>

        <div class="pl-field-group pl-full">
            <div class="pl-group-title"><span>02</span><div><b>Choose your amount</b><small>Use a fixed price or let the customer enter an amount.</small></div></div>
            <fieldset class="pl-amount-options">
                <legend class="sr">Amount type</legend>
                <label class="pl-choice">
                    <input type="radio" name="amount_type" value="fixed" @checked(old('amount_type', 'fixed') === 'fixed') data-amount-mode>
                    <span><b>Fixed amount</b><small>Customer pays the amount you set.</small></span>
                </label>
                <label class="pl-choice">
                    <input type="radio" name="amount_type" value="customer" @checked(old('amount_type') === 'customer') data-amount-mode>
                    <span><b>Customer enters amount</b><small>Customer chooses how much to pay.</small></span>
                </label>
            </fieldset>
            <div class="pl-fields pl-amount-fields">
                <label data-fixed-amount><span>Amount (NPR) <b>*</b></span><input type="number" name="amount" min="1" max="1000000" step="0.01" value="{{ old('amount') }}" placeholder="1000.00"></label>
                <label data-range-amount hidden><span>Minimum amount (NPR) <small>Optional</small></span><input type="number" name="minimum_amount" min="1" step="0.01" value="{{ old('minimum_amount') }}" placeholder="100"></label>
                <label data-range-amount hidden><span>Maximum amount (NPR) <small>Optional</small></span><input type="number" name="maximum_amount" min="1" step="0.01" value="{{ old('maximum_amount') }}" placeholder="100000"></label>
            </div>
        </div>

        <div class="pl-field-group pl-full">
            <div class="pl-group-title"><span>03</span><div><b>Link settings</b><small>Optional limits and customer information.</small></div></div>
            <div class="pl-fields">
                <label><span>Link expiry <small>Optional</small></span><input type="datetime-local" name="expires_at" min="{{ now()->addMinute()->format('Y-m-d\\TH:i') }}" value="{{ old('expires_at') }}"></label>
                <label><span>Maximum payments <small>Optional</small></span><input type="number" name="max_payments" min="1" max="100000" value="{{ old('max_payments') }}" placeholder="Unlimited"></label>
                <label class="pl-full"><span>Redirect after payment <small>Optional · HTTPS</small></span><input type="url" name="redirect_url" value="{{ old('redirect_url') }}" placeholder="https://yourwebsite.com/thank-you"></label>
                <label class="pl-check"><input type="checkbox" name="collect_customer" value="1" @checked(old('collect_customer', '1'))><span>Ask the customer for their name</span></label>
            </div>
        </div>

        <div class="pl-submit-row pl-full">
            <p><b>Ready to share?</b><span>Your customer will get a secure, mobile-friendly checkout page.</span></p>
            <button class="app-button is-main" type="submit">Create payment link <x-icon name="arrow" /></button>
        </div>
    </form>
</section>

<section class="app-panel pl-list-panel">
    <header class="pl-section-head pl-list-heading">
        <div><span class="pl-kicker">YOUR COLLECTION LINKS</span><h2>Your payment links</h2><p>Copy, open, enable or disable the links you have already created.</p></div>
        <span class="pl-total"><b>{{ $links->total() }}</b><small>Total links</small></span>
    </header>
    @if ($links->count())
        <div class="pl-list">
            @foreach ($links as $link)
                @php($paymentUrl = url('/pay/'.$link->public_id))
                <article class="pl-item">
                    <div class="pl-item-main">
                        <span class="pl-mark"><x-icon name="link" /></span>
                        <div class="pl-item-copy">
                            <div class="pl-item-titleline">
                                <h3>{{ $link->title }}</h3>
                                <span class="status {{ $link->status === 'active' && $link->isAvailable() ? 'status-paid' : 'status-expired' }}">{{ $link->status === 'active' && $link->isAvailable() ? 'Active' : 'Inactive' }}</span>
                            </div>
                            <p>{{ $link->allow_custom_amount ? 'Customer chooses amount' : 'Rs '.number_format($link->amount / 100, 2) }} <span>·</span> {{ $link->paid_count }} paid</p>
                        </div>
                    </div>
                    <div class="pl-url-row">
                        <a class="pl-url-value" href="{{ $paymentUrl }}" target="_blank" rel="noopener noreferrer">{{ $paymentUrl }}</a>
                        <div class="pl-url-actions">
                            <button class="app-button pl-copy" type="button" data-copy="{{ $paymentUrl }}">Copy URL</button>
                            <a class="app-button pl-open" href="{{ $paymentUrl }}" target="_blank" rel="noopener noreferrer">Open link <span aria-hidden="true">↗</span></a>
                        </div>
                    </div>
                    <div class="pl-actions">
                        <form method="post" action="{{ route('app.payment-links.toggle', $link) }}">@csrf
                            <button class="app-button {{ $link->status === 'active' ? 'pl-disable' : 'pl-enable' }}" type="submit">{{ $link->status === 'active' ? 'Disable link' : 'Enable link' }}</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
        @include('app.partials.pager', ['list' => $links])
    @else
        <div class="app-empty pl-empty"><x-icon name="link" /><h3>No payment links yet</h3><p>Create your first link above and it will appear here, ready to copy and share.</p></div>
    @endif
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const radios = document.querySelectorAll('[data-amount-mode]');
    const fixed = document.querySelector('[data-fixed-amount]');
    const ranges = document.querySelectorAll('[data-range-amount]');
    const amount = document.querySelector('[name="amount"]');

    function updateAmountFields() {
        const custom = document.querySelector('[data-amount-mode]:checked')?.value === 'customer';
        if (fixed) fixed.hidden = custom;
        if (amount) amount.required = !custom;
        ranges.forEach((field) => { field.hidden = !custom; });
    }

    radios.forEach((radio) => radio.addEventListener('change', updateAmountFields));
    updateAmountFields();

    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const original = button.textContent.trim();
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                button.textContent = 'Copied ✓';
                button.setAttribute('aria-label', 'Payment URL copied');
            } catch (_) {
                button.textContent = 'Copy failed';
                button.setAttribute('aria-label', 'Could not copy payment URL');
            }
            window.setTimeout(() => {
                button.textContent = original;
                button.removeAttribute('aria-label');
            }, 1800);
        });
    });
});
</script>
@endsection
