# Production Deployment Guide — BarberBook MVP (Phase 9)

> **Do not deploy until all open security items, Stripe live compliance checks, and PostgreSQL CI tests are green.**

## 1. Infrastructure Prerequisites
- **PostgreSQL 18 + PostGIS 3.7** (managed RDS/Cloud SQL or self-hosted) with extensions enabled:
  - `postgis`
  - `btree_gist` (required for `bookings_no_chair_overlap` exclusion constraint)
- **Redis 7+** (for Horizon queues, cache, sessions, rate-limit counters)
- **Amazon S3** bucket for `shop_photos` (IAM least-privilege policy, private/CloudFront recommended)
- **Amazon SES** verified sending domain (`SPF`, `DKIM`, `DMARC` configured; exit SES sandbox before launch)
- **Twilio** US phone number + **A2P 10DLC** brand & campaign registration approved before setting `TWILIO_ENABLED=true`
- **Stripe Account (US / USD):**
  - Platform Connect Express profile approved
  - Create monthly **Per Chair** and **Whole Shop** Products/Prices in Stripe and set `STRIPE_PRICE_PER_CHAIR` / `STRIPE_PRICE_WHOLE_SHOP`
  - Separate webhook endpoints configured:
    - Connect webhook → `https://<domain>/api/v1/webhooks/stripe/connect` (`STRIPE_WEBHOOK_SECRET`)
    - Cashier webhook → `https://<domain>/api/v1/webhooks/stripe/cashier` (`STRIPE_CASHIER_WEBHOOK_SECRET`)
- **Twilio Inbound SMS Webhook:**
  - `https://<domain>/api/v1/webhooks/twilio/sms` (ensure `TWILIO_WEBHOOK_URL` matches the exact public HTTPS URL used in Twilio signature calculation)

## 2. Environment Configuration
Copy `backend/.env.example` to production secrets storage (do **not** commit `.env`):
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain>`
- `DB_CONNECTION=pgsql`, strong credentials, SSL mode required
- `SESSION_DRIVER=redis`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`
- `BARBERFLOW_COUNTRY=US`, `BARBERFLOW_CURRENCY=USD`
- `BARBERFLOW_SUB_PER_CHAIR_MINOR`, `BARBERFLOW_SUB_WHOLE_SHOP_MINOR`, `BARBERFLOW_SUB_INTERVAL=month`
- `BARBERFLOW_HOLD_TTL_MINUTES=10`, `BARBERFLOW_FREE_CANCEL_CUTOFF_MINUTES=` (empty = always refund)
- `BARBERFLOW_PHOTOS_DISK=s3`
- `MAIL_MAILER=ses`
- Keep `TWILIO_ENABLED=false` and Stripe `sk_test_`/`pk_test_` during staging verification; switch only after end-to-end smoke tests pass and you explicitly approve live cutover.

## 3. Build & Release Steps (Backend)
1. `composer install --no-dev --optimize-autoloader`
2. `php artisan migrate --force`
3. `php artisan db:seed --class=SpecialtySeeder --force`
4. `php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache`
5. `php artisan filament:assets` (publish Filament v5 CSS/JS)
6. Ensure Supervisor/systemd runs:
   - `php artisan horizon` (graceful restart via `php artisan horizon:terminate` on every deploy)
   - `php artisan schedule:run` every minute via cron (or `schedule:work` container) — drives `ExpireBookingHoldsJob`!
7. Run initial admin creation: `php artisan make:filament-user` (and set `role = 'admin'`).

## 4. Verification Smoke Test (Staging First)
1. `GET /up` returns `200`
2. Verify `BookingPostgresExclusionTest` passes on production-matching PostgreSQL 18 + PostGIS 3.7
3. Verify two simultaneous `POST /api/v1/bookings` requests for the exact same chair & slot result in **exactly one `201`** and **one `409`**
4. Send a Stripe TEST payment and replay the webhook in Stripe Dashboard → verify `duplicate` response and single ledger row
5. Trigger hold expiry via `schedule:run` after 10 minutes
6. Test `STOP` / `START` via Twilio test tool (verify `sms_opt_outs` updates)
7. Check `/admin` and `/barber` login, role isolation, and shop removal modal
8. Check `/` and `/shops/<slug>` JSON-LD output with Google Rich Results Test

## 5. Backups, Monitoring & Rollback
- **Database backups:** Automated daily PostgreSQL snapshots + PITR (point-in-time recovery); test restore monthly. Never truncate or delete `deposit_ledger_entries`.
- **Monitoring & Alerts:** Track Horizon failed jobs (`queue:failed`), Stripe webhook `failed` rows in `stripe_webhook_events`, `stripe_refunds`/`stripe_transfers` stuck in `failed`/`pending`, HTTP 5xx rate, and cron heartbeats for `ExpireBookingHoldsJob`.
- **Rollback:** Roll back container/artifact image, keep backward-compatible migrations where possible, run `php artisan horizon:terminate`, and re-warm caches. For financial incidents, inspect `deposit_ledger_entries` and Stripe Dashboard before issuing any manual adjustments.
