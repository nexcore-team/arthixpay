@extends('layouts.dashboard')

@section('title', 'New payment link')
@section('lead', 'Create a link and share it. Your customer pays from any Fonepay app — no integration needed.')

@section('content')
@if (! $may)
    <section class="app-panel">
        <div class="app-empty">
            <x-icon name="shield" />
            <h3>You cannot create payment links</h3>
            <p>Ask a business owner or admin to create links for this account.</p>
            <a class="app-button" href="{{ route('app.payment-links') }}">Back to payment links</a>
        </div>
    </section>
@else
@php
    $more = ['provider', 'min_amount', 'max_amount', 'max_uses', 'expires_at', 'success_url', 'reference_prefix', 'prefill_name', 'prefill_phone', 'prefill_email', 'collect_address'];
@endphp

<div class="pl-create">
    <form class="app-panel pl-form-card" method="post" action="{{ route('app.payment-links.store') }}">
        @csrf
        <h2>Link details</h2>
        @if ($errors->any())
            <p class="app-flash is-bad" role="alert" style="margin-bottom:16px"><x-icon name="alert" /><span>{{ $errors->first() }}</span></p>
        @endif

        <div class="pl-form">
            <div class="app-field">
                <label for="pl-title">Title <span aria-hidden="true">*</span></label>
                <input id="pl-title" name="title" type="text" value="{{ old('title') }}" maxlength="120" required placeholder="Logo design deposit" autocomplete="off" @error('title') aria-invalid="true" @enderror aria-describedby="pl-title-note">
                <p id="pl-title-note">@error('title'){{ $message }}@else Shown as the heading on the payment page. @enderror</p>
            </div>

            <div class="pl-form-row">
                <div class="app-field">
                    <label for="pl-amount-type">Amount type</label>
                    <select id="pl-amount-type" name="amount_type" aria-describedby="pl-amount-type-note">
                        <option value="fixed" @selected(old('amount_type', 'fixed') === 'fixed')>Fixed amount</option>
                        <option value="customer" @selected(old('amount_type') === 'customer')>Customer enters</option>
                    </select>
                    <p id="pl-amount-type-note">Fixed asks for one amount. Customer enters lets them type any amount.</p>
                </div>
                <div class="app-field" id="pl-amount-field">
                    <label for="pl-amount">Amount (NPR)</label>
                    <input id="pl-amount" name="amount" type="number" inputmode="decimal" min="1" max="1000000" step="0.01" value="{{ old('amount') }}" placeholder="0.00" @error('amount') aria-invalid="true" @enderror aria-describedby="pl-amount-note">
                    <p id="pl-amount-note">@error('amount'){{ $message }}@else The customer pays exactly this amount. @enderror</p>
                </div>
            </div>

            <div class="app-field">
                <label for="pl-description">Description</label>
                <input id="pl-description" name="description" type="text" value="{{ old('description') }}" maxlength="255" placeholder="Optional description shown on the payment page" autocomplete="off" @error('description') aria-invalid="true" @enderror aria-describedby="pl-description-note">
                <p id="pl-description-note">@error('description'){{ $message }}@else Leave empty if you do not need extra text. @enderror</p>
            </div>

            <details class="pl-more" @if ($errors->hasAny($more)) open @endif>
                <summary>More options <span>provider, limits, expiry, after payment, reference, pre-fill, address</span></summary>
                <div class="pl-more-body">
                    <fieldset>
                        <legend>Provider <small>how the customer pays</small></legend>
                        <div class="app-field">
                            <label for="pl-provider">Payment provider</label>
                            <select id="pl-provider" name="provider">
                                <option value="fonepay" selected>Fonepay — QR from any bank or wallet app</option>
                            </select>
                            <p>
                                @if ($fonepayReady)
                                    Fonepay is connected and ready to take payments.
                                @else
                                    <b>Fonepay is not connected yet.</b> You can still create the link, but customers cannot pay until you <a href="{{ route('app.gateways') }}">connect and verify Fonepay</a> and add money to your wallet.
                                @endif
                            </p>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Limits <small>for “Customer enters” links</small></legend>
                        <div class="pl-form-row">
                            <div class="app-field">
                                <label for="pl-min">Minimum amount (NPR)</label>
                                <input id="pl-min" name="min_amount" type="number" inputmode="decimal" min="1" max="1000000" step="0.01" value="{{ old('min_amount') }}" placeholder="No minimum" @error('min_amount') aria-invalid="true" @enderror aria-describedby="pl-min-note">
                                <p id="pl-min-note">@error('min_amount'){{ $message }}@else Used when the customer enters the amount. @enderror</p>
                            </div>
                            <div class="app-field">
                                <label for="pl-max">Maximum amount (NPR)</label>
                                <input id="pl-max" name="max_amount" type="number" inputmode="decimal" min="1" max="1000000" step="0.01" value="{{ old('max_amount') }}" placeholder="No maximum" @error('max_amount') aria-invalid="true" @enderror aria-describedby="pl-max-note">
                                <p id="pl-max-note">@error('max_amount'){{ $message }}@else Must be at least the minimum. @enderror</p>
                            </div>
                        </div>
                        <div class="app-field">
                            <label for="pl-max-uses">Maximum payments</label>
                            <input id="pl-max-uses" name="max_uses" type="number" inputmode="numeric" min="1" max="100000" step="1" value="{{ old('max_uses') }}" placeholder="Unlimited" @error('max_uses') aria-invalid="true" @enderror aria-describedby="pl-max-uses-note">
                            <p id="pl-max-uses-note">@error('max_uses'){{ $message }}@else The link stops accepting payments after this many successful payments. @enderror</p>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Expiry <small>when the link stops working</small></legend>
                        <div class="app-field">
                            <label for="pl-expires">Expires at</label>
                            <input id="pl-expires" name="expires_at" type="datetime-local" value="{{ old('expires_at') }}" @error('expires_at') aria-invalid="true" @enderror aria-describedby="pl-expires-note">
                            <p id="pl-expires-note">@error('expires_at'){{ $message }}@else Leave empty for a link that never expires. Time is Nepal time. @enderror</p>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>After payment <small>where the customer goes next</small></legend>
                        <div class="app-field">
                            <label for="pl-success">Success redirect URL</label>
                            <input id="pl-success" name="success_url" type="url" value="{{ old('success_url') }}" maxlength="255" placeholder="https://yourshop.com/thank-you" autocomplete="off" @error('success_url') aria-invalid="true" @enderror aria-describedby="pl-success-note">
                            <p id="pl-success-note">@error('success_url'){{ $message }}@else Optional https:// address. Without one, the customer sees a payment successful message. @enderror</p>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Reference <small>on your Fonepay statement</small></legend>
                        <div class="app-field">
                            <label for="pl-prefix">Reference prefix</label>
                            <input id="pl-prefix" name="reference_prefix" type="text" value="{{ old('reference_prefix') }}" maxlength="8" placeholder="INV" pattern="[A-Za-z0-9]*" autocomplete="off" @error('reference_prefix') aria-invalid="true" @enderror aria-describedby="pl-prefix-note">
                            <p id="pl-prefix-note">@error('reference_prefix'){{ $message }}@else Added to each order ID and the remarks in the customer's bank app. Letters and numbers only, up to 8. @enderror</p>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Pre-fill <small>customer details shown on the page</small></legend>
                        <div class="pl-form-row">
                            <div class="app-field">
                                <label for="pl-prefill-name">Customer name</label>
                                <input id="pl-prefill-name" name="prefill_name" type="text" value="{{ old('prefill_name') }}" maxlength="120" placeholder="e.g. Rishu Gupta" autocomplete="off" @error('prefill_name') aria-invalid="true" @enderror aria-describedby="pl-prefill-name-note">
                                <p id="pl-prefill-name-note">@error('prefill_name'){{ $message }}@else @enderror</p>
                            </div>
                            <div class="app-field">
                                <label for="pl-prefill-phone">Phone</label>
                                <input id="pl-prefill-phone" name="prefill_phone" type="tel" value="{{ old('prefill_phone') }}" maxlength="30" placeholder="98XXXXXXXX" autocomplete="off" @error('prefill_phone') aria-invalid="true" @enderror aria-describedby="pl-prefill-phone-note">
                                <p id="pl-prefill-phone-note">@error('prefill_phone'){{ $message }}@else @enderror</p>
                            </div>
                        </div>
                        <div class="app-field">
                            <label for="pl-prefill-email">Email</label>
                            <input id="pl-prefill-email" name="prefill_email" type="email" value="{{ old('prefill_email') }}" maxlength="120" placeholder="customer@example.com" autocomplete="off" @error('prefill_email') aria-invalid="true" @enderror aria-describedby="pl-prefill-email-note">
                            <p id="pl-prefill-email-note">@error('prefill_email'){{ $message }}@else Leave any of these empty if you do not want to pre-fill it. @enderror</p>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>Address <small>ask the customer before they pay</small></legend>
                        <label class="pl-check" for="pl-collect-address">
                            <input id="pl-collect-address" name="collect_address" type="checkbox" value="1" @checked(old('collect_address'))>
                            <span>Collect name, phone, email and address<small>The customer must enter their name and address, and can add a phone and email, before the QR is shown.</small></span>
                        </label>
                    </fieldset>
                </div>
            </details>

            <div class="pl-form-foot">
                <a class="app-button" href="{{ route('app.payment-links') }}">Cancel</a>
                <button class="app-button is-main" type="submit">Create link</button>
            </div>
        </div>
    </form>

    <aside class="pl-preview-wrap" aria-label="Customer preview">
        <p class="pl-preview-label">What your customer sees</p>
        <div class="pl-preview">
            <div class="pl-preview-top">
                <p class="pl-preview-biz">{{ $business->name }}</p>
                <p class="pl-preview-title" data-preview="title">Your title</p>
                <p class="pl-preview-amount" data-preview="amount">Rs. 0.00</p>
                <p class="pl-preview-desc" data-preview="desc" hidden></p>
            </div>
            <div class="pl-preview-bottom">
                <p class="pl-preview-paywith">Pay with</p>
                <span class="pl-preview-method"><img src="{{ asset('img/providers/fonepay.webp') }}" width="24" height="24" alt="">Fonepay</span>
                <span class="pl-preview-pay">Pay</span>
            </div>
        </div>
        <p class="pl-preview-note">This is a preview. Your customer opens a secure ARTHIXPAY page and pays with a Fonepay QR.</p>
    </aside>
</div>

<script>
(function () {
    const title = document.getElementById('pl-title');
    const type = document.getElementById('pl-amount-type');
    const amount = document.getElementById('pl-amount');
    const desc = document.getElementById('pl-description');
    const amountField = document.getElementById('pl-amount-field');
    const pTitle = document.querySelector('[data-preview="title"]');
    const pAmount = document.querySelector('[data-preview="amount"]');
    const pDesc = document.querySelector('[data-preview="desc"]');
    if (!title || !type || !amount || !desc || !pTitle || !pAmount || !pDesc || !amountField) return;

    const money = (value) => {
        const n = parseFloat(String(value).replace(/,/g, ''));
        return 'Rs. ' + (isFinite(n) && n > 0 ? n : 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };
    const sync = () => {
        const customer = type.value === 'customer';
        amountField.hidden = customer;
        amount.disabled = customer;
        amount.required = !customer;
        pTitle.textContent = title.value.trim() || 'Your title';
        pAmount.textContent = customer ? 'Customer enters amount' : money(amount.value);
        const text = desc.value.trim();
        pDesc.textContent = text;
        pDesc.hidden = text === '';
    };
    [title, amount, desc].forEach((field) => field.addEventListener('input', sync));
    type.addEventListener('change', sync);
    sync();

    // Sign in to Fonepay while the merchant fills the form, so the first
    // customer payment creates a QR in one fast call instead of a full login.
    const token = document.querySelector('meta[name="csrf-token"]');
    if (token) {
        setTimeout(() => {
            fetch(@json(route('app.gateways.warm')), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token.content, 'Accept': 'application/json' },
                credentials: 'same-origin',
                keepalive: true,
            }).catch(() => {});
        }, 150);
    }
})();
</script>
@endif
@endsection
