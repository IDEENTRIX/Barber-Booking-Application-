<?php

use App\Http\Controllers\Web\ClientWebController;
use App\Http\Controllers\Web\WebAuthController;
use Illuminate\Support\Facades\Route;

// Public SEO-friendly client web pages
Route::get('/', [ClientWebController::class, 'index'])->name('shops.index');
Route::get('/shops', [ClientWebController::class, 'index']);
Route::get('/cities/{city}', [ClientWebController::class, 'city'])->name('shops.city');
Route::get('/shops/{slug}', [ClientWebController::class, 'showShop'])->name('shops.show');
Route::view('/privacy', 'legal.privacy')->name('legal.privacy');
Route::view('/terms', 'legal.terms')->name('legal.terms');
Route::view('/refund-policy', 'legal.refund')->name('legal.refund');

// Client web authentication
Route::middleware('guest:web')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('web.login');
    Route::post('/login', [WebAuthController::class, 'login'])
        ->middleware('throttle:auth-login')
        ->name('web.login.post');
    Route::get('/register', [WebAuthController::class, 'showRegister'])->name('web.register');
    Route::post('/register', [WebAuthController::class, 'register'])
        ->middleware('throttle:auth-register')
        ->name('web.register.post');
    Route::get('/forgot-password', [WebAuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [WebAuthController::class, 'sendResetLink'])
        ->middleware('throttle:auth-password-reset')
        ->name('password.email');
    Route::get('/reset-password/{token}', [WebAuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [WebAuthController::class, 'resetPassword'])
        ->middleware('throttle:auth-password-reset')
        ->name('password.update');
});

Route::middleware('auth:web')->group(function (): void {
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('web.logout');
    Route::get('/account', [WebAuthController::class, 'showAccount'])->name('web.account');
    Route::patch('/account', [WebAuthController::class, 'updateAccount'])->name('web.account.update');
    Route::delete('/account', [WebAuthController::class, 'deleteAccount'])->name('web.account.delete');
    Route::get('/my-bookings', [ClientWebController::class, 'myBookings'])->name('web.bookings');
    Route::get('/my-bookings/{booking}/pay', [ClientWebController::class, 'payBooking'])->name('web.bookings.pay');
    Route::get('/payments', [ClientWebController::class, 'payments'])->name('web.payments');
    Route::post('/my-bookings/{booking}/reschedule', [ClientWebController::class, 'rescheduleBooking'])->name('web.bookings.reschedule');
    Route::post('/my-bookings/{booking}/cancel', [ClientWebController::class, 'cancelBooking'])->name('web.bookings.cancel');
});
