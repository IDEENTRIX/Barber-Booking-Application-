<?php

namespace App\Http\Controllers\Web;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CancellationCutoffPassedException;
use App\Exceptions\InvalidBookingTransitionException;
use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Jobs\IssueDepositRefundJob;
use App\Jobs\IssueDepositTransferJob;
use App\Models\Booking;
use App\Models\Chair;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\User;
use App\Services\BookingNotificationService;
use App\Services\BookingService;
use App\Services\BookingStateMachine;
use App\Services\DepositService;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class ClientWebController extends Controller
{
    public function index(): View
    {
        return view('shops.index');
    }

    public function city(string $city): View
    {
        $normalizedCity = str_replace('-', ' ', strtolower($city));
        $shops = Shop::query()
            ->where('is_published', true)
            ->whereRaw('LOWER(city) = ?', [$normalizedCity])
            ->with(['specialties'])
            ->orderBy('name')
            ->paginate(12);

        return view('shops.city', [
            'cityName' => ucwords($normalizedCity),
            'shops' => $shops,
        ]);
    }

    public function showShop(string $slug): View
    {
        $shop = Shop::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with([
                'specialties',
                'services' => fn ($q) => $q->where('is_active', true),
                'chairs' => fn ($q) => $q->where('is_active', true),
                'hours',
                'photos',
            ])
            ->firstOrFail();

        return view('shops.show', ['shop' => $shop]);
    }

    public function myBookings(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $bookings = Booking::query()
            ->where('client_user_id', $user->id)
            ->with(['shop.chairs', 'chair'])
            ->orderByDesc('starts_at')
            ->paginate(20);

        return view('bookings.index', ['bookings' => $bookings]);
    }

    public function payments(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $payments = Payment::query()
            ->with(['booking.shop', 'refunds'])
            ->whereHas('booking', fn ($q) => $q->where('client_user_id', $user->id))
            ->orderByDesc('created_at')
            ->get();

        $firstPayment = $payments->first();
        $currency = $firstPayment !== null ? $firstPayment->currency_code : (string) config('barberflow.currency', 'USD');

        $totalPaidMinor = 0;
        $totalRefundedMinor = 0;
        $heldMinor = 0;
        $keptMinor = 0;

        foreach ($payments as $payment) {
            if (in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::Refunded, PaymentStatus::Disputed, PaymentStatus::DisputeLost], true)) {
                $totalPaidMinor += $payment->amount_minor;
            }
            if ($payment->status === PaymentStatus::Refunded || ($payment->status === PaymentStatus::Succeeded && $payment->booking->deposit_status === DepositStatus::Refunded)) {
                $totalRefundedMinor += $payment->amount_minor;
            }
            if ($payment->status === PaymentStatus::Succeeded && $payment->booking->deposit_status === DepositStatus::Paid) {
                $heldMinor += $payment->amount_minor;
            }
            if ($payment->status === PaymentStatus::Succeeded && $payment->booking->deposit_status === DepositStatus::Kept) {
                $keptMinor += $payment->amount_minor;
            }
        }

        return view('payments.index', [
            'payments' => $payments,
            'currency' => $currency,
            'summary' => [
                'total_paid_minor' => $totalPaidMinor,
                'total_refunded_minor' => $totalRefundedMinor,
                'held_minor' => $heldMinor,
                'kept_minor' => $keptMinor,
            ],
        ]);
    }

    public function rescheduleBooking(
        Request $request,
        Booking $booking,
        BookingService $bookingService,
        BookingNotificationService $notifications,
    ): RedirectResponse {
        Gate::authorize('rescheduleAsClient', $booking);

        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'chair_id' => ['required', 'integer'],
            'local_starts_at' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $chair = Chair::query()
            ->where('shop_id', $booking->shop_id)
            ->where('is_active', true)
            ->findOrFail((int) $validated['chair_id']);

        $tz = new DateTimeZone($booking->shop_timezone_snapshot);
        $newStartsAtUtc = CarbonImmutable::parse((string) $validated['local_starts_at'], $tz)->utc();

        try {
            $updated = $bookingService->reschedule(
                $booking,
                $chair,
                $newStartsAtUtc,
                $user,
                enforceCutoff: true,
                reason: isset($validated['reason']) ? (string) $validated['reason'] : null,
            );
        } catch (CancellationCutoffPassedException|InvalidBookingTransitionException|SlotUnavailableException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        $notifications->scheduleBookingRescheduled($updated);

        return redirect()
            ->route('web.bookings')
            ->with('status', "Rescheduled {$updated->booking_ref}. Your deposit carried over with no second charge.");
    }

    public function payBooking(Booking $booking, DepositService $depositService): View|RedirectResponse
    {
        Gate::authorize('viewAsClient', $booking);

        if ($booking->status !== BookingStatus::PendingPayment || $booking->deposit_minor_snapshot <= 0) {
            return redirect()
                ->route('web.bookings')
                ->withErrors(['booking' => 'This booking does not have a pending deposit payment.']);
        }

        $clientSecret = null;
        $errorMessage = null;

        if (config('services.stripe.secret')) {
            try {
                $intent = $depositService->createPaymentIntent($booking);
                $clientSecret = $intent['client_secret'];
            } catch (RuntimeException $e) {
                $errorMessage = $e->getMessage();
            }
        } else {
            $errorMessage = 'Stripe test keys are not configured in this environment yet.';
        }

        return view('bookings.pay', [
            'booking' => $booking->loadMissing(['shop', 'chair']),
            'clientSecret' => $clientSecret,
            'stripeKey' => (string) config('services.stripe.key', ''),
            'errorMessage' => $errorMessage,
        ]);
    }

    public function cancelBooking(
        Request $request,
        Booking $booking,
        BookingStateMachine $stateMachine,
        BookingNotificationService $notifications,
    ): RedirectResponse {
        Gate::authorize('cancelAsClient', $booking);

        /** @var User $user */
        $user = $request->user();

        $wasPaidDeposit = $booking->deposit_minor_snapshot > 0
            && in_array($booking->status, [BookingStatus::Booked, BookingStatus::Confirmed], true)
            && $booking->deposit_status === DepositStatus::Paid;

        $withinFreeWindow = $booking->isWithinFreeCancellationWindow();

        try {
            $updated = $stateMachine->transition($booking, BookingStatus::Cancelled, 'client', $user, 'Cancelled on client web');
        } catch (InvalidBookingTransitionException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        if ($wasPaidDeposit) {
            if ($withinFreeWindow) {
                $updated->deposit_status = DepositStatus::RefundPending;
                $updated->save();
                IssueDepositRefundJob::dispatch($updated->id, 'client_cancel')->afterCommit();
                $message = "Cancelled {$updated->booking_ref}. Full deposit refund queued.";
            } else {
                $updated->deposit_status = DepositStatus::Kept;
                $updated->save();
                IssueDepositTransferJob::dispatch($updated->id, 'late_cancel')->afterCommit();
                $message = "Cancelled {$updated->booking_ref} after the cut-off window. Deposit kept per booking policy.";
            }
        } else {
            $message = "Cancelled {$updated->booking_ref}.";
        }

        $notifications->scheduleBookingCancelled($updated);

        return redirect()->route('web.bookings')->with('status', $message);
    }
}
