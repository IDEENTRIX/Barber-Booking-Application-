# Mobile App (`/mobile`)

Single Flutter app supporting `client` and `barber` roles (Riverpod, go_router, flutter_stripe).

## Planned Feature-First Layout (implemented in Phase 7)
- `lib/app/` — App shell, `go_router` configuration, theme, Riverpod bootstrap
- `lib/core/` — HTTP client, secure token storage, error/loading/empty/success widgets, accessibility helpers
- `lib/features/auth/`
- `lib/features/account/`
- `lib/features/discovery/`
- `lib/features/shop_profile/`
- `lib/features/booking/`
- `lib/features/my_bookings/`
- `lib/features/payments/`
- `lib/features/barber_dashboard/`
- `lib/features/barber_bookings/`
- `lib/features/barber_shop_settings/`

Note: Subscriptions are sold on the web dashboard (`/barber`) only, never inside the mobile app.
