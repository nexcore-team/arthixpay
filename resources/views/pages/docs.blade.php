@extends('layouts.app')

@section('title', 'API documentation | ARTHIXPAY')
@section('description', 'Create a payment, send a customer to checkout, receive webhooks and get paid with ARTHIXPAY.')

@section('content')
@php
    $base = config('arthixpay.api_base');
    $site = rtrim(preg_replace('#/api/v1$#', '', $base), '/');
@endphp
<section class="page-head">
    <div class="wrap">
        <h1>API docs</h1>
        <p class="lead">Create a payment, send the customer to pay, and receive the result on your server.</p>
        @if (config('arthixpay.docs_draft'))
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
        <a href="#payment-links">Payment links</a>
        <a href="#plugins">Plugins</a>
        <a href="#wallet">Wallet balance rule</a>
        <a href="#errors">Errors</a>
        <a href="#rate-limits">Rate limits</a>
        <a href="#go-live">Before you go live</a>
    </nav>

    <div class="prose">
        <section id="basics">
            <h2>Basics</h2>
            <p>All requests go to the address below, over HTTPS. Send and receive JSON. Times are ISO 8601 with a timezone offset (for example <code>+05:45</code>) and amounts are in Nepalese rupees (NPR), with up to two decimals.</p>
<pre><code data-highlight>{{ $base }}</code></pre>
            <p>Every endpoint lives under that base address. The full list is small:</p>
            <div class="table-scroll" tabindex="0" role="region" aria-label="API endpoints">
                <table>
                    <thead><tr><th>Method</th><th>Path</th><th>What it does</th></tr></thead>
                    <tbody>
                        <tr><td><code>POST</code></td><td><code>/payments</code></td><td>Create a payment and get its <code>id</code>, <code>checkout_url</code> and <code>qr_text</code>.</td></tr>
                        <tr><td><code>GET</code></td><td><code>/payments/{id}</code></td><td>Check one payment and get its latest status.</td></tr>
                    </tbody>
                </table>
            </div>
            <p>Both endpoints need your secret API key. The public payment page (<code>{{ $site }}/pay/{id}</code>) and the embedded checkout script do not.</p>
            <p>Send an <code>Idempotency-Key</code> header that is unique to each order. If the same key is sent again for your business, the first payment is returned with HTTP <code>200</code> instead of creating a second one. A new payment returns HTTP <code>201</code>.</p>
        </section>

        <section id="authentication">
            <h2>Authentication</h2>
            <p>Send your secret API key in the <code>Authorization</code> header. You can also send it as an <code>X-API-Key</code> header. Test keys start with <code>apx_test_</code> and live keys start with <code>apx_live_</code>.</p>
<pre><code data-highlight>Authorization: Bearer apx_test_your_key</code></pre>
            <ul>
                <li><b>Test key</b> — creates test-mode payments. They work end to end, and on the checkout page a <i>Simulate payment</i> button marks the payment paid without a real transfer. No plan fee is charged.</li>
                <li><b>Live key</b> — creates live-mode payments that must be paid through Fonepay. The plan fee is taken from your wallet when a live payment succeeds.</li>
            </ul>
            <p>Create and manage keys in the dashboard under <b>API Credentials</b> (<a href="{{ route('login') }}">sign in</a> to open it). Live keys are available once your business is verified.</p>
            <p>Use the key only on your server. Do not put it in a web page, a mobile app or a public code repository.</p>
            <p>A missing or unknown key gets HTTP <code>401</code>:</p>
<pre><code data-highlight>{
  "error": {
    "type": "authentication_error",
    "message": "No API key. Send it as \"Authorization: Bearer &lt;key&gt;\"."
  }
}</code></pre>
            <p>A suspended store gets HTTP <code>403</code> with <code>error.type</code> <code>account_suspended</code>.</p>
        </section>

        <section id="create-payment">
            <h2>Create a payment</h2>
            <p class="endpoint"><b>POST</b> <code>/payments</code></p>
            <p>Creates a Fonepay dynamic QR for the amount and returns everything your checkout needs. The payment starts as <code>pending</code> and expires after 10 minutes by default.</p>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Request fields">
                <table>
                    <thead><tr><th>Field</th><th>Type</th><th>Description</th></tr></thead>
                    <tbody>
                        <tr><td><code>amount</code></td><td>number</td><td>Required. The amount in rupees, with up to two decimals. Minimum 1, maximum 10,00,000.</td></tr>
                        <tr><td><code>currency</code></td><td>string</td><td>Optional. <code>NPR</code> (the only supported currency, and the default).</td></tr>
                        <tr><td><code>order_id</code></td><td>string</td><td>Required. Your own order or invoice number, up to 64 characters.</td></tr>
                        <tr><td><code>remarks</code></td><td>string</td><td>Optional. The text the customer sees in their bank app and on your Fonepay statement. Letters and numbers only (A-Z, a-z, 0-9), up to 25 characters. Fonepay rejects spaces and symbols, so <code>ORDER1042</code> works and <code>Order 1042</code> does not. If you leave it out, the payment id is used in the QR.</td></tr>
                        <tr><td><code>return_url</code></td><td>string</td><td>Optional. An <code>https://</code> address (up to 255 characters) the customer is sent back to after paying. We recommend setting it.</td></tr>
                        <tr><td><code>customer</code></td><td>string</td><td>Optional. A customer name or reference shown in your dashboard, up to 120 characters.</td></tr>
                        <tr><td><code>Idempotency-Key</code></td><td>header</td><td>Optional. A unique value per order (for example <code>order-1042</code>). Repeating the request with the same key returns the same payment instead of making a new one.</td></tr>
                    </tbody>
                </table>
            </div>
            @include('partials.code-tabs')
            <h3>Response</h3>
            <p>HTTP <code>201</code> with the new payment. The response also carries <code>Server-Timing: qr;dur=&lt;ms&gt;</code> and <code>X-ARTHIXPAY-Time-Ms</code> headers showing how long QR creation took.</p>
<pre><code data-highlight>{
  "id": "ORD261223143012A1B2",
  "object": "payment",
  "mode": "test",
  "status": "pending",
  "amount": 1250,
  "currency": "NPR",
  "order_id": "1042",
  "remarks": "ORDER1042",
  "customer": "Sita Sharma",
  "qr_text": "000201010212...",
  "checkout_url": "{{ $site }}/pay/ORD261223143012A1B2",
  "return_url": "https://yourshop.example/orders/1042",
  "fonepay_txn_id": null,
  "paid_at": null,
  "expires_at": "2026-12-23T14:40:12+05:45",
  "created_at": "2026-12-23T14:30:12+05:45"
}</code></pre>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Response fields">
                <table>
                    <thead><tr><th>Field</th><th>Type</th><th>Description</th></tr></thead>
                    <tbody>
                        <tr><td><code>id</code></td><td>string</td><td>The payment id. Use it as <code>{id}</code> in the other endpoints. Treat it as an opaque value.</td></tr>
                        <tr><td><code>object</code></td><td>string</td><td>Always <code>payment</code>.</td></tr>
                        <tr><td><code>mode</code></td><td>string</td><td><code>test</code> or <code>live</code>, taken from the API key used.</td></tr>
                        <tr><td><code>status</code></td><td>string</td><td><code>pending</code>, <code>paid</code>, <code>review</code>, <code>failed</code> or <code>expired</code>. See <a href="#statuses">Payment statuses</a>.</td></tr>
                        <tr><td><code>amount</code></td><td>number</td><td>The amount in rupees.</td></tr>
                        <tr><td><code>currency</code></td><td>string</td><td><code>NPR</code>.</td></tr>
                        <tr><td><code>order_id</code></td><td>string</td><td>The order number you sent.</td></tr>
                        <tr><td><code>remarks</code></td><td>string or null</td><td>The remarks you sent.</td></tr>
                        <tr><td><code>customer</code></td><td>string or null</td><td>The customer name or reference you sent.</td></tr>
                        <tr><td><code>qr_text</code></td><td>string</td><td>The Fonepay QR payload. Render it as a QR code with any QR library, or just use <code>checkout_url</code>.</td></tr>
                        <tr><td><code>checkout_url</code></td><td>string</td><td>Our hosted payment page for this payment.</td></tr>
                        <tr><td><code>return_url</code></td><td>string or null</td><td>The address the customer returns to after paying.</td></tr>
                        <tr><td><code>fonepay_txn_id</code></td><td>string or null</td><td>The Fonepay transaction id once the payment is confirmed.</td></tr>
                        <tr><td><code>paid_at</code></td><td>string or null</td><td>When the payment was confirmed (ISO 8601, with offset).</td></tr>
                        <tr><td><code>expires_at</code></td><td>string</td><td>When the QR stops being valid (ISO 8601, with offset). 10 minutes after creation by default.</td></tr>
                        <tr><td><code>created_at</code></td><td>string</td><td>When the payment was created (ISO 8601, with offset).</td></tr>
                    </tbody>
                </table>
            </div>
            <h3>Idempotency</h3>
            <p>Send the same <code>Idempotency-Key</code> again (for example after a network timeout) and you get the existing payment back with HTTP <code>200</code> and the same <code>id</code>. Without the header, every request creates a new payment. Use a new key for each new order.</p>
        </section>

        <section id="checkout">
            <h2>Send the customer to pay</h2>
            <p>There are three ways to show the payment to your customer. All of them start the same way: your server creates the payment above and gets back an <code>id</code> and a <code>checkout_url</code>. Pick one.</p>

            <h3>Option 1 — Hosted checkout (quickest)</h3>
            <p>Redirect the customer to the <code>checkout_url</code> from the create response. We show the QR, wait for the payment, and send the customer back to your <code>return_url</code> when it is paid. No front-end code.</p>
<pre><code data-highlight>// after creating the payment on your server
return redirect()-&gt;away($payment['checkout_url']);</code></pre>
            <p>The hosted page lives at <code>{{ $site }}/pay/{id}</code>. If the store's ARTHIXPAY wallet cannot cover the QR, the page shows the wallet message instead of a QR.</p>

            <h3>Option 2 — Custom checkout with checkout.js (on your own domain)</h3>
            <p>Keep the customer on your own page. Pass the payment <code>id</code> to your front-end and drop in our script — the QR, the live status and the result all appear inside your page, with no redirect. Your secret key stays on your server; the browser only ever sees the payment <code>id</code>.</p>
<pre><code data-highlight>&lt;div id="pay"&gt;&lt;/div&gt;
&lt;script src="{{ $site }}/checkout.js"&gt;&lt;/script&gt;
&lt;script&gt;
  ARTHIXPAY.mount('#pay', {
    payment: 'ORD261223143012A1B2',       // the id from POST /payments
    onPaid: function (p) { window.location = '/thank-you'; },
    onExpired: function () { /* show a retry button */ },
    onError: function (e) { /* e.code, e.message */ }
  });
&lt;/script&gt;</code></pre>

            <h3>Option 3 — Full control</h3>
            <p>Render the QR yourself from <code>qr_text</code> (any QR library) and poll <code>GET /payments/{id}</code> from your server until the status is <code>paid</code>. If you only need the public parts in the browser, these helper endpoints work with the payment <code>id</code> alone and need no API key:</p>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Public checkout endpoints">
                <table>
                    <thead><tr><th>Endpoint</th><th>Returns</th></tr></thead>
                    <tbody>
                        <tr><td><code>GET /pay/{id}</code><br><small>{{ $site }}/pay/{id}</small></td><td>The hosted checkout page (HTML).</td></tr>
                        <tr><td><code>GET {{ $site }}/pay/{id}/info</code></td><td>JSON for drawing your own checkout: <code>id</code>, <code>status</code>, <code>mode</code>, <code>amount</code>, <code>currency</code>, <code>order_id</code>, <code>remarks</code>, <code>business_name</code>, <code>qr_text</code> (null when no QR may be shown), <code>return_url</code> (only once paid) and <code>error</code> (<code>{ code, message }</code> or null).</td></tr>
                        <tr><td><code>GET {{ $site }}/pay/{id}/status</code></td><td>JSON <code>{ "status": "...", "return_url": "..." }</code>. While pending it checks Fonepay first (at most once every 4 seconds per payment), then answers.</td></tr>
                        <tr><td><code>POST {{ $site }}/pay/{id}/simulate</code></td><td>Test mode only. Marks a pending test payment as <code>paid</code> without a real transfer and sends the webhook. Returns JSON to scripts, or redirects back to the hosted page for a form submit.</td></tr>
                    </tbody>
                </table>
            </div>
            <p><b>Either way:</b> a customer coming back is not proof of payment — the webhook and the status endpoint are. Complete the order only when the status is <code>paid</code>.</p>
            <p><b>Test mode.</b> A payment made with a <code>test</code> key shows a <i>Simulate payment</i> button on both the hosted and custom checkout, so you can mark it paid and receive the webhook without a real transfer. <code>live</code> keys must be paid through Fonepay.</p>
        </section>

        <section id="get-payment">
            <h2>Check a payment</h2>
            <p class="endpoint"><b>GET</b> <code>/payments/{id}</code></p>
<pre><code data-highlight>curl {{ $base }}/payments/ORD261223143012A1B2 \
  -H "Authorization: Bearer $ARTHIXPAY_KEY"</code></pre>
            <p>Returns the same fields as the create response, with the latest status. If the payment is still <code>pending</code>, we refresh it with Fonepay before answering — at most once every 4 seconds per payment, so polling more often than that just returns the current state.</p>
            <p>A payment that does not exist for your key returns HTTP <code>404</code> with <code>error.type</code> <code>not_found</code>.</p>
        </section>

        <section id="statuses">
            <h2>Payment statuses</h2>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Payment statuses">
                <table>
                    <thead><tr><th>Status</th><th>Meaning</th><th>What to do</th></tr></thead>
                    <tbody>
                        <tr><td><code>pending</code></td><td>Waiting for the customer or the provider. The QR is valid until <code>expires_at</code>.</td><td>Wait for the webhook or keep polling.</td></tr>
                        <tr><td><code>paid</code></td><td>The provider confirmed the full amount.</td><td>Complete the order. Safe to treat as final.</td></tr>
                        <tr><td><code>review</code></td><td>Something needs a manual check, such as a mismatch on our side.</td><td>Check the payment in the dashboard before fulfilling.</td></tr>
                        <tr><td><code>failed</code></td><td>The payment did not go through.</td><td>Let the customer try again with a new payment.</td></tr>
                        <tr><td><code>expired</code></td><td>The time to pay ran out before a payment was confirmed.</td><td>Create a new payment.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="webhooks">
            <h2>Webhooks</h2>
            <p>Set your webhook address in the dashboard under <b>API Credentials</b> (<a href="{{ route('login') }}">sign in</a> to open it); it must start with <code>https://</code>. When a payment is confirmed we <code>POST</code> a signed JSON event to that address. The event type is <code>payment.&lt;status&gt;</code>; today the confirmed event is <code>payment.paid</code>.</p>
<pre><code data-highlight>{
  "id": "evt_5f3c9a1b2d4e6f70",
  "type": "payment.paid",
  "created": "2026-12-23T14:32:10+05:45",
  "data": {
    "id": "ORD261223143012A1B2",
    "object": "payment",
    "mode": "live",
    "status": "paid",
    "amount": 1250,
    "currency": "NPR",
    "order_id": "1042",
    "remarks": "ORDER1042",
    "fonepay_txn_id": "250...",
    "paid_at": "2026-12-23T14:32:05+05:45"
  }
}</code></pre>
            <h3>Verify the signature</h3>
            <p>Every webhook carries an <code>X-ARTHIXPAY-Signature</code> header of the form <code>sha256=&lt;hex&gt;</code>. It is an HMAC-SHA256 of the raw request body, keyed with your webhook signing secret (shown once when you save your webhook address, and can be rotated there). Always verify it against the raw body before you trust the message:</p>
<pre><code data-highlight>// Laravel — the signing secret is shown once in API Credentials
$expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $webhookSecret);
$received = (string) $request->header('X-ARTHIXPAY-Signature');

abort_unless(hash_equals($expected, $received), 401);

$event = json_decode($request->getContent(), true);
// $event['type'] === 'payment.paid', $event['data']['order_id'], $event['data']['amount'] ...</code></pre>
<pre><code data-highlight>// Node.js (Express) — use the raw body, not a re-serialised object
const crypto = require('crypto');

function verify(rawBody, signature, secret) {
  const expected = 'sha256=' + crypto.createHmac('sha256', secret).update(rawBody).digest('hex');
  const a = Buffer.from(expected);
  const b = Buffer.from(signature || '');
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}</code></pre>
            <h3>Delivery and retries</h3>
            <ul>
                <li>We send the event as soon as the payment is confirmed. Reply with any <code>2xx</code> status quickly (our timeout is 10 seconds) and do the heavy work afterwards.</li>
                <li>Every delivery is recorded in the dashboard under <b>Webhook Log</b>. If your server does not reply <code>2xx</code>, we retry up to <b>5 attempts</b> in total, waiting 1, 2, 4 and 8 minutes between them. Due retries run with <code>php artisan webhook:retry</code> (use a scheduler or cron) and are also nudged along when a later webhook is delivered. You can resend a failed attempt from the Webhook Log.</li>
                <li>Delivery can happen more than once, so save the event <code>id</code> and ignore ids you have already handled. Match the payment with <code>data.id</code> and <code>data.order_id</code>.</li>
                <li>Webhooks are only sent to stores that have saved a webhook address. A test payment marked with <i>Simulate payment</i> sends the webhook too, so you can test the whole flow.</li>
            </ul>
        </section>

        <section id="payment-links">
            <h2>Payment links</h2>
            <p>No code needed: create a shareable payment page from the dashboard under <b>Payments → Payment Links</b> (<a href="{{ route('login') }}">sign in</a> to open it). Send the link on WhatsApp, SMS, email or your website, and your customer pays with any Fonepay-enabled app. Each link opens at <code>{{ $site }}/l/{code}</code>.</p>
            <ul>
                <li><b>Amount:</b> a fixed amount, or let the customer enter the amount with an optional minimum and maximum.</li>
                <li><b>More options:</b> maximum number of payments, expiry date and time, an <code>https://</code> success redirect URL after payment, a reference prefix for your Fonepay statement, pre-filled customer name/phone/email, and an option to collect the customer's address before they pay.</li>
                <li><b>Results:</b> the list shows Active, Inactive, Expired and Exhausted links, with the number of successful payments and the total collected. You can pause and delete links at any time.</li>
                <li><b>Payments:</b> a link payment is a normal payment — it appears under Transactions, sends your webhook, and follows the same wallet and gateway rules. Its order id starts with your reference prefix, or <code>LINK</code> when no prefix is set. Links take live payments once your business is verified and test payments before that.</li>
            </ul>
            <p>Payment links are not part of the REST API; they need no API key and no integration.</p>
        </section>

        <section id="plugins">
            <h2>Plugins</h2>
            <h3>WordPress and WooCommerce</h3>
            <p>Add ARTHIXPAY payments to a WooCommerce store without writing code. It works with the classic checkout and the newer block checkout. Your secret key stays on your server, and orders are marked paid only after ARTHIXPAY confirms the payment.</p>
            <p>The ARTHIXPAY WooCommerce plugin package is being prepared. Until it is released, connect your store through the REST API from your server. Do not install third-party packages claiming to be an official ARTHIXPAY plugin.</p>
            <ol>
                <li>Use your server to create a payment through the ARTHIXPAY REST API.</li>
                <li>Redirect the customer to the returned hosted checkout URL.</li>
                <li>Verify the signed webhook on your server before marking the order as paid.</li>
            </ol>
            <p>If ARTHIXPAY refuses a payment, for example when your wallet is empty, the customer sees ARTHIXPAY's message at checkout and no order is marked paid.</p>

            <h3>Shopify</h3>
            <p>Shopify only allows payment providers it has approved to appear in its checkout, so there is no ARTHIXPAY plugin for Shopify. You can still send customers a ARTHIXPAY payment page (or a <a href="#payment-links">payment link</a>) and confirm their order by hand.</p>

            <h3>Any other website</h3>
            <p>For Laravel, plain PHP, Node.js, Django or any other platform, use the API with <a href="#checkout">hosted checkout or checkout.js</a>. It takes one request from your server and one line on your checkout page.</p>
        </section>

        <section id="wallet">
            <h2>Wallet balance rule</h2>
            <p>Every QR needs money in your ARTHIXPAY wallet. Before it makes a QR, our server checks your wallet. It checks again each time the hosted or custom checkout shows a QR. This applies to every account, every website, payment links and every request, test keys included. It runs only on our server, so nothing in a browser or a direct API call can skip it.</p>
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
    "message": "Please Refill Your ARTHIXPAY Wallet To Generate QR",
    "reason": "insufficient"
  },
  "message": "Please Refill Your ARTHIXPAY Wallet To Generate QR"
}</code></pre>
            <p>The <code>error.code</code> is <code>wallet_insufficient</code> when the balance is empty or cannot cover the fee, <code>plan_limit_reached</code> when your monthly plan limit is reached, and <code>account_suspended</code> when the store is suspended. Always show <code>error.message</code> to the customer.</p>
            <p>The wallet check runs before the idempotency lookup, so a repeated request with the same <code>Idempotency-Key</code> is also refused with <code>402</code> while the wallet cannot cover a QR.</p>
            <p><b>Show this message to your customer.</b> Pass <code>error.message</code> from your server to your checkout page, exactly as written, where the QR would go:</p>
<pre><code data-highlight>// PHP, on your server
$res = $http-&gt;post('{{ $base }}/payments', $body);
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
            <p>Errors are JSON objects with an <code>error</code> object containing a <code>type</code> and a <code>message</code> you can show to a developer or, for wallet errors, to the customer.</p>
<pre><code data-highlight>{
  "error": {
    "type": "invalid_request",
    "message": "The order id field is required.",
    "fields": {
      "order_id": ["The order id field is required."]
    }
  }
}</code></pre>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Error codes">
                <table>
                    <thead><tr><th>HTTP status</th><th><code>error.type</code></th><th>Meaning</th></tr></thead>
                    <tbody>
                        <tr><td><code>401</code></td><td><code>authentication_error</code></td><td>The API key is missing or wrong.</td></tr>
                        <tr><td><code>402</code></td><td><code>wallet_insufficient</code>, <code>plan_limit_reached</code>, <code>account_suspended</code></td><td>Your ARTHIXPAY wallet can't cover this QR, or your plan limit is reached. No payment is created. Show <code>error.message</code> to the customer. See <a href="#wallet">Wallet balance rule</a>.</td></tr>
                        <tr><td><code>403</code></td><td><code>account_suspended</code></td><td>This store cannot accept payments through ARTHIXPAY right now.</td></tr>
                        <tr><td><code>404</code></td><td><code>not_found</code></td><td>No payment with that id exists for your API key.</td></tr>
                        <tr><td><code>422</code></td><td><code>invalid_request</code></td><td>A field is missing or not valid. <code>error.message</code> names the first problem and <code>error.fields</code> lists every field error.</td></tr>
                        <tr><td><code>422</code></td><td><code>gateway_not_connected</code></td><td>The store has not connected and verified a Fonepay gateway yet.</td></tr>
                        <tr><td><code>422</code></td><td><code>gateway_error</code></td><td>Fonepay could not create the QR right now (for example, the merchant's FoneBiz login failed). The message says why. Try again, or check the gateway under Payment Gateway.</td></tr>
                        <tr><td><code>429</code></td><td>—</td><td>Too many requests. Wait and retry; see <a href="#rate-limits">Rate limits</a>.</td></tr>
                        <tr><td><code>5xx</code></td><td>—</td><td>A problem on our side. Try again with the same <code>Idempotency-Key</code>.</td></tr>
                    </tbody>
                </table>
            </div>
            <p>Gateway errors look like this:</p>
<pre><code data-highlight>{
  "error": {
    "type": "gateway_not_connected",
    "message": "This account has not connected Fonepay yet."
  }
}</code></pre>
        </section>

        <section id="rate-limits">
            <h2>Rate limits</h2>
            <ul>
                <li>The API allows <b>60 requests per minute</b> per IP address across all API endpoints. Over the limit you get HTTP <code>429</code>; wait for the time in the <code>Retry-After</code> header (or the next minute) and retry.</li>
                <li><code>GET /payments/{id}</code> only asks Fonepay once every 4 seconds per payment, so polling every 3–5 seconds is fine and cheap. Do not poll faster than you need.</li>
                <li>Public payment-link submissions are limited to 20 requests per minute per IP address.</li>
            </ul>
        </section>

        <section id="go-live">
            <h2>Before you go live</h2>
            <ul>
                <li>Complete your business verification and create a live key (<code>apx_live_</code>) under API Credentials.</li>
                <li>Connect and verify your Fonepay gateway under Payment Gateway, and keep money in your ARTHIXPAY wallet.</li>
                <li>Complete an order only when its status is <code>paid</code>.</li>
                <li>Check the <code>X-ARTHIXPAY-Signature</code> on every webhook, using the raw request body.</li>
                <li>Compare <code>order_id</code> and <code>amount</code> with your own order before fulfilling it, and ignore webhook event ids you have already handled.</li>
                <li>Test a paid, a simulated and an expired payment, and check that a failed webhook delivery is retried or resent.</li>
                <li>Keep live keys and webhook secrets out of your code repository and front-end.</li>
            </ul>
            <p><a class="button button-primary" href="{{ route('contact', ['topic' => 'access']) }}">Request test keys</a></p>
        </section>
    </div>
</div>
@endsection
