# ARTHIXPAY — Vercel + Neon deployment

This is a Laravel 13 application served by FrankenPHP inside Vercel's Container Runtime. The production Vercel project is `arthixpay`, linked to private GitHub repository `nexcore-team/arthixpay` on branch `main`. Do not use the separate `arthixpay-v2` repository.

## Neon database

The connected Neon project is `arthixpay`, with the `production` branch in `aws-ap-southeast-1` (Singapore). Use the pooled Neon connection string for Vercel. The connection string must remain a secret environment variable and must never be committed.

Required Vercel Production environment variables:

| Variable | Value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | The EXISTING Laravel key for this database. Do not generate a replacement if encrypted merchant credentials already exist. |
| `APP_URL` | `https://arthixpay-teal.vercel.app` |
| `APP_TIMEZONE` | `Asia/Kathmandu` |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | Neon pooled PostgreSQL connection URL with `sslmode=require` |
| `DB_SSLMODE` | `require` |
| `SESSION_DRIVER` | `cookie` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `array` |
| `QUEUE_CONNECTION` | `sync` |
| `LOG_CHANNEL` | `stderr` |
| `ARTHIXPAY_FONEPAY_PORTAL_BASE` | `https://corporate-kong.fonepay.com/corporate` |
| `ARTHIXPAY_FONEPAY_TIMEOUT` | `30` |
| `ARTHIXPAY_FONEPAY_QR_TIMEOUT` | `10` |

**Important key warning:** this Neon database already contains merchant gateway rows with encrypted credentials. `APP_KEY` must be the same key that encrypted those values. A new key will make saved FoneBiz credentials unreadable. Never commit `.env`, APP_KEY, Neon credentials, FoneBiz usernames/passwords, cookies, or access tokens.

## Deployment flow

1. Push the application to `nexcore-team/arthixpay` on `main`.
2. Vercel's existing `arthixpay` project is linked to that repository and branch; a push to `main` triggers a production deployment.
3. Vercel builds the root `Dockerfile` with FrankenPHP and PHP extensions including `pdo_pgsql`.
4. Container startup runs `php artisan migrate --force --no-interaction`, then `php artisan optimize`.
5. Check `/up`, then test public pages, registration/login, the merchant dashboard, FoneBiz connection, QR creation, and payment verification.

## Runtime notes

- The application is pinned to Singapore (`sin1`), close to Neon `ap-southeast-1`.
- Vercel containers have ephemeral local storage. Sessions use encrypted cookies; cache uses the in-memory `array` store. Do not rely on container disk for durable uploads.
- FoneBiz requests are server-side and use unofficial internal corporate portal endpoints. Fonepay may restrict cloud IPs; access from a Nepal network does not guarantee the Singapore Vercel region can reach the portal. OTP/2FA is not automated.
- Uploaded verification documents and avatars require durable object storage before production use.
- Configure a trusted SMTP provider before relying on production email verification, password resets, or notifications.
- Bank Transfer is a manual option; it does not include automatic bank API or statement reconciliation. eSewa and Khalti remain Coming Soon.

## Health checks and troubleshooting

- `GET /up` is Laravel's health endpoint.
- For Neon connection failures, verify `DB_CONNECTION=pgsql`, `DB_URL`, and `sslmode=require`. Do not paste a full connection string into logs or chat.
- Never mark a payment paid from a redirect or customer screenshot. Require a matching FoneBiz transaction with successful `paymentStatus`, expected amount, and the correct order reference. `settlementStatus: PENDING` is not the customer payment status.
