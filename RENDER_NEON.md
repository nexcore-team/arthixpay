# Render + Neon deployment checklist

This guide is for a persistent **test deployment** of the current ARTHIXPAY repository. It does not authorize or enable real payment processing.

## 1. Neon database

Create or select a Neon PostgreSQL database and use its pooled connection string for the Render web service. Keep the connection string private; never commit it to GitHub, paste it into chat, or put it in frontend code.

Set these Render environment variables:

- `DB_CONNECTION=pgsql`
- `DB_URL` = the Neon pooled PostgreSQL connection string (private)
- `DB_SSLMODE=require`
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_KEY` = a Laravel-generated application key
- `APP_URL` = the exact public Render service URL
- `APP_TIMEZONE=Asia/Kathmandu`
- `SESSION_SECURE_COOKIE=true`

Use the same database branch consistently. Do not switch a populated production service to a new empty database without a planned backup and migration.

## 2. Render service

- Connect the private GitHub repository and select the intended branch.
- Use the repository Dockerfile as the build configuration.
- Confirm the service has a persistent PostgreSQL connection before using shared test accounts.
- The container entrypoint runs Laravel migrations with `php artisan migrate --force --no-interaction` during startup. Review migration files before deploying changes; never use destructive schema resets on a database containing records.
- After deployment, check the service logs and open the public landing page, FAQ, docs, contact page, login, and dashboard.

## 3. Database safety

- Keep `APP_KEY` stable. Changing it can make encrypted values already stored in the database unreadable.
- Keep Neon credentials only in Render environment variables.
- Enable database backups/restore points and test recovery before any real customer data is stored.
- Do not use SQLite in `/tmp` for persistent data. It is temporary and can disappear when a container restarts or scales.

## 4. Cron and background jobs

The current repository does not include the Fonepay `fonepay:sweep` or `fonepay:warm` commands. Do not add a cron schedule for commands from a different ZIP/build. A scheduled job must only be added after an approved provider integration exists and its commands have been tested against the exact deployed commit.

## 5. Wallet ledger

The repository includes an operator CLI for ledger adjustments. It is an administrative accounting tool, not a payment gateway. Any manual adjustment must be performed only by an authorized operator after independent reconciliation, with a clear audit description. Never use a manual wallet credit as proof that a customer payment occurred.

## 6. Bank, Fonepay, eSewa and Khalti

- Fonepay/FoneBiz: planned only; no live FoneBiz portal automation or real QR confirmation is enabled.
- Bank: storing an API key is not a live bank integration and does not verify transfers.
- eSewa and Khalti: planned only.

Do not accept real customer funds until the relevant provider has approved the integration and the complete payment lifecycle has passed security and reconciliation testing.

## 7. Final smoke test

Use test data only. Verify registration/login, page navigation, dashboard access, database persistence after a restart, and that secrets do not appear in page HTML, API responses, logs, or browser storage.
