# ARTHIXPAY

ARTHIXPAY is a Laravel 13 + Blade payment-platform preview. It includes the public website, FAQ, legal pages, contact form, developer documentation, authentication, merchant dashboard, wallet ledger, transactions, team, verification, and admin panel.

## Local development

Requirements: PHP 8.3+, Composer, and SQLite support.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Open `http://127.0.0.1:8000`.

## Deployment

The Dockerfile uses FrankenPHP and includes PostgreSQL support. For persistent test data, deploy with a managed PostgreSQL database such as Neon. See [RENDER_NEON.md](RENDER_NEON.md) for the Render + Neon environment setup and deployment checklist.

The Vercel Container Runtime instructions in [VERCEL_PREVIEW.md](VERCEL_PREVIEW.md) are for preview only. Its `/tmp` SQLite database is temporary and must not be used for persistent merchant or transaction data.

## Included pages

- `/` — public landing page
- `/demo` — browser-based checkout demo
- `/faq` — frequently asked questions
- `/docs` — API documentation (draft)
- `/contact` and `/support` — contact/support
- `/terms`, `/privacy`, `/refunds`, `/acceptable-use`, `/security` — legal and policy pages
- `/login`, `/register`, `/forgot-password` — account access
- `/dashboard` — merchant workspace
- `/admin` — restricted platform admin panel

## Payment status

This repository does not process real Fonepay, FoneBiz, eSewa, Khalti, or bank payments. Test API keys can create simulated test checkouts. Live API requests remain unavailable until provider-approved merchant APIs are integrated, verified, and security-reviewed. FoneBiz portal login automation and merchant portal password collection are not part of this safe preview. See [docs/FONEPAY.md](docs/FONEPAY.md).

A bank API key field or a saved gateway configuration does not, by itself, verify a bank transfer or make a payment integration live. Do not mark a transaction paid without an authoritative provider confirmation and reconciliation.

## Production readiness

Before accepting real payments, configure persistent PostgreSQL, durable private object storage, SMTP, backups, monitoring, provider-approved merchant API integrations, signed callbacks, reconciliation, idempotency, fraud controls, and independent security/legal reviews. The legal pages and API docs are drafts and must be reviewed against the final service.
