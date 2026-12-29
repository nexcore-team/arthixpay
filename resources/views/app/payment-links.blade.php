@extends('layouts.dashboard')

@section('title', 'Payment Links')
@section('lead', 'Create shareable checkout links and collect payments without code.')

@section('content')
<section class="app-panel pl-create">
    <header><div><h2>Create a payment link</h2><p>Share one URL with your customer. They can pay from any device.</p></div></header>
    <form class="pl-form" method="post" action="{{ route('app.payment-links.store') }}">
        @csrf
        @if ($errors->any())
            <div class="app-flash is-bad pl-errors" role="alert"><x-icon name="alert" /><div><strong>Payment link could not be created</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
        @endif
        <label><span>Payment title <b>*</b></span><input name="title" maxlength="120" required placeholder="e.g. Website development"></label>
        <label class="pl-full"><span>Description <small>Optional</small></span><textarea name="description" rows="2" maxlength="500" placeholder="Add a short note for your customer"></textarea></label>
        <fieldset class="pl-full"><legend>Amount type</legend>
            <label class="pl-choice"><input type="radio" name="amount_type" value="fixed" checked data-amount-mode><span><b>Fixed amount</b><small>Customer pays the amount you set.</small></span></label>
            <label class="pl-choice"><input type="radio" name="amount_type" value="customer" data-amount-mode><span><b>Customer enters amount</b><small>Let your customer choose how much to pay.</small></span></label>
        </fieldset>
        <label data-fixed-amount><span>Amount (NPR) <b>*</b></span><input type="number" name="amount" min="1" max="1000000" step="0.01" placeholder="1000.00"></label>
        <label data-range-amount hidden><span>Minimum amount (NPR) <small>Optional</small></span><input type="number" name="minimum_amount" min="1" step="0.01" placeholder="100"></label>
        <label data-range-amount hidden><span>Maximum amount (NPR) <small>Optional</small></span><input type="number" name="maximum_amount" min="1" step="0.01" placeholder="100000"></label>
        <label><span>Link expiry <small>Optional</small></span><input type="datetime-local" name="expires_at" min="{{ now()->addMinute()->format('Y-m-d\TH:i') }}"></label>
        <label><span>Redirect after payment <small>Optional · HTTPS</small></span><input type="url" name="redirect_url" placeholder="https://yourwebsite.com/thank-you"></label>
        <label><span>Maximum payments <small>Optional</small></span><input type="number" name="max_payments" min="1" max="100000" placeholder="Unlimited"></label>
        <label class="pl-check"><input type="checkbox" name="collect_customer" value="1" checked><span>Ask customer for their name</span></label>
        <div class="pl-full"><button class="app-button is-main" type="submit">Create payment link <x-icon name="arrow" /></button></div>
    </form>
</section>

<section class="app-panel">
    <header><div><h2>Your payment links</h2><p>Manage, copy and track the links you have created.</p></div><span>{{ $links->total() }} total</span></header>
    @if ($links->count())
        <div class="pl-list">
            @foreach ($links as $link)
                <article class="pl-item">
                    <div class="pl-item-main"><span class="pl-mark"><x-icon name="link" /></span><div><h3>{{ $link->title }}</h3><p>{{ $link->allow_custom_amount ? 'Customer chooses amount' : 'Rs '.number_format($link->amount / 100, 2) }} · {{ $link->paid_count }} paid</p><a href="{{ url('/pay/'.$link->public_id) }}" target="_blank" rel="noopener">{{ url('/pay/'.$link->public_id) }}</a></div></div>
                    <div class="pl-actions">
                        <span class="status {{ $link->status === 'active' && $link->isAvailable() ? 'status-paid' : 'status-expired' }}">{{ $link->status === 'active' && $link->isAvailable() ? 'Active' : 'Inactive' }}</span>
                        <button class="app-button" type="button" data-copy="{{ url('/pay/'.$link->public_id) }}">Copy link</button>
                        <form method="post" action="{{ route('app.payment-links.toggle', $link) }}">@csrf<button class="app-button" type="submit">{{ $link->status === 'active' ? 'Disable' : 'Enable' }}</button></form>
                    </div>
                </article>
            @endforeach
        </div>
        @include('app.partials.pager', ['list' => $links])
    @else
        <div class="app-empty"><x-icon name="link" /><h3>No payment links yet</h3><p>Create your first link above and share it with a customer.</p></div>
    @endif
</section>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const radios = document.querySelectorAll('[data-amount-mode]');
    const fixed = document.querySelector('[data-fixed-amount]');
    const ranges = document.querySelectorAll('[data-range-amount]');
    const amount = document.querySelector('[name="amount"]');
    function update() {
        const custom = document.querySelector('[data-amount-mode]:checked')?.value === 'customer';
        fixed.hidden = custom;
        amount.required = !custom;
        ranges.forEach(el => el.hidden = !custom);
    }
    radios.forEach(el => el.addEventListener('change', update));
    update();
    document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(button.dataset.copy); button.textContent = 'Copied'; }
        catch (_) { button.textContent = 'Copy unavailable'; }
    }));
});
</script>
@endsection
