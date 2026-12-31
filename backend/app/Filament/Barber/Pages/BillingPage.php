<?php

namespace App\Filament\Barber\Pages;

use App\Models\Shop;
use App\Models\User;
use App\Services\DepositService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Throwable;

class BillingPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $navigationLabel = 'Billing & Payouts';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.barber.pages.billing-page';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->isShopOwner() && $user->ownedShop()->exists();
    }

    public function getShop(): Shop
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->ownedShop()->firstOrFail();
    }

    public function startOnboarding(): void
    {
        $shop = $this->getShop();

        try {
            $url = app(DepositService::class)->createOnboardingLink(
                $shop,
                url('/barber/billing-page'),
                url('/barber/billing-page'),
            );
            $this->redirect($url);
        } catch (Throwable $e) {
            Notification::make()
                ->title('Could not start Stripe Connect onboarding')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function subscribePerChair(): void
    {
        $this->startSubscriptionCheckout((string) config('services.stripe.price_per_chair', ''), true);
    }

    public function subscribeWholeShop(): void
    {
        $this->startSubscriptionCheckout((string) config('services.stripe.price_whole_shop', ''), false);
    }

    private function startSubscriptionCheckout(string $priceId, bool $perChair): void
    {
        if ($priceId === '') {
            Notification::make()
                ->title('Subscription price ID is not configured in .env yet.')
                ->warning()
                ->send();

            return;
        }

        $shop = $this->getShop();
        $quantity = $perChair ? max(1, $shop->chairs()->where('is_active', true)->count()) : 1;

        try {
            $checkout = $shop->newSubscription('default', $priceId)
                ->quantity($quantity)
                ->checkout([
                    'success_url' => url('/barber/billing-page?checkout=success'),
                    'cancel_url' => url('/barber/billing-page?checkout=cancelled'),
                ]);

            $this->redirect($checkout->asStripeCheckoutSession()->url);
        } catch (Throwable $e) {
            Notification::make()
                ->title('Could not launch billing checkout')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
