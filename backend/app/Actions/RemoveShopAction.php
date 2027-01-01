<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Jobs\IssueDepositRefundJob;
use App\Models\Booking;
use App\Models\PlatformAuditLog;
use App\Models\Shop;
use App\Models\User;
use App\Services\BookingNotificationService;
use App\Services\BookingStateMachine;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class RemoveShopAction
{
    public function __construct(
        private readonly BookingStateMachine $stateMachine,
        private readonly BookingNotificationService $notifications,
    ) {}

    /**
     * Returns all active future bookings that must be shown and refunded before removing a shop.
     *
     * @return Collection<int, Booking>
     */
    public function getFutureActiveBookings(Shop $shop): Collection
    {
        return Booking::query()
            ->where('shop_id', $shop->id)
            ->whereIn('status', BookingStatus::activeValues())
            ->where('starts_at', '>', now('UTC'))
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * Cancels all future active bookings, queues full deposit refunds, logs an audit entry,
     * unpublishes, and soft-deletes the shop.
     *
     * @return array{cancelled_count: int, refunded_count: int, booking_refs: list<string>}
     */
    public function execute(Shop $shop, User $admin, ?string $reason = null): array
    {
        return DB::transaction(function () use ($shop, $admin, $reason): array {
            $futureBookings = $this->getFutureActiveBookings($shop);
            $bookingRefs = [];
            $refundedCount = 0;

            foreach ($futureBookings as $booking) {
                $bookingRefs[] = $booking->booking_ref;
                $wasPaid = $booking->deposit_minor_snapshot > 0 && $booking->deposit_status === DepositStatus::Paid;

                $this->stateMachine->transition(
                    $booking,
                    BookingStatus::Cancelled,
                    'admin',
                    $admin,
                    $reason ?? 'Shop removed by platform admin',
                );

                if ($wasPaid) {
                    $booking->deposit_status = DepositStatus::RefundPending;
                    $booking->save();
                    IssueDepositRefundJob::dispatch($booking->id, 'admin_shop_removal')->afterCommit();
                    $refundedCount++;
                }

                $this->notifications->scheduleBookingCancelled($booking);
            }

            $shop->is_published = false;
            $shop->save();
            $shop->delete();

            PlatformAuditLog::query()->create([
                'admin_user_id' => $admin->id,
                'action' => 'shop_removed',
                'subject_type' => Shop::class,
                'subject_id' => $shop->id,
                'metadata' => [
                    'shop_name' => $shop->name,
                    'reason' => $reason,
                    'cancelled_bookings_count' => count($bookingRefs),
                    'refunds_queued_count' => $refundedCount,
                    'booking_refs' => $bookingRefs,
                ],
                'created_at' => now('UTC')->toImmutable(),
            ]);

            return [
                'cancelled_count' => count($bookingRefs),
                'refunded_count' => $refundedCount,
                'booking_refs' => $bookingRefs,
            ];
        });
    }
}
