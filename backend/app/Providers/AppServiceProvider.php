<?php

namespace App\Providers;

use App\Contracts\SmsSenderInterface;
use App\Contracts\StripeGatewayInterface;
use App\Http\Controllers\Auth\PanelLogoutController;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\ScheduleException;
use App\Models\Service;
use App\Models\Shop;
use App\Models\ShopPhoto;
use App\Models\User;
use App\Policies\BookingPolicy;
use App\Policies\ChairPolicy;
use App\Policies\ScheduleExceptionPolicy;
use App\Policies\ServicePolicy;
use App\Policies\ShopPhotoPolicy;
use App\Policies\ShopPolicy;
use App\Policies\UserPolicy;
use App\Services\StripeGateway;
use App\Services\TwilioSmsSender;
use Filament\Auth\Http\Controllers\LogoutController as FilamentLogoutController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;
use Laravel\Horizon\Horizon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Cashier::ignoreRoutes();

        $this->app->bind(StripeGatewayInterface::class, StripeGateway::class);
        $this->app->bind(SmsSenderInterface::class, TwilioSmsSender::class);
        $this->app->bind(FilamentLogoutController::class, PanelLogoutController::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Cashier::useCustomerModel(Shop::class);

        Horizon::auth(function (Request $request): bool {
            $user = $request->user();

            return $user instanceof User && $user->isAdmin();
        });

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Shop::class, ShopPolicy::class);
        Gate::policy(Chair::class, ChairPolicy::class);
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(ScheduleException::class, ScheduleExceptionPolicy::class);
        Gate::policy(ShopPhoto::class, ShopPhotoPolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('auth-login', function (Request $request): array {
            $email = strtolower((string) $request->input('email', ''));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by((string) $request->ip()),
            ];
        });

        RateLimiter::for('auth-register', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) $request->ip());
        });

        RateLimiter::for('auth-password-reset', function (Request $request): array {
            $email = strtolower((string) $request->input('email', ''));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(15)->by((string) $request->ip()),
            ];
        });

        RateLimiter::for('bookings-create', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) ($request->user()?->id ?: $request->ip()));
        });
    }
}
