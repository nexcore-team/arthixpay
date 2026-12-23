# Fonepay relay (for Vercel / cloud hosting)

Fonepay's FoneBiz portal (`corporate-kong.fonepay.com`, `163.128.44.81`) drops TCP
connections from cloud/Vercel IP ranges. Probes from Vercel `sin1` and `bom1`, and
from independent test nodes in India, Singapore, Hong Kong, Japan, Europe and the
Americas, all timed out at TCP connect, while a Nepali ISP connection reached it in
about a second. Raising HTTP timeouts alone cannot fix that.

Use one of these options so the app calls Fonepay from a network it accepts.

## 1. Relay hosted on a Nepali network

Run [fonepay-relay.mjs](fonepay-relay.mjs) (Node.js 18+, no dependencies) on a
machine/server in Nepal that is reachable from Vercel over HTTPS:

```sh
RELAY_TOKEN=some-long-random-string PORT=8787 node deploy/fonepay-relay.mjs
```

Expose port `8787` over HTTPS (Caddy/Nginx with a domain, or a Cloudflare Tunnel
during testing) and set these in Vercel -> Project Settings -> Environment
Variables, then redeploy:

```
ARTHIXPAY_FONEPAY_PORTAL_BASE=https://relay.example.com/corporate
ARTHIXPAY_FONEPAY_RELAY_TOKEN=some-long-random-string
```

`RELAY_TOKEN` is optional but recommended for any public relay; if the relay sets
it, the app must send the same value.

The relay only forwards requests whose path starts with `/corporate/` to
`https://corporate-kong.fonepay.com`, answers `GET /healthz` with `ok`, and never
logs request bodies, cookies or Authorization headers. The Laravel code needs no
other change; existing FoneBiz logins, QR creation and payment checks use the
same endpoints through the relay.

If the relay gets Fonepay's "Access Denied" WAF page, switch the relay to a
cleaner Nepali IP (many cloud/datacenter ranges and IPs that sent repeated failed
logins are filtered). The app shows a specific error for that case in the
dashboard and in Laravel logs.

## 2. HTTP / SOCKS proxy in Nepal

If you already have an HTTP or SOCKS proxy on a Nepali network that Vercel can
reach, set instead:

```
ARTHIXPAY_FONEPAY_PROXY=http://user:pass@proxy-host:8080
```

(`socks5://user:pass@host:1080` also works.) The proxy tunnels TLS end-to-end to
Fonepay, so it must allow HTTPS `CONNECT` to `corporate-kong.fonepay.com:443`.

## 3. Move the app to a Nepal-friendly host

The same Laravel app runs on a Nepal-hosted VPS or shared host (PHP 8.4,
Composer, MySQL/SQLite). On that host `ARTHIXPAY_FONEPAY_PORTAL_BASE` is not
needed and `corporate-kong.fonepay.com` is used directly.

## Testing after setup

Open **Dashboard -> Payment Gateway -> Test a live payment** and create a test QR.
If it still fails:

- `Could not reach Fonepay from this server (network timeout)`: the env variable
  is not set on the running deployment, or the relay/proxy itself is unreachable.
- `Fonepay blocked the request (Access Denied)`: the relay IP is being filtered
  by Fonepay's WAF; use a different Nepali IP.
- `Fonepay request failed (HTTP ...)` or a login error: the relay works but the
  merchant's FoneBiz credentials/account need attention.
