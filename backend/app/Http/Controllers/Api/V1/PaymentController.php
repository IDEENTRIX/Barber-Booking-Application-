<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\DepositStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\StripeRefund;
use App\Models\User;
use App\Services\DepositService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class PaymentController extends Controller
{
    /**
     * Client's own deposit payment history and minor-unit totals (strictly isolated).
     */
    public function clientIndex(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $allPayments = Payment::query()
            ->with(['booking.shop', 'refunds'])
            ->whereHas('booking', fn ($q) => $q->where('client_user_id', $user->id))
            ->orderByDesc('created_at')
            ->get();

        $firstPayment = $allPayments->first();
        $currency = $firstPayment !== null ? $firstPayment->currency_code : (string) config('barberflow.currency', 'USD');

        $totalPaidMinor = 0;
        $totalRefundedMinor = 0;
        $heldMinor = 0;
        $keptMinor = 0;

        $items = [];
        foreach ($allPayments as $payment) {
            $booking = $payment->booking;
            if (in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::Refunded, PaymentStatus::Disputed, PaymentStatus::DisputeLost], true)) {
                $totalPaidMinor += $payment->amount_minor;
            }
            if ($payment->status === PaymentStatus::Refunded || ($payment->status === PaymentStatus::Succeeded && $booking->deposit_status === DepositStatus::Refunded)) {
                $totalRefundedMinor += $payment->amount_minor;
            }
            if ($payment->status === PaymentStatus::Succeeded && $booking->deposit_status === DepositStatus::Paid) {
                $heldMinor += $payment->amount_minor;
            }
            if ($payment->status === PaymentStatus::Succeeded && $booking->deposit_status === DepositStatus::Kept) {
                $keptMinor += $payment->amount_minor;
            }

            /** @var StripeRefund|null $latestRefund */
            $latestRefund = $payment->refunds->sortByDesc('id')->first();

            $items[] = [
                'id' => $payment->id,
                'booking_ref' => $booking->booking_ref,
                'shop_name' => $booking->shop->name,
                'service_name' => $booking->service_name_snapshot,
                'amount_minor' => $payment->amount_minor,
                'currency_code' => $payment->currency_code,
                'status' => $payment->status->value,
                'deposit_status' => $booking->deposit_status->value,
                'paid_at' => $payment->paid_at?->utc()->toIso8601ZuluString(),
                'failure_message' => $payment->failure_message,
                'refund_status' => $latestRefund?->status->value,
                'refund_reason' => $latestRefund?->reason,
                'created_at' => $payment->created_at?->utc()->toIso8601ZuluString(),
            ];
        }

        return response()->json([
            'summary' => [
                'currency_code' => $currency,
                'total_paid_minor' => $totalPaidMinor,
                'total_refunded_minor' => $totalRefundedMinor,
                'held_minor' => $heldMinor,
                'kept_minor' => $keptMinor,
                'count' => count($items),
            ],
            'data' => $items,
        ]);
    }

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
