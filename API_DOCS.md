# ARTHIXPAY API documentation

Create a payment, send the customer to pay, and receive the result on your server.

- **Base URL:** `https://arthixpay-api2.vercel.app/api/v1`
- **Website / docs:** `https://arthixpay-api2.vercel.app/docs`
- **Format:** JSON over HTTPS
- **Currency:** NPR only (Nepalese rupees, up to 2 decimals)
- **Times:** ISO 8601 with a timezone offset (for example `2026-12-23T20:30:12+05:45`)

---

## Contents

1. [Basics](#basics)
2. [Authentication](#authentication)
3. [Create a payment](#create-a-payment)
4. [Send the customer to pay](#send-the-customer-to-pay)
5. [Check a payment](#check-a-payment)
6. [Payment statuses](#payment-statuses)
7. [Webhooks](#webhooks)
8. [Payment links](#payment-links)
9. [Plugins](#plugins)
10. [Wallet balance rule](#wallet-balance-rule)
11. [Errors](#errors)
12. [Rate limits](#rate-limits)
13. [Before you go live](#before-you-go-live)

---

## Basics

All requests go to the address below, over HTTPS. Send and receive JSON.

```
https://arthixpay-api2.vercel.app/api/v1
```

| Method | Path | What it does |
| --- | --- | --- |
| `POST` | `/payments` | Create a payment and get its `id`, `checkout_url` and `qr_text`. |
| `GET` | `/payments/{id}` | Check one payment and get its latest status. |

Both endpoints need your secret API key. The public payment page (`https://arthixpay-api2.vercel.app/pay/{id}`) and the embedded checkout script do not.

Send an `Idempotency-Key` header that is unique to each order. If the same key is sent again for your business, the first payment is returned with HTTP `200` instead of creating a second one. A new payment returns HTTP `201`.

### Response headers for speed

`POST /payments` includes two timing headers so you can see how long QR creation took:

```
Server-Timing: qr;dur=412
X-ARTHIXPAY-Time-Ms: 412
```

If a still-valid pending payment exists for the same `order_id`, amount and remarks (for example on a retry or refresh), it is reused instead of creating a second QR.

---

## Authentication

Send your secret API key in the `Authorization` header. You can also send it as an `X-API-Key` header.

```http
Authorization: Bearer apx_test_your_key
```

- **Test key** — starts with `apx_test_`. Creates test-mode payments. They work end to end, and on the checkout page a **Simulate payment** button marks the payment paid without a real transfer. No plan fee is charged.
- **Live key** — starts with `apx_live_`. Creates live-mode payments that must be paid through Fonepay. The plan fee is taken from your wallet when a live payment succeeds.

Create and manage keys in the dashboard under **API Credentials**. Live keys are available once your business is verified.

Use the key only on your server. Do not put it in a web page, a mobile app or a public code repository.

A missing or unknown key gets HTTP `401`:

```json
{
  "error": {
    "type": "authentication_error",
    "message": "No API key. Send it as \"Authorization: Bearer <key>\"."
  }
}
```

A suspended store gets HTTP `403` with `error.type` `account_suspended`.

---

## Create a payment

`POST /payments`

Creates a Fonepay dynamic QR for the amount and returns everything your checkout needs. The payment starts as `pending` and expires after 10 minutes by default.

### Request fields

| Field | Type | Description |
| --- | --- | --- |
| `amount` | number | **Required.** The amount in rupees, with up to two decimals. Minimum `1`, maximum `1000000`. |
| `currency` | string | Optional. `NPR` (the only supported currency, and the default). |
| `order_id` | string | **Required.** Your own order or invoice number, up to 64 characters. |
| `remarks` | string | Optional. Text the customer sees in their bank app and on your Fonepay statement. Letters and numbers only (`A-Z`, `a-z`, `0-9`), up to 25 characters. Fonepay rejects spaces and symbols, so `ORDER1042` works and `Order 1042` does not. If left out, the payment id is used in the QR. |
| `customer` | string | Optional. A customer name or reference shown in your dashboard, up to 120 characters. |
| `return_url` | string | Optional. An `https://` address (up to 255 characters) the customer is sent back to after paying. Recommended. |
| `Idempotency-Key` | header | Optional. A unique value per order (for example `order-1042`). Repeating the request with the same key returns the same payment instead of making a new one. |

### Example: cURL

```bash
curl https://arthixpay-api2.vercel.app/api/v1/payments \
  -H "Authorization: Bearer $ARTHIXPAY_KEY" \
  -H "Idempotency-Key: order-1042" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 1250,
    "currency": "NPR",
    "order_id": "1042",
    "remarks": "ORDER1042",
    "customer": "Sita Sharma",
    "return_url": "https://yourshop.example/orders/1042"
  }'
```

### Example: Laravel (PHP)

```php
// create a payment
$payment = Http::withToken(config('services.arthixpay.key'))
    ->withHeaders(['Idempotency-Key' => 'order-1042'])
    ->post('https://arthixpay-api2.vercel.app/api/v1/payments', [
        'amount' => 1250,
        'currency' => 'NPR',
        'order_id' => '1042',
        'remarks' => 'ORDER1042',
        'customer' => 'Sita Sharma',
        'return_url' => route('orders.show', 1042),
    ])
    ->throw()
    ->json();

// send the customer to the payment page
return redirect()->away($payment['checkout_url']);
```

### Example: Node.js

```js
// create a payment
const response = await fetch('https://arthixpay-api2.vercel.app/api/v1/payments', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${process.env.ARTHIXPAY_KEY}`,
    'Idempotency-Key': 'order-1042',
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    amount: 1250,
    currency: 'NPR',
    order_id: '1042',
    remarks: 'ORDER1042',
    customer: 'Sita Sharma',
    return_url: 'https://yourshop.example/orders/1042',
  }),
});

const payment = await response.json();
// then send the customer to payment.checkout_url
```

### Response

HTTP `201` with the new payment:

```json
{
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
  "checkout_url": "https://arthixpay-api2.vercel.app/pay/ORD261223143012A1B2",
  "return_url": "https://yourshop.example/orders/1042",
  "fonepay_txn_id": null,
  "paid_at": null,
  "expires_at": "2026-12-23T14:40:12+05:45",
  "created_at": "2026-12-23T14:30:12+05:45"
}
```

| Field | Type | Description |
| --- | --- | --- |
| `id` | string | The payment id. Use it as `{id}` in the other endpoints. Treat it as an opaque value. |
| `object` | string | Always `payment`. |
| `mode` | string | `test` or `live`, taken from the API key used. |
| `status` | string | `pending`, `paid`, `review`, `failed` or `expired`. See [Payment statuses](#payment-statuses). |
| `amount` | number | The amount in rupees. |
| `currency` | string | `NPR`. |
| `order_id` | string | The order number you sent. |
| `remarks` | string or null | The remarks you sent. |
| `customer` | string or null | The customer name or reference you sent. |
| `qr_text` | string | The Fonepay QR payload. Render it with any QR library, or just use `checkout_url`. |
| `checkout_url` | string | Our hosted payment page for this payment. |
| `return_url` | string or null | The address the customer returns to after paying. |
| `fonepay_txn_id` | string or null | The Fonepay transaction id once the payment is confirmed. |
| `paid_at` | string or null | When the payment was confirmed (ISO 8601, with offset). |
| `expires_at` | string | When the QR stops being valid (ISO 8601, with offset). 10 minutes after creation by default. |
| `created_at` | string | When the payment was created (ISO 8601, with offset). |

### Idempotency

Send the same `Idempotency-Key` again (for example after a network timeout) and you get the existing payment back with HTTP `200` and the same `id`. Without the header, every request creates a new payment. Use a new key for each new order.

---

## Send the customer to pay

There are three ways to show the payment to your customer. All of them start the same way: your server creates the payment above and gets back an `id` and a `checkout_url`. Pick one.

### Option 1 — Hosted checkout (quickest)

Redirect the customer to the `checkout_url` from the create response. We show the QR, wait for the payment, and send the customer back to your `return_url` when it is paid. No front-end code.

```php
// after creating the payment on your server
return redirect()->away($payment['checkout_url']);
```

The hosted page lives at `https://arthixpay-api2.vercel.app/pay/{id}`. If the store's ARTHIXPAY wallet cannot cover the QR, the page shows the wallet message instead of a QR.

### Option 2 — Custom checkout with `checkout.js` (on your own domain)

Keep the customer on your own page. Pass the payment `id` to your front-end and drop in our script — the QR, the live status and the result all appear inside your page, with no redirect. Your secret key stays on your server; the browser only ever sees the payment `id`.

```html
<div id="pay"></div>
<script src="https://arthixpay-api2.vercel.app/checkout.js"></script>
<script>
  ARTHIXPAY.mount('#pay', {
    payment: 'ORD261223143012A1B2',        // the id from POST /payments
    onPaid: function (p) { window.location = '/thank-you'; },
    onExpired: function () { /* show a retry button */ },
    onError: function (e) { /* e.code, e.message */ }
  });
</script>
```

### Option 3 — Full control

Render the QR yourself from `qr_text` (any QR library) and poll `GET /payments/{id}` from your server until the status is `paid`. If you only need the public parts in the browser, these helper endpoints work with the payment `id` alone and need no API key:

| Endpoint | Returns |
| --- | --- |
| `GET https://arthixpay-api2.vercel.app/pay/{id}` | The hosted checkout page (HTML). |
| `GET https://arthixpay-api2.vercel.app/pay/{id}/info` | JSON for drawing your own checkout: `id`, `status`, `mode`, `amount`, `currency`, `order_id`, `remarks`, `business_name`, `qr_text` (null when no QR may be shown), `return_url` (only once paid) and `error` (`{ code, message }` or null). |
| `GET https://arthixpay-api2.vercel.app/pay/{id}/status` | JSON `{ "status": "...", "return_url": "..." }`. While pending it checks Fonepay first (at most once every 4 seconds per payment), then answers. |
| `POST https://arthixpay-api2.vercel.app/pay/{id}/simulate` | Test mode only. Marks a pending test payment as `paid` without a real transfer and sends the webhook. Returns JSON to scripts, or redirects back to the hosted page for a form submit. |

**Either way:** a customer coming back is not proof of payment — the webhook and the status endpoint are. Complete the order only when the status is `paid`.

**Test mode.** A payment made with a `test` key shows a **Simulate payment** button on both the hosted and custom checkout, so you can mark it paid and receive the webhook without a real transfer. `live` keys must be paid through Fonepay.

---

## Check a payment

`GET /payments/{id}`

```bash
curl https://arthixpay-api2.vercel.app/api/v1/payments/ORD261223143012A1B2 \
  -H "Authorization: Bearer $ARTHIXPAY_KEY"
```

Returns the same fields as the create response, with the latest status. If the payment is still `pending`, we refresh it with Fonepay before answering — at most once every 4 seconds per payment, so polling more often than that just returns the current state.

A payment that does not exist for your key returns HTTP `404` with `error.type` `not_found`.

---

## Payment statuses

| Status | Meaning | What to do |
| --- | --- | --- |
| `pending` | Waiting for the customer or the provider. The QR is valid until `expires_at`. | Wait for the webhook or keep polling. |
| `paid` | The provider confirmed the full amount. | Complete the order. Safe to treat as final. |
| `review` | Something needs a manual check, such as a mismatch on our side. | Check the payment in the dashboard before fulfilling. |
| `failed` | The payment did not go through. | Let the customer try again with a new payment. |
| `expired` | The time to pay ran out before a payment was confirmed. | Create a new payment. |

---

## Webhooks

Set your webhook address in the dashboard under **API Credentials** (it must start with `https://`). When a payment is confirmed we `POST` a signed JSON event to that address. The event type is `payment.<status>`; today the confirmed event is `payment.paid`.

```json
{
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
}
```

### Request headers

| Header | Value |
| --- | --- |
| `Content-Type` | `application/json` |
| `X-ARTHIXPAY-Signature` | `sha256=<hex>` — HMAC-SHA256 of the raw request body, keyed with your webhook signing secret |
| `User-Agent` | `ARTHIXPAY-Webhook/1` |

The signing secret is shown once when you save your webhook address, and can be rotated in API Credentials.

### Verify the signature

Always verify against the raw request body before you trust the message.

**Laravel / PHP**

```php
// Laravel — the signing secret is shown once in API Credentials
$expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $webhookSecret);
$received = (string) $request->header('X-ARTHIXPAY-Signature');

abort_unless(hash_equals($expected, $received), 401);

$event = json_decode($request->getContent(), true);
// $event['type'] === 'payment.paid', $event['data']['order_id'], $event['data']['amount'] ...
```

**Node.js (Express)**

```js
// use the raw body, not a re-serialised object
const crypto = require('crypto');

function verify(rawBody, signature, secret) {
  const expected = 'sha256=' + crypto.createHmac('sha256', secret).update(rawBody).digest('hex');
  const a = Buffer.from(expected);
  const b = Buffer.from(signature || '');
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}
```

### Delivery and retries

- We send the event as soon as the payment is confirmed. Reply with any `2xx` status quickly (our timeout is 10 seconds) and do the heavy work afterwards.
- Every delivery is recorded in the dashboard under **Webhook Log**. If your server does not reply `2xx`, we retry up to **5 attempts** in total, waiting 1, 2, 4 and 8 minutes between them. Due retries run with `php artisan webhook:retry` (use a scheduler or cron) and are also nudged along when a later webhook is delivered. You can resend a failed attempt from the Webhook Log.
- Delivery can happen more than once, so save the event `id` and ignore ids you have already handled. Match the payment with `data.id` and `data.order_id`.
- Webhooks are only sent to stores that have saved a webhook address. A test payment marked with **Simulate payment** sends the webhook too, so you can test the whole flow.

---

## Payment links

No code needed: create a shareable payment page from the dashboard under **Payments → Payment Links**. Send the link on WhatsApp, SMS, email or your website, and your customer pays with any Fonepay-enabled app. Each link opens at:

```
https://arthixpay-api2.vercel.app/l/{code}
```

- **Amount:** a fixed amount, or let the customer enter the amount with an optional minimum and maximum.
- **More options:** maximum number of payments, expiry date and time, an `https://` success redirect URL after payment, a reference prefix for your Fonepay statement, pre-filled customer name/phone/email, and an option to collect the customer's address before they pay.
- **Results:** the list shows Active, Inactive, Expired and Exhausted links, with the number of successful payments and the total collected. You can pause and delete links at any time.
- **Payments:** a link payment is a normal payment — it appears under Transactions, sends your webhook, and follows the same wallet and gateway rules. Its order id starts with your reference prefix, or `LINK` when no prefix is set. Links take live payments once your business is verified and test payments before that.
- **Expiry / limits:** when a link expires, is paused, or reaches its maximum payments, the page stops accepting payments and tells the customer to ask the store for a new link.

Payment links are not part of the REST API; they need no API key and no integration.

---

## Plugins

### WordPress and WooCommerce

Add ARTHIXPAY payments to a WooCommerce store without writing code. It works with the classic checkout and the newer block checkout. Your secret key stays on your server, and orders are marked paid only after ARTHIXPAY confirms the payment.

The ARTHIXPAY WooCommerce plugin package is being prepared. Until it is released, connect your store through the REST API from your server. Do not install third-party packages claiming to be an official ARTHIXPAY plugin.

1. Use your server to create a payment through the ARTHIXPAY REST API.
2. Redirect the customer to the returned hosted checkout URL.
3. Verify the signed webhook on your server before marking the order as paid.

If ARTHIXPAY refuses a payment, for example when your wallet is empty, the customer sees ARTHIXPAY's message at checkout and no order is marked paid.

### Shopify

Shopify only allows payment providers it has approved to appear in its checkout, so there is no ARTHIXPAY plugin for Shopify. You can still send customers a ARTHIXPAY payment page (or a payment link) and confirm their order by hand.

### Any other website

For Laravel, plain PHP, Node.js, Django or any other platform, use the API with hosted checkout or `checkout.js`. It takes one request from your server and one line on your checkout page.

---

## Wallet balance rule

Every QR needs money in your ARTHIXPAY wallet. Before it makes a QR, our server checks your wallet. It checks again each time the hosted or custom checkout shows a QR. This applies to every account, every website, payment links and every request, test keys included. It runs only on our server, so nothing in a browser or a direct API call can skip it.

- **Every plan:** the wallet balance must be above Rs 0.
- **Plans with a % fee** (Pay as you go — 0.6% at the time of writing): the balance must also cover the fee on this payment and on your other live QRs that are still open. When a live payment succeeds, the fee is taken from the wallet.
- **Monthly plans** are paid from the wallet each month at the plan's current price. When a month is due, the next QR renews it automatically. If the wallet can't cover it, QRs stop with the same message until it is refilled.
- **Monthly limit:** a live QR that would take the month's payments past your plan's limit is refused with HTTP `402` and code `plan_limit_reached`. Show its `error.message` the same way.
- **Balance can't be checked:** no QR is made.

When the rule stops a payment, `POST /payments` returns HTTP `402` and no payment is created:

```json
{
  "error": {
    "type": "wallet_insufficient",
    "code": "wallet_insufficient",
    "message": "Please Refill Your ARTHIXPAY Wallet To Generate QR",
    "reason": "insufficient"
  },
  "message": "Please Refill Your ARTHIXPAY Wallet To Generate QR"
}
```

The `error.code` is:

- `wallet_insufficient` — the balance is empty or cannot cover the fee (`error.reason` explains more: `empty`, `zero`, `insufficient`, `plan_unpaid`, `unavailable`),
- `plan_limit_reached` — your monthly plan limit is reached,
- `account_suspended` — the store is suspended.

Always show `error.message` to the customer.

The wallet check runs before the idempotency lookup, so a repeated request with the same `Idempotency-Key` is also refused with `402` while the wallet cannot cover a QR.

**Show this message to your customer.** Pass `error.message` from your server to your checkout page, exactly as written, where the QR would go:

```php
// PHP, on your server
$res = $http->post('https://arthixpay-api2.vercel.app/api/v1/payments', $body);
if ($res->status() === 402) {
    return view('checkout', ['payError' => $res->json('error.message')]);
}
```

```html
<!-- On your checkout page, with checkout.js -->
<div id="pay"></div>
<script>
  ARTHIXPAY.showError('#pay', <?php echo json_encode($payError); ?>);   // shows the message in a red box
</script>
```

If the wallet runs out while a QR is open, the hosted checkout replaces the QR with the same message. The custom checkout does too, and calls your `onError` with `{ code: 'wallet_insufficient', message }`. `GET /pay/{id}/info` then returns `qr_text: null` and an `error` object.

---

## Errors

Errors are JSON objects with an `error` object containing a `type` and a `message` you can show to a developer or, for wallet errors, to the customer.

```json
{
  "error": {
    "type": "invalid_request",
    "message": "The order id field is required.",
    "fields": {
      "order_id": ["The order id field is required."]
    }
  }
}
```

| HTTP status | `error.type` | Meaning |
| --- | --- | --- |
| `401` | `authentication_error` | The API key is missing or wrong. |
| `402` | `wallet_insufficient`, `plan_limit_reached`, `account_suspended` | Your ARTHIXPAY wallet can't cover this QR, or your plan limit is reached. No payment is created. Show `error.message` to the customer. See [Wallet balance rule](#wallet-balance-rule). |
| `403` | `account_suspended` | This store cannot accept payments through ARTHIXPAY right now. |
| `404` | `not_found` | No payment with that id exists for your API key. |
| `422` | `invalid_request` | A field is missing or not valid. `error.message` names the first problem and `error.fields` lists every field error. |
| `422` | `gateway_not_connected` | The store has not connected and verified a Fonepay gateway yet. |
| `422` | `gateway_error` | Fonepay could not create the QR right now (for example, the merchant's FoneBiz login failed). The message says why. Try again, or check the gateway under Payment Gateway. |
| `429` | — | Too many requests. Wait and retry; see [Rate limits](#rate-limits). |
| `5xx` | — | A problem on our side. Try again with the same `Idempotency-Key`. |

Gateway errors look like this:

```json
{
  "error": {
    "type": "gateway_not_connected",
    "message": "This account has not connected Fonepay yet."
  }
}
```

---

## Rate limits

- The API allows **60 requests per minute** per IP address across all API endpoints. Over the limit you get HTTP `429`; wait for the time in the `Retry-After` header (or the next minute) and retry.
- `GET /payments/{id}` only asks Fonepay once every 4 seconds per payment, so polling every 3–5 seconds is fine and cheap. Do not poll faster than you need.
- Public payment-link submissions are limited to 20 requests per minute per IP address.

---

## Before you go live

- Complete your business verification and create a live key (`apx_live_`) under **API Credentials**.
- Connect and verify your Fonepay gateway under **Payment Gateway**, and keep money in your ARTHIXPAY wallet.
- Complete an order only when its status is `paid`.
- Check the `X-ARTHIXPAY-Signature` on every webhook, using the raw request body.
- Compare `order_id` and `amount` with your own order before fulfilling it, and ignore webhook event ids you have already handled.
- Test a paid, a simulated and an expired payment, and check that a failed webhook delivery is retried or resent.
- Keep live keys and webhook secrets out of your code repository and front-end.

---

## Quick reference

```
Base URL: https://arthixpay-api2.vercel.app/api/v1
Auth:     Authorization: Bearer apx_test_...  or  apx_live_...
          (or X-API-Key: apx_...)

POST /payments            -> 201 new payment | 200 replay (same Idempotency-Key)
GET  /payments/{id}       -> 200 payment | 404 not_found

Hosted checkout:          https://arthixpay-api2.vercel.app/pay/{id}
Embedded checkout script: https://arthixpay-api2.vercel.app/checkout.js
Payment link page:        https://arthixpay-api2.vercel.app/l/{code}

Webhook:                  POST to your URL, X-ARTHIXPAY-Signature: sha256=<hmac>
                          event type payment.paid, up to 5 attempts (1, 2, 4, 8 min)
```
