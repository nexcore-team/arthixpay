@extends('layouts.app')

@section('title', 'API documentation | ARTHIXPAY')
@section('description', 'How to create a payment, send a customer to checkout and receive the result with ARTHIXPAY.')

@section('content')
<section class="page-head">
    <div class="wrap">
        <h1>API docs</h1>
        <p class="lead">Create a payment, send the customer to pay, and receive the result on your server.</p>
        @if (config('nexpay.docs_draft'))
            <p class="notice"><b>Draft.</b> Field names and addresses on this page can still change. Contact us before you build on them.</p>
        @endif
    </div>
</section>

<div class="wrap docs-grid">
    <nav class="docs-nav" aria-label="On this page">
        <a href="#basics">Basics</a>
        <a href="#authentication">Authentication</a>
        <a href="#create-payment">Create a payment</a>
        <a href="#checkout">Send the customer to pay</a>
        <a href="#get-payment">Check a payment</a>
        <a href="#statuses">Payment statuses</a>
        <a href="#webhooks">Webhooks</a>
        <a href="#plugins">Plugins</a>
        <a href="#wallet">Wallet balance rule</a>
        <a href="#errors">Errors</a>
        <a href="#go-live">Before you go live</a>
    </nav>

    <div class="prose">
        <section id="basics">
            <h2>Basics</h2>
            <p>All requests go to the address below, over HTTPS. Send and receive JSON. Times are in UTC and amounts are in Nepalese rupees.</p>
<pre><code data-highlight>{{ config('nexpay.api_base') }}</code></pre>
        </section>

        <section id="authentication">
            <h2>Authentication</h2>
            <p>Send your secret key in the <code>Authorization</code> header. Test keys start with <code>npk_test_</code> and live keys start with <code>npk_live_</code>. A test key can only create test payments.</p>
<pre><code data-highlight>Authorization: Bearer npk_test_your_key</code></pre>
            <p>Use the key only on your server. Do not put it in a web page or a mobile app.</p>
        </section>

        <section id="create-payment">
            <h2>Create a payment</h2>
            <p class="endpoint"><b>POST</b> <code>/payments</code></p>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Request fields">
                <table>
                    <thead><tr><th>Field</th><th>Type</th><th>Description</th></tr></thead>
                    <tbody>
                        <tr><td><code>amount</code></td><td>number</td><td>Required. The amount in rupees, with up to two decimals.</td></tr>
                        <tr><td><code>currency</code></td><td>string</td><td>Optional. <code>NPR</code> (the default).</td></tr>
                        <tr><td><code>order_id</code></td><td>string</td><td>Required. Your own order or invoice number.</td></tr>
                        <tr><td><code>remarks</code></td><td>string</td><td>Optional. The text printed in the Test checkout simulation — what the customer sees as remarks in their bank app, and what shows on your Fonepay statement. Letters and numbers only (A-Z, a-z, 0-9), up to 25 characters. Fonepay rejects spaces and symbols, so <code>ORDER1042</code> works and <code>Order 1042</code> does not. If you leave it out, the payment id is used.</td></tr>
                        <tr><td><code>return_url</code></td><td>string</td><td>Recommended. An https address the customer returns to after paying.</td></tr>
                        <tr><td><code>customer</code></td><td>string</td><td>Optional. A name or reference shown on the payment.</td></tr>
                    </tbody>
                </table>
            </div>
            @include('partials.code-tabs')
            <p>Send an <code>Idempotency-Key</code> that is unique to the order. If your request is repeated with the same key, you get the first payment back instead of a second one.</p>
            <h3>Response</h3>
<pre><code data-highlight>{
  "id": "pay_sample_1042",
  "status": "pending",
  "amount": 1250,
  "currency": "NPR",
  "order_id": "1042",
  "checkout_url": "https://checkout.example/pay_sample_1042",
  "qr_text": "text to show as a QR code",
  "created_at": "2026-12-07T08:15:00Z"
}</code></pre>
        </section>

        <section id="checkout">
            <h2>Send the customer to pay</h2>
            <p>There are two ways to show the payment to your customer. Both start the same way — your server creates the payment (above) and gets back an <code>id</code> and a <code>checkout_url</code>. Pick one:</p>

            <h3>Option 1 — Hosted checkout (quickest)</h3>
            <p>Redirect the customer to the <code>checkout_url</code> from the create response. We show the QR, wait for the payment, and send the customer back to your <code>return_url</code>. No front-end code.</p>
<pre><code data-highlight>// after creating the payment on your server
return redirect()-&gt;away($payment['checkout_url']);</code></pre>

            <h3>Option 2 — Custom checkout (on your own domain)</h3>
            <p>Keep the customer on your own page. Pass the payment <code>id</code> to your front-end and drop in our script — the QR, the live status and the result all appear inside your page, no redirect. Your secret key stays on your server; the browser only ever sees the payment <code>id</code>.</p>
<pre><code data-highlight>&lt;div id="pay"&gt;&lt;/div&gt;
&lt;script src="{{ rtrim(preg_replace('#/api/v1$#', '', config('nexpay.api_base')), '/') }}/checkout.js"&gt;&lt;/script&gt;
&lt;script&gt;
  ARTHIXPAY.mount('#pay', {
    payment: 'ORD...',                 // the id from POST /payments
    onPaid: function (p) { window.location = '/thank-you'; },
    onExpired: function () { /* show a retry button */ }
  });
&lt;/script&gt;</code></pre>
            <p>Want full control of the markup and no ARTHIXPAY branding at all? Render the QR yourself from the <code>qr_text</code> field (any QR library) and poll <code>GET /payments/{id}</code> from your server until the status is <code>paid</code>.</p>

            <p><b>Either way:</b> a customer coming back is not proof of payment — the webhook and the status endpoint are. Complete the order only when the status is <code>paid</code>.</p>
            <p><b>Test mode.</b> A payment made with a <code>test</code> key shows a <i>Simulate payment</i> button on both the hosted and custom checkout, so you can mark it paid and receive the webhook without a real transfer. <code>live</code> keys must be paid through Fonepay.</p>
        </section>

        <section id="get-payment">
            <h2>Check a payment</h2>
            <p class="endpoint"><b>GET</b> <code>/payments/{id}</code></p>
<pre><code data-highlight>curl {{ config('nexpay.api_base') }}/payments/pay_sample_1042 \
  -H "Authorization: Bearer $NEXPAY_KEY"</code></pre>
            <p>The response has the same fields as above, with the latest status.</p>
        </section>

        <section id="statuses">
            <h2>Payment statuses</h2>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Payment statuses">
                <table>
                    <thead><tr><th>Status</th><th>Meaning</th><th>What to do</th></tr></thead>
                    <tbody>
                        <tr><td><code>pending</code></td><td>Waiting for the customer or the provider.</td><td>Wait.</td></tr>
                        <tr><td><code>paid</code></td><td>The provider confirmed the full amount.</td><td>Complete the order.</td></tr>
                        <tr><td><code>review</code></td><td>Something does not match, such as the amount.</td><td>Check it by hand.</td></tr>
                        <tr><td><code>failed</code></td><td>The payment did not go through.</td><td>Let the customer try again.</td></tr>
                        <tr><td><code>expired</code></td><td>The time to pay ran out.</td><td>Create a new payment.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="webhooks">
            <h2>Webhooks</h2>
            <p>A webhook is a request that we send to your server when a payment changes. The types are <code>payment.paid</code>, <code>payment.failed</code> and <code>payment.expired</code>.</p>
<pre><code data-highlight>{
  "id": "evt_9f2c...",
  "type": "payment.paid",
  "created": "2026-12-13T14:02:00+00:00",
  "data": {
    "id": "ORD261213xxxx",
    "object": "payment",
    "status": "paid",
    "amount": 1250,
    "currency": "NPR",
    "order_id": "1042",
    "fonepay_txn_id": "250..."
  }
}</code></pre>
            <p>Each webhook has an <code>X-ARTHIXPAY-Signature</code> header of the form <code>sha256=&lt;hex&gt;</code>. It is an HMAC-SHA256 of the raw request body, made with your webhook signing secret. Check it before you trust the message:</p>
<pre><code data-highlight>// Laravel
$expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $webhookSecret);
$received = (string) $request->header('X-ARTHIXPAY-Signature');

abort_unless(hash_equals($expected, $received), 401);</code></pre>
            <p>Reply with any <code>2xx</code> status as soon as you have saved the message. The same event can arrive more than once, so save the event <code>id</code> and skip the ones you have already handled.</p>
        </section>

        <section id="plugins">
            <h2>Plugins</h2>
            <h3>WordPress and WooCommerce</h3>
            <p>Add Test checkout simulation payments to a WooCommerce store without writing code. It works with the classic checkout and the newer block checkout. Your secret key stays on your server, and orders are marked paid only after ARTHIXPAY confirms the payment.</p>
            <p><a class="button button-primary button-small" href="{{ asset('downloads/nexpay-for-woocommerce.zip') }}" download>Download the WooCommerce plugin (.zip)</a> <small>Version 1.0.0 · needs WordPress 6.0+, WooCommerce 7.0+, PHP 7.4+, and the store currency set to NPR.</small></p>
            <ol>
                <li>In WordPress, go to <b>Plugins → Add New → Upload Plugin</b>, choose the .zip file, then click <b>Install Now</b> and <b>Activate</b>.</li>
                <li>Go to <b>WooCommerce → Settings → Payments → ARTHIXPAY (Test checkout simulation)</b>.</li>
                <li>Paste your secret API key from <b>API Credentials</b>. Start with a <code>npk_test_</code> key, place a test order, then switch to your live key.</li>
                <li>Choose where customers pay: on ARTHIXPAY's payment page, or on your own store's "Pay for order" page.</li>
                <li>Recommended: on <b>API Credentials</b>, set your webhook address to <code>https://your-store.com/?wc-api=nexpay</code>. Then paste the signing secret into the plugin, so orders are marked paid even if the customer closes the page.</li>
            </ol>
            <p>If ARTHIXPAY refuses a payment, for example when your wallet is empty, the customer sees ARTHIXPAY's message at checkout and no order is marked paid.</p>

            <h3>Shopify</h3>
            <p>Shopify only allows payment providers it has approved to appear in its checkout, so there is no ARTHIXPAY plugin for Shopify. You can still send customers a ARTHIXPAY payment page from your own server with the API, and confirm their order by hand.</p>

            <h3>Any other website</h3>
            <p>For Laravel, plain PHP, Node.js, Django or any other platform, use the API with <a href="#checkout">hosted checkout or checkout.js</a>. It takes one request from your server and one line on your checkout page.</p>
        </section>

        <section id="wallet">
            <h2>Wallet balance rule</h2>
            <p>Every QR needs money in your ARTHIXPAY wallet. Before it makes a QR, our server checks your wallet. It checks again each time the hosted or custom checkout shows a QR. This applies to every account, every website and every request, test keys included. It runs only on our server, so nothing in a browser or a direct API call can skip it.</p>
            <ul>
                <li><b>Every plan:</b> the wallet balance must be above Rs 0.</li>
                @php $paygPlan = collect(\App\Support\Plans::all())->first(fn ($p) => $p['fee_percent'] > 0); @endphp
                <li><b>Plans with a % fee</b>@if ($paygPlan) ({{ $paygPlan['name'] }}, {{ \App\Support\Plans::percent($paygPlan['fee_percent']) }}% now)@endif: the balance must also cover the fee on this payment and on your other live QRs that are still open. When a live payment succeeds, the fee is taken from the wallet.</li>
                <li><b>Monthly plans</b> are paid from the wallet each month at the plan's current price. When a month is due, the next QR renews it automatically. If the wallet can't cover it, QRs stop with the same message until it is refilled.</li>
                <li><b>Monthly limit:</b> a live QR that would take the month's payments past your plan's limit is refused with HTTP <code>402</code> and code <code>plan_limit_reached</code>. Show its <code>error.message</code> the same way.</li>
                <li><b>Balance can't be checked:</b> no QR is made.</li>
            </ul>
            <p>When the rule stops a payment, <code>POST /payments</code> returns HTTP <code>402</code> and no payment is created:</p>
<pre><code data-highlight>{
  "error": {
    "type": "wallet_insufficient",
    "code": "wallet_insufficient",
    "message": "Please Refill Your ARTHIXPAY Wallet To Generate QR"
  },
  "message": "Please Refill Your ARTHIXPAY Wallet To Generate QR"
}</code></pre>
            <p><b>Show this message to your customer.</b> Pass <code>error.message</code> from your server to your checkout page, exactly as written, where the QR would go:</p>
<pre><code data-highlight>// PHP, on your server
$res = $http-&gt;post('{{ config('nexpay.api_base') }}/payments', $body);
if ($res-&gt;status() === 402) {
    return view('checkout', ['payError' =&gt; $res-&gt;json('error.message')]);
}

&lt;!-- On your checkout page, with checkout.js --&gt;
&lt;div id="pay"&gt;&lt;/div&gt;
&lt;script&gt;
  ARTHIXPAY.showError('#pay', @{{ json_encode($payError) }});   // shows the message in a red box
&lt;/script&gt;</code></pre>
            <p>If the wallet runs out while a QR is open, the hosted checkout replaces the QR with the same message. The custom checkout does too, and calls your <code>onError</code> with <code>{ code: 'wallet_insufficient', message }</code>. <code>GET /pay/{id}/info</code> then returns <code>qr_text: null</code> and an <code>error</code> object.</p>
        </section>

        <section id="errors">
            <h2>Errors</h2>
<pre><code data-highlight>{
  "error": {
    "code": "invalid_amount",
    "message": "The amount must be more than 0."
  }
}</code></pre>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Error codes">
                <table>
                    <thead><tr><th>HTTP status</th><th>Meaning</th></tr></thead>
                    <tbody>
                        <tr><td><code>401</code></td><td>The key is missing or wrong.</td></tr>
                        <tr><td><code>402</code></td><td>Your ARTHIXPAY wallet can't cover this QR (<code>wallet_insufficient</code>). Show <code>error.message</code> to the customer. See <a href="#wallet">Wallet balance rule</a>.</td></tr>
                        <tr><td><code>404</code></td><td>The payment was not found for this key.</td></tr>
                        <tr><td><code>409</code></td><td>The idempotency key was used with different details.</td></tr>
                        <tr><td><code>422</code></td><td>A field is missing or not valid.</td></tr>
                        <tr><td><code>429</code></td><td>Too many requests. Wait, then try again.</td></tr>
                        <tr><td><code>5xx</code></td><td>A problem on our side. Try again with the same idempotency key.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="go-live">
            <h2>Before you go live</h2>
            <ul>
                <li>Complete an order only when its status is <code>paid</code>.</li>
                <li>Check the signature on every webhook.</li>
                <li>Compare the amount with your own order.</li>
                <li>Test a paid, a failed and an expired payment.</li>
                <li>Keep live keys out of your code repository.</li>
            </ul>
            <p><a class="button button-primary" href="{{ route('contact', ['topic' => 'access']) }}">Request test keys</a></p>
        </section>
    </div>
</div>
@endsection
