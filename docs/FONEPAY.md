# Fonepay / FoneBiz integration

ARTHIXPAY connects to a merchant's FoneBiz corporate account using the FoneBiz username and password. It does not request a merchant code, HMAC secret key, or merchant API key.

## How it works

- All FoneBiz calls are made server-side. The browser never receives the portal access token or cookies.
- Login uses FoneBiz's corporate email lookup and corporate login endpoints. Accounts requiring OTP/2FA cannot use this automatic login flow.
- After login, ARTHIXPAY loads the merchant hierarchy and active linked-merchants list. The linked merchant ID is used in the dynamic QR URL and filtered transaction query. The hierarchy's sub-merchant and terminal IDs are sent in the QR request body.
- Dynamic QR data is read from `data.qrMessage`.
- Payment status is based on `paymentStatus` (for example, `Success`). `settlementStatus: PENDING` is a separate settlement state and does not mean the customer payment is unpaid.
- FoneBiz tokens, cookies, IDs, and saved credentials are kept server-side. Laravel encrypted casts protect saved credentials and session state using `APP_KEY`.

## Important limitations

This integration uses internal FoneBiz corporate portal endpoints. It is **not** the official Fonepay Dynamic QR HMAC API and is not an officially documented public merchant API. Fonepay can change or restrict these endpoints without notice. OTP/2FA is not automated. Use only an account you are authorized to access, preferably a limited FoneBiz sub-user.

A foreign cloud host may be unable to reach the portal or may receive a gateway/sign-in HTML response instead of JSON. Test the connection and a small-value payment from the actual deployed network before accepting customer payments.

## Environment

```dotenv
ARTHIXPAY_FONEPAY_PORTAL_BASE=https://corporate-kong.fonepay.com/corporate
ARTHIXPAY_FONEPAY_TIMEOUT=30
ARTHIXPAY_FONEPAY_QR_TIMEOUT=10
```

Never log passwords, authorization headers, cookies, or access tokens. Do not treat an HTTP 200/202 response alone as a successful QR or payment; require a valid `qrMessage` for QR creation and a matching successful transaction for payment confirmation.


## Optional Nepal relay (for hosting-region network blocks)

ARTHIXPAY supports the NexPay-style host-rewrite relay pattern. Set
`ARTHIXPAY_FONEPAY_RELAY` to the HTTPS base URL of a relay you control. A
request to `https://corporate-kong.fonepay.com/corporate/auth/...` is sent to
`https://YOUR-RELAY/corporate-kong.fonepay.com/corporate/auth/...`.

The relay must securely forward only approved `*.fonepay.com` hosts, preserve
the method, query string, JSON body and authorization headers, and return the
upstream status/body. If Fonepay blocks the Vercel egress region, the relay
must use an authorized Nepal-based upstream/tunnel. Do not use a third-party
relay without permission and private access controls. NexPay's relay is not
configured as ARTHIXPAY's default because its allowlist may only authorize
NexPay's own server.

Login and QR-creation requests are not automatically replayed after network
failures, avoiding repeated sign-in attempts or duplicate QR creation.
