# ARTHIXPAY API Documentation

Official API base URL: **https://arthixpay-teal.vercel.app/api/v1**

Website and hosted checkout origin: **https://arthixpay-teal.vercel.app**

All API requests use HTTPS and JSON. Currency is NPR. Amounts in request/response bodies are in Nepalese rupees (decimal), while internal ledger values are stored in paisa.

## Authentication

Create an API key in Dashboard → API Credentials. Send it from your server:

```http
Authorization: Bearer apx_test_YOUR_KEY
Content-Type: application/json
Accept: application/json
```

Test keys create test-mode payments; live keys create live-mode payments. Never expose a secret API key in browser JavaScript, a mobile app, or a public repository.

## Create a payment

`POST https://arthixpay-teal.vercel.app/api/v1/payments`

Required fields:
- `amount`: number, minimum 1 NPR, maximum 1,000,000 NPR.
- `order_id`: string, your unique order reference, max 64 characters.

Optional fields:
- `currency`: only `NPR`.
- `remarks`: letters and numbers only, max 25 characters.
- `customer`: customer name/reference, max 120 characters.
- `return_url`: HTTPS URL to return the customer after checkout.

Example:

```bash
curl -X POST 'https://arthixpay-teal.vercel.app/api/v1/payments' \
  -H 'Authorization: Bearer apx_test_YOUR_KEY' \
  -H 'Content-Type: application/json' \
  -H 'Idempotency-Key: order-1042' \
  -d '{
    "amount": 1250.00,
    "currency": "NPR",
    "order_id": "ORDER1042",
    "customer": "A Customer",
    "remarks": "ORDER1042",
    "return_url": "https://merchant.example/checkout/return"
  }'
```

The idempotency key prevents duplicate payments when the same create request is retried. Keep it stable for the same merchant order.

Successful creation returns HTTP 201 and a payment object containing:
- `id`: ARTHIXPAY payment reference.
- `status`: normally `pending` until verified.
- `amount`, `currency`, `order_id`, `qr_text`.
- `checkout_url`: hosted checkout URL at `https://arthixpay-teal.vercel.app/pay/{reference}`.
- `expires_at`, `created_at`, and optional `return_url`.

## Retrieve payment status

`GET https://arthixpay-teal.vercel.app/api/v1/payments/{payment_id}`

Send the same Bearer API key. The payment lookup is scoped to the authenticated business. Pending payments may be refreshed against the connected payment gateway before the response is returned.

## Hosted checkout

Redirect the customer to the exact `checkout_url` returned by the create-payment response. Do not construct a checkout URL from an untrusted client value. Customers can also use `qr_text` to render a QR on a merchant-controlled page.

## Payment statuses

- `pending`: payment initiated; wait for a verified result.
- `paid`: provider verification succeeded.
- `failed`: provider reports a failure.
- `expired`: payment window ended without confirmation.

Only fulfill an order after a trusted server-side status lookup or a verified webhook. A browser redirect, screenshot, or customer claim is not proof of payment.

## Webhooks

Configure your HTTPS webhook URL and secret in Dashboard → API Credentials. Webhook notifications are signed; verify the signature using the configured webhook secret and the exact raw request body according to the webhook event/signature headers delivered by ARTHIXPAY. Return a 2xx response promptly. Make webhook processing idempotent because delivery can be retried. For exact signature header names, use the webhook example shown in the live dashboard docs and inspect the current webhook implementation before deploying a receiver.

## Idempotency and safe retries

Send a unique `Idempotency-Key` for each merchant order. Retry network failures with the same key. Do not create a new key on every retry. Do not retry payment mutations blindly after an ambiguous timeout; first retrieve the existing payment.

## Errors

Responses use JSON. Common HTTP statuses:
- `201`: payment created.
- `200`: existing idempotent payment or successful lookup.
- `401/403`: missing/invalid API key or access denied.
- `402`: wallet balance or wallet policy prevents QR generation.
- `404`: payment reference not found for this business.
- `422`: validation, gateway or payment creation error.
- `429`: rate limit reached.

Error bodies include an `error.type` and human-readable `error.message`; validation errors may include `error.fields`.

## QR generation performance

The create-payment response includes `Server-Timing: qr;dur={milliseconds}` and `X-ARTHIXPAY-Time-Ms` headers measuring server-side request duration. This duration includes the synchronous QR creation path and provider/network latency; it is not a guarantee of Fonepay's response time. ARTHIXPAY reuses an unexpired pending QR for the same business, order ID, amount and remarks to avoid unnecessary duplicate QR creation. Measure production latency across multiple requests before making a speed claim.

## Wallet rule

A business wallet must have sufficient available balance under its plan/fee rules before QR generation. If the API returns HTTP 402, open Dashboard → Wallet Ledger and review the balance/top-up status.

## Rate limits

The versioned API is rate-limited to 60 requests per minute per authenticated API-key route group. Respect HTTP 429 and back off before retrying.

## Payment Links

Payment Links are a dashboard product feature requested for a future release. They are not currently exposed as a documented public API endpoint. Do not assume an endpoint exists until it appears in this document and the live dashboard.

## Environments

Use test API keys for integration testing and live API keys only after business verification, gateway connection, and wallet readiness. Base URL remains the same; key mode determines the payment mode.

## Support and security

Keep API keys and webhook secrets private. Rotate exposed credentials. Never store provider passwords in client-side code. Use HTTPS for API, return, and webhook URLs.
