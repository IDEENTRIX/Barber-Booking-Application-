<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Regional & Currency Settings (Configurable - do not hardcode)
    |--------------------------------------------------------------------------
    */
    'country' => env('BARBERFLOW_COUNTRY', 'US'),
    'currency' => strtoupper((string) env('BARBERFLOW_CURRENCY', 'USD')),

    /*
    |--------------------------------------------------------------------------
    | Booking Rules
    |--------------------------------------------------------------------------
    */
    'hold_ttl_minutes' => (int) env('BARBERFLOW_HOLD_TTL_MINUTES', 10),
    'slot_step_minutes' => (int) env('BARBERFLOW_SLOT_STEP_MINUTES', 15),
    'max_advance_days' => (int) env('BARBERFLOW_MAX_ADVANCE_DAYS', 60),

    // Default null = no cut-off; every client cancellation is refunded in full.
    'free_cancellation_cutoff_minutes' => env('BARBERFLOW_FREE_CANCEL_CUTOFF_MINUTES') !== null
        && env('BARBERFLOW_FREE_CANCEL_CUTOFF_MINUTES') !== ''
        ? (int) env('BARBERFLOW_FREE_CANCEL_CUTOFF_MINUTES')
        : null,

    /*
    |--------------------------------------------------------------------------
    | Barber Subscription Pricing (Web Dashboard Only - Integer Minor Units)
    |--------------------------------------------------------------------------
    */
    'subscriptions' => [
        'interval' => env('BARBERFLOW_SUB_INTERVAL', 'month'),
        'per_chair_minor' => is_numeric(env('BARBERFLOW_SUB_PER_CHAIR_MINOR'))
            ? (int) env('BARBERFLOW_SUB_PER_CHAIR_MINOR')
            : null,
        'whole_shop_minor' => is_numeric(env('BARBERFLOW_SUB_WHOLE_SHOP_MINOR'))
            ? (int) env('BARBERFLOW_SUB_WHOLE_SHOP_MINOR')
            : null,
        'enforce_active' => filter_var(
            env('BARBERFLOW_ENFORCE_SUBSCRIPTION', env('APP_ENV') === 'production'),
            FILTER_VALIDATE_BOOLEAN,
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Media Storage
    |--------------------------------------------------------------------------
    */
    'photos_disk' => env('BARBERFLOW_PHOTOS_DISK', 'public'),

    /*
    |--------------------------------------------------------------------------
    | Feature Flags / External Messaging Safety
    |--------------------------------------------------------------------------
    */
    'twilio_enabled' => filter_var(env('TWILIO_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | App Store / Google Play Review Accounts (Explicit Env Only)
    |--------------------------------------------------------------------------
    */
    'review_accounts' => [
        'client_email' => env('REVIEW_CLIENT_EMAIL', 'review-client@barberbook.app'),
        'client_password' => env('REVIEW_CLIENT_PASSWORD', ''),
        'barber_email' => env('REVIEW_BARBER_EMAIL', 'review-barber@barberbook.app'),
        'barber_password' => env('REVIEW_BARBER_PASSWORD', ''),
    ],
];
