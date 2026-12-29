# ARTHIXPAY

ARTHIXPAY is a Laravel 13 + Blade payment platform. It includes the public website, FAQ, legal pages, contact form, developer documentation, authentication, merchant dashboard, wallet ledger, transactions, team, verification, and admin panel.

## Local development

Requirements: PHP 8.3+, Composer, and the PHP SQLite extension. Run FoneBiz portal requests from a Nepal network where `corporate-kong.fonepay.com` is reachable.

**Windows PowerShell** (from the project folder):

```powershell
composer install
Copy-Item .env.example .env
New-Item -ItemType File -Force database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan serve
```

**macOS / Linux:**

```bash
composer install
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan serve
```

Open `http://127.0.0.1:8000`.

## Vercel + Neon deployment

The production source is the private GitHub repository `nexcore-team/arthixpay` on `main`. The Vercel project named `arthixpay` is linked to this repository. Do not use the separate `arthixpay-v2` repository. Pushes to `main` trigger Vercel production deployments.

The app uses Vercel's Container Runtime with FrankenPHP and Neon PostgreSQL in Singapore. Follow [VERCEL_PREVIEW.md](VERCEL_PREVIEW.md) for environment variables and deployment checks. Keep `APP_KEY` stable: Laravel uses it to decrypt merchant credentials and stored FoneBiz session state.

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

## Payment channels

- **Fonepay** and **FonePay Biz** connect through a merchant's FoneBiz corporate login. The app uses the FoneBiz username and password; no merchant code, HMAC secret, or merchant API key is requested for these channels.
- **Bank Transfer** remains available as a separate manual channel.
- **eSewa** and **Khalti** are marked **Coming Soon**.

FoneBiz login, dynamic QR generation, and payment verification run on the server. This integration uses FoneBiz internal corporate portal endpoints, not the official public Fonepay Dynamic QR HMAC API. The endpoints may change without notice and automatic OTP/2FA is not implemented. See `docs/FONEPAY.md`.

A Fonepay payment is considered paid only when a matching transaction has a successful `paymentStatus`, amount, and order reference. `settlementStatus: PENDING` is a separate settlement state and does not mean the customer payment is unpaid.

## Production readiness

Before accepting real customer payments, test a small-value payment and reconciliation from the deployed network, configure SMTP, durable object storage, backups, monitoring, and security controls, and complete independent legal/security review. The legal pages and API docs are drafts.
