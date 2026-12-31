<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Services\DepositService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class PaymentController extends Controller
{
    public function createIntent(Booking $booking, DepositService $depositService): JsonResponse
    {
        Gate::authorize('viewAsClient', $booking);

        try {
            $result = $depositService->createPaymentIntent($booking);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'booking_ref' => $booking->booking_ref,
            'payment_intent_id' => $result['payment']->stripe_payment_intent_id,
            'client_secret' => $result['client_secret'],
            'amount_minor' => $result['payment']->amount_minor,
            'currency_code' => $result['payment']->currency_code,
        ]);
    }

    /**
     * Read-only Connect & subscription status for the barber mobile app.
     * Subscriptions are sold on the web dashboard (/barber) only.
     */
    public function barberStripeStatus(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $shop = $user->ownedShop()->first();

        if ($shop === null) {
            return response()->json(['message' => 'Shop not found.'], 404);
        }

        Gate::authorize('manage', $shop);

        return response()->json([
            'stripe_account_id' => $shop->stripe_account_id,
            'onboarding_status' => $shop->stripe_onboarding_status->value,
            'charges_enabled' => $shop->charges_enabled,
            'payouts_enabled' => $shop->payouts_enabled,
            'subscription_plan_type' => $shop->subscription_plan_type->value,
            'subscription_active' => $shop->subscribed('default'),
            'manage_billing_on_web' => true,
        ]);
    }
}
