# ARTHIXPAY — Vercel preview deployment

This is a Laravel 13 application served by FrankenPHP inside Vercel's Container Runtime. Vercel currently documents this runtime as Beta. This package is intended for preview/testing, not live payment processing.

## Deploy

1. Upload this project to a private GitHub repository (recommended) or use Vercel's Git import. Do not upload an `.env` file.
2. In Vercel, set the project Framework Preset to **Other** only if needed; `vercel.json` sets `framework: container`.
3. In Project Settings → Environment Variables, add:
   - `APP_KEY` — generate with `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"`; paste the complete `base64:...` value.
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://YOUR-PROJECT.vercel.app`
   - `APP_TIMEZONE=Asia/Kathmandu`
   - `SESSION_SECURE_COOKIE=true`
   - `DB_CONNECTION=sqlite`
   - `DB_DATABASE=/tmp/arthixpay.sqlite`
   - `MAIL_MAILER=log`
   - `MAIL_LOG_CHANNEL=stderr` (verification codes and reset links appear in Vercel logs during preview only)
   - `ARTHIXPAY_ADMIN_EMAILS=your-admin-email@example.com` (replace with the address you control)
4. Redeploy. The container runs Laravel migrations on startup and serves `public/` through FrankenPHP.
5. Open `/up` to check Laravel's health route. Then test `/`, `/faq`, `/terms`, `/privacy`, `/contact`, `/docs`, `/login`, `/register`, and the dashboard after signing in.

## Speed notes

- `deploy/entrypoint.sh` runs `php artisan optimize` (config/route/view caches) and the Dockerfile keeps OPcache on, so a warm container serves pages quickly.
- A cold request on Vercel's Container Runtime (still Beta) can take several seconds while the container starts. That start-up cost is infrastructure, not the app — a first visit after idle can be slow even on fast internet.
- For consistently fast loading, move production to an always-running PHP host (Hostinger/VPS) as described below. `Caddyfile` already caches CSS/JS/fonts for 30–365 days, and public marketing pages send `Cache-Control: public, s-maxage=300`.
- The hosted checkout page is self-contained (inline CSS, no external stylesheet) so a customer sees the QR immediately.
- Vercel Hobby plan only allows daily cron jobs, so `vercel.json` does not define any cron. To keep the container warm, use a free external uptime pinger (for example cron-job.org or UptimeRobot) that requests `https://<your-domain>/up` every 5–10 minutes. On a Pro plan you could instead add `{ "path": "/up", "schedule": "*/5 * * * *" }` to `vercel.json`.
- `vercel.json` pins the function region to Singapore (`"regions": ["sin1"]`). That is close to Nepal and the same region as the Neon PostgreSQL database (`ap-southeast-1`), so database queries take milliseconds instead of ~650ms. Keep this in sync if the database moves. Moving to Mumbai (`bom1`) was tested and did not make Fonepay reachable, so Singapore stays.
- Vercel (tested from both `sin1` and `bom1`) cannot open TCP connections to Fonepay's FoneBiz portal (`corporate-kong.fonepay.com`). Live QR creation therefore needs a relay or proxy on a network Fonepay accepts: set `ARTHIXPAY_FONEPAY_PORTAL_BASE` to a relay hosted in Nepal (see `deploy/FONEPAY_RELAY.md`, with `ARTHIXPAY_FONEPAY_RELAY_TOKEN` if the relay uses `RELAY_TOKEN`) or `ARTHIXPAY_FONEPAY_PROXY` to a Nepali HTTP/SOCKS proxy. Timeouts are configurable with `ARTHIXPAY_FONEPAY_CONNECT_TIMEOUT` (default 10s) and `ARTHIXPAY_FONEPAY_TIMEOUT` (default 30s), with one retry on connection failure. Without a relay/proxy, live QR creation fails with a clear network-timeout message instead of hanging, and payment links show a Fonepay-unreachable message.
- Sessions use the encrypted cookie driver on Vercel (forced in `AppServiceProvider` if the environment sets `SESSION_DRIVER=database`), so public pages never touch the database for sessions. You can also set `SESSION_DRIVER=cookie` in Vercel → Project Settings → Environment Variables for clarity.
- Public plan prices are cached for 5 minutes (`Plans::savedOverrides()`), so home, FAQ and docs do not query the database on every view. Saving plans in the admin clears the cache.

## Webhook retries

- Every webhook delivery attempt is stored in `webhook_attempts`.
- Failed deliveries retry automatically with exponential backoff (1, 2, 4, 8, 16 minutes, up to 5 attempts).
- Merchants can view attempts and resend from **Dashboard → Webhook Log**.
- CLI: `php artisan webhook:retry` and `php artisan webhook:stats` (schedule `webhook:retry` every minute, e.g. `* * * * * cd /path && php artisan webhook:retry`).

## Important preview limitations

- Vercel Container Runtime is Beta and may have plan/usage limits.
- SQLite, sessions, cache, logs, and uploaded documents in `/tmp` are temporary and local to each container instance. Data may disappear after a restart and may differ between instances. This is acceptable only for UI and route smoke testing.
- For shared test accounts and persistent test data, configure a managed PostgreSQL database with `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and `DB_SSLMODE=require` in Vercel. Do not use SQLite for multi-instance testing.
- Uploaded verification documents and avatars need durable object storage before real use.
- Email uses the log driver by default. Configure a trusted SMTP provider before testing email delivery.
- Google login remains hidden until OAuth credentials and the exact callback URL are configured.
- Live payment processing is deliberately disabled. Test API keys can create simulated test checkouts; live API requests return `503` until approved official merchant APIs are integrated. Never collect a merchant's bank-app or FoneBiz login password.
- Do not enter real customer data, identity documents, banking details, or production payment credentials in this preview.

## Move to Hostinger later

The same Laravel source can be deployed to Hostinger with PHP 8.3+, Composer, MySQL, a document root pointed at the `public/` directory, writable `storage/` and `bootstrap/cache/`, HTTPS, and the same environment variables. Replace the temporary SQLite configuration with MySQL and set a durable private storage disk before moving real data.
