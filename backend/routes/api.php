<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BarberBookingController;
use App\Http\Controllers\Api\V1\BarberChairController;
use App\Http\Controllers\Api\V1\BarberHoursController;
use App\Http\Controllers\Api\V1\BarberPhotoController;
use App\Http\Controllers\Api\V1\BarberServiceController;
use App\Http\Controllers\Api\V1\BarberShopController;
use App\Http\Controllers\Api\V1\ClientBookingController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PublicShopController;
use App\Http\Controllers\Webhooks\StripeConnectWebhookController;
use App\Http\Controllers\Webhooks\TwilioWebhookController;
use Illuminate\Support\Facades\Route;
use Laravel\Cashier\Http\Controllers\WebhookController as CashierWebhookController;

Route::prefix('v1')->group(function (): void {
    // Public discovery / shop profiles
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/specialties', [PublicShopController::class, 'specialties']);
        Route::get('/shops', [PublicShopController::class, 'index']);
        Route::get('/shops/{slug}', [PublicShopController::class, 'show']);
        Route::get('/shops/{slug}/availability', [PublicShopController::class, 'availability']);
    });

    // External webhooks (signature-verified, no Sanctum auth)
    Route::post('/webhooks/stripe/connect', StripeConnectWebhookController::class);
    Route::post('/webhooks/stripe/cashier', [CashierWebhookController::class, 'handleWebhook']);
    Route::post('/webhooks/twilio/sms', TwilioWebhookController::class);

    // Auth
    Route::prefix('auth')->group(function (): void {
        Route::post('/register/client', [AuthController::class, 'registerClient'])
            ->middleware('throttle:auth-register');
        Route::post('/register/barber', [AuthController::class, 'registerBarber'])
            ->middleware('throttle:auth-register');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:auth-login');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
            ->middleware('throttle:auth-password-reset');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])
            ->middleware('throttle:auth-password-reset');

        Route::post('/logout', [AuthController::class, 'logout'])
            ->middleware(['auth:sanctum', 'throttle:api']);
    });

    // Authenticated user account
    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::patch('/me', [AuthController::class, 'updateMe']);
        Route::delete('/me', [AuthController::class, 'deleteAccount']);

        // Client bookings & payments
        Route::get('/payments', [PaymentController::class, 'clientIndex']);
        Route::get('/bookings', [ClientBookingController::class, 'index']);
        Route::post('/bookings', [ClientBookingController::class, 'store'])
            ->middleware('throttle:bookings-create');
        Route::get('/bookings/{booking}', [ClientBookingController::class, 'show']);
        Route::post('/bookings/{booking}/payment-intent', [PaymentController::class, 'createIntent']);
        Route::post('/bookings/{booking}/reschedule', [ClientBookingController::class, 'reschedule'])
            ->middleware('throttle:bookings-create');
        Route::post('/bookings/{booking}/cancel', [ClientBookingController::class, 'cancel']);

        // Shop owner / barber management (policy-scoped)
        Route::prefix('barber')->group(function (): void {
            Route::get('/stripe/status', [PaymentController::class, 'barberStripeStatus']);
            Route::get('/bookings', [BarberBookingController::class, 'index']);
            Route::post('/bookings/manual', [BarberBookingController::class, 'storeManual']);
            Route::get('/bookings/{booking}', [BarberBookingController::class, 'show']);
            Route::post('/bookings/{booking}/confirm', [BarberBookingController::class, 'confirm']);
            Route::post('/bookings/{booking}/complete', [BarberBookingController::class, 'complete']);
            Route::post('/bookings/{booking}/no-show', [BarberBookingController::class, 'noShow']);
            Route::post('/bookings/{booking}/undo-no-show', [BarberBookingController::class, 'undoNoShow']);
            Route::post('/bookings/{booking}/reschedule', [BarberBookingController::class, 'reschedule']);
            Route::post('/bookings/{booking}/cancel', [BarberBookingController::class, 'cancel']);
            Route::get('/shop', [BarberShopController::class, 'show']);
            Route::post('/shop', [BarberShopController::class, 'store']);
            Route::patch('/shop', [BarberShopController::class, 'update']);

            Route::get('/services', [BarberServiceController::class, 'index']);
            Route::post('/services', [BarberServiceController::class, 'store']);
            Route::patch('/services/{service}', [BarberServiceController::class, 'update']);
            Route::delete('/services/{service}', [BarberServiceController::class, 'destroy']);

            Route::get('/chairs', [BarberChairController::class, 'index']);
            Route::post('/chairs', [BarberChairController::class, 'store']);
            Route::patch('/chairs/{chair}', [BarberChairController::class, 'update']);
            Route::delete('/chairs/{chair}', [BarberChairController::class, 'destroy']);

            Route::get('/hours', [BarberHoursController::class, 'show']);
            Route::put('/hours', [BarberHoursController::class, 'upsert']);

            Route::get('/exceptions', [BarberHoursController::class, 'exceptions']);
            Route::get('/exceptions/conflicts', [BarberHoursController::class, 'previewExceptionConflicts']);
            Route::post('/exceptions', [BarberHoursController::class, 'storeException']);
            Route::delete('/exceptions/{exception}', [BarberHoursController::class, 'destroyException']);

            Route::get('/photos', [BarberPhotoController::class, 'index']);
            Route::post('/photos', [BarberPhotoController::class, 'store']);
            Route::patch('/photos/{photo}', [BarberPhotoController::class, 'update']);
            Route::delete('/photos/{photo}', [BarberPhotoController::class, 'destroy']);
        });
    });
});
