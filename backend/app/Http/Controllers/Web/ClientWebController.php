<?php

namespace App\Http\Controllers\Web;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingTransitionException;
use App\Http\Controllers\Controller;
use App\Jobs\IssueDepositRefundJob;
use App\Models\Booking;
use App\Models\Shop;
use App\Models\User;
use App\Services\BookingNotificationService;
use App\Services\BookingStateMachine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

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
            ->with(['shop'])
            ->orderByDesc('starts_at')
            ->paginate(20);

        return view('bookings.index', ['bookings' => $bookings]);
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

        try {
            $updated = $stateMachine->transition($booking, BookingStatus::Cancelled, 'client', $user, 'Cancelled on client web');
        } catch (InvalidBookingTransitionException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        if ($updated->deposit_minor_snapshot > 0) {
            IssueDepositRefundJob::dispatch($updated->id, 'client_cancel')->afterCommit();
        }

        $notifications->scheduleBookingCancelled($updated);

        return redirect()->route('web.bookings')->with('status', "Cancelled {$updated->booking_ref}. Full deposit refund queued if paid.");
    }
}
