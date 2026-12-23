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

## Vercel preview

The project includes a Dockerfile, FrankenPHP Caddy configuration, startup migration script, and `vercel.json` for Vercel's Container Runtime. Follow [VERCEL_PREVIEW.md](VERCEL_PREVIEW.md) exactly. The Container Runtime is currently Beta.

## Included pages

- `/` — public landing page
- `/demo` — browser-based checkout demo
- `/faq` — frequently asked questions
- `/docs` — full API documentation (base URL `https://arthixpay-api2.vercel.app/api/v1`)
- `API_DOCS.md` — the same API documentation as a Markdown file
- Payment links — shareable customer pages at `/l/{code}`, managed from the dashboard under Payments → Payment Links
- `/contact` and `/support` — contact/support
- `/terms`, `/privacy`, `/refunds`, `/acceptable-use`, `/security` — legal and policy pages
- `/login`, `/register`, `/forgot-password` — account access
- `/dashboard` — merchant workspace
- `/admin` — restricted platform admin panel

## Payment status

This preview does not process real payments. Test API keys can create simulated test checkouts. Live API requests return `503` until official merchant APIs are integrated, verified, and security-reviewed. FoneBiz portal login automation and merchant portal password collection have been removed from this preview. See `docs/FONEPAY.md`.

## Production readiness

Before real launch, configure a persistent database, durable private object storage, SMTP, backups, monitoring, provider-approved merchant API integrations, signed callbacks, reconciliation, idempotency, fraud controls, and independent security/legal reviews. The legal pages and API docs are drafts and must be reviewed against the final service.
