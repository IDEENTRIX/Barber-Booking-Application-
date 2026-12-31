# Security Review — BarberBook MVP (Phase 9)

Review date: 2026-12-31

## Automated Checks Executed
- `composer audit`: **No security vulnerability advisories found.**
- Static secret scan across `backend/app`, `backend/config`, `backend/routes`, `mobile/lib`: **0 hardcoded secrets found** (`sk_live_`, `sk_test_`, `whsec_`, `pk_live_`, Twilio SIDs).
- `phpstan analyse --memory-limit=1G` (Larastan level 6): **0 errors.**
- `pint --test`: **Passed.**
- `phpunit`: **59 passed, 1 skipped** (PostgreSQL `btree_gist` exclusion constraint test skips on SQLite; runs on PG 18 in Docker/CI).

## Verified Controls
- **Authentication & Role Isolation:** Sanctum Bearer tokens on `/api/v1/*`, session cookies with regeneration on web auth (`/login`, `/logout`), `FilamentUser::canAccessPanel()` strictly separating `/admin` (`admin` only) and `/barber` (`barber` / `shop_owner` only).
- **Authorization Policies:** Registered in `AppServiceProvider` for `User`, `Shop`, `Chair`, `Service`, `ScheduleException`, `ShopPhoto`, and `Booking`. Filament `/barber` resources explicitly scope `getEloquentQuery()` by `shop_id` (owners) or assigned `chair_id` (barbers). Cross-shop and cross-client tests verify `403`.
- **Mass Assignment Protection:** `User::$role`, `Shop::$stripe_*`, `Shop::$owner_id`, `Booking::$status`, `Booking::$deposit_status`, and `Booking::$hold_expires_at` are excluded from `#[Fillable]`.
- **Rate Limiting:** Named limiters on `auth-login` (5/min per email+IP, 20/min per IP), `auth-register` (10/min), `auth-password-reset` (5/min per email+IP), `bookings-create` (10/min), and general `api` (60/min).
- **Password Reset & Account Deletion:** Generic response prevents email enumeration on forgot-password; password reset revokes all existing Sanctum tokens; in-app deletion requires `current_password`, anonymizes PII while preserving FK integrity for ledger/bookings, revokes tokens/sessions, and soft-deletes.
- **Webhook Integrity & Idempotency:**
  - Stripe Connect webhook verifies `Stripe-Signature` against raw request body (`getContent()`), rejects invalid signatures with `400`, and deduplicates via unique `stripe_webhook_events.stripe_event_id`.
  - Stripe Cashier webhook secret separated via `STRIPE_CASHIER_WEBHOOK_SECRET` in `config/cashier.php` (fixed in Phase 9).
  - Twilio inbound webhook verifies `X-Twilio-Signature` with HMAC-SHA1 (`hash_equals`), fails closed (`403`) if missing/invalid.
- **Financial Safety:** Minor-unit integer money with currency codes, append-only `deposit_ledger_entries` (Eloquent `LogicException` + PostgreSQL `BEFORE UPDATE OR DELETE` trigger), idempotency keys on PaymentIntents/refunds/transfers, and `StripeGateway` guard blocking non-`sk_test_` keys in this MVP build.
- **Horizon & Cashier Hardening:** `laravel/horizon` installed with `Horizon::auth()` strictly restricted to `admin` users; `Cashier::ignoreRoutes()` prevents duplicate `/stripe/webhook` registration alongside `/api/v1/webhooks/stripe/cashier`.
- **XSS / Injection Hygiene:** Blade auto-escaping throughout; JSON-LD structured data on `/shops/{slug}` uses `JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP`. No raw interpolated SQL parameters.

## Remaining Pre-Launch Action Items (Not Yet Executed)
1. **CORS & Trusted Proxies:** Configure `config/cors.php` with exact production web/app origins and configure reverse-proxy trust (`trustProxies`) behind your load balancer/TLS terminator so rate-limit IPs and Twilio webhook URLs are accurate.
2. **Security Headers (Nginx/CDN):** Add `Strict-Transport-Security`, `Content-Security-Policy` (allowing Stripe Elements/JS), `Referrer-Policy`, and `Permissions-Policy` in production Nginx.
3. **Live Key Cutover Guard:** Remove/gate the `sk_test_`-only check in `StripeGateway.php` only via explicit environment-gated release approval when going live.
4. **PostgreSQL Concurrency Test:** Run `BookingPostgresExclusionTest` and a real two-process parallel booking race test against PostgreSQL 18 + PostGIS 3.7 (`docker compose` or GitHub Actions CI).
5. **S3 Bucket Policy:** `league/flysystem-aws-s3-v3` is installed; enforce private/controlled uploads, strip EXIF metadata if desired, and serve photos via CloudFront/signed URLs.
6. **Session Cookie Flags:** Ensure `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, and `SESSION_SAME_SITE=lax` in production `.env`.
7. **Mobile Security:** Verify certificate pinning strategy (optional), Android `allowBackup=false`, and ProGuard/R8 obfuscation once native runners are generated via Flutter SDK.
